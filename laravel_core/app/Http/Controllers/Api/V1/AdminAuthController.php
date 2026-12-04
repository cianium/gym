<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\AdminLoginRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\AdminAccess;
use App\Services\Auth\IranianMobile;
use App\Services\Installer\InstallerService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use PragmaRX\Google2FA\Google2FA;

class AdminAuthController
{
    private const CHALLENGE = 'admin.authenticator_challenge';

    public function session(Request $request, InstallerService $installer): JsonResponse
    {
        $user = $request->user();
        $verified = AdminAccess::verified($user, $request);

        return response()->json([
            'authenticated' => $verified,
            'username' => $verified ? ($user->email ?? $user->username ?? $user->phone) : null,
            'csrfToken' => $request->session()->token(),
            'mustChangePassword' => $verified && $user->must_change_password,
            'setupRequired' => ! $installer->isInstalled(),
        ]);
    }

    public function register(Request $request, InstallerService $installer, Google2FA $totp): JsonResponse
    {
        if (! $installer->isInstalled()) {
            return $this->installationRequired();
        }

        $data = $request->validate([
            'username' => ['required', 'string', 'regex:/^[a-zA-Z][a-zA-Z0-9_.-]{2,39}$/D'],
            'contact' => ['required', 'string', 'max:190'],
            'license' => ['required', 'string', 'regex:/^[a-fA-F0-9]{64}$/D'],
            'password' => ['bail', 'required', 'string', 'confirmed', Password::min(12)->letters()->numbers(),
                static function ($attribute, $value, $fail): void {
                    if (strlen($value) > 72) {
                        $fail('رمز عبور حداکثر می‌تواند ۷۲ بایت باشد.');
                    }
                }],
        ]);
        $username = strtolower($data['username']);
        $phone = IranianMobile::normalize($data['contact']);
        $email = $phone ? null : strtolower($data['contact']);
        if (! $phone && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['error' => 'شماره موبایل یا نشانی ایمیل معتبر وارد کنید.'], 422);
        }

        $license = DB::table('admin_licenses')
            ->where('key_hash', hash('sha256', strtolower($data['license'])))
            ->whereNull('used_at')->where('expires_at', '>', now())->first();
        if (! $license) {
            return response()->json(['error' => 'کلید لایسنس نامعتبر، منقضی یا استفاده شده است.'], 422);
        }
        if ($this->accountExists($username, $phone, $email)) {
            return response()->json(['error' => 'نام کاربری یا اطلاعات تماس قبلاً ثبت شده است.'], 409);
        }

        return $this->beginChallenge($request, $totp, [
            'license_id' => $license->id,
            'username' => $username,
            'phone' => $phone,
            'email' => $email,
            'password_hash' => Hash::make($data['password']),
        ], $username);
    }

    public function login(AdminLoginRequest $request, InstallerService $installer, Google2FA $totp): JsonResponse
    {
        if (! $installer->isInstalled()) {
            return $this->installationRequired();
        }

        $identity = strtolower((string) $request->input('username'));
        $phone = IranianMobile::normalize($identity);
        $matches = User::where('role', 'admin')
            ->where(function ($query) use ($identity, $phone): void {
                $query->where('email', $identity)->orWhere('username', $identity);
                if ($phone) {
                    $query->orWhereIn('phone', IranianMobile::variants($phone));
                }
            })->limit(2)->get();
        $user = $matches->count() === 1 ? $matches->first() : null;

        if (! $user || ! $user->password || ! Hash::check((string) $request->input('password'), $user->password)) {
            $this->audit($request, 'ADMIN_LOGIN_FAILED', 'guest', 'تلاش ناموفق برای ورود به پنل مدیریت');
            return response()->json(['error' => 'شناسه یا رمز عبور مدیریت معتبر نیست.'], 401);
        }

        return $this->beginChallenge($request, $totp, [
            'user_id' => $user->id,
            'password_hash' => $user->password,
            'enrollment' => ! $user->totp_enabled,
        ], $user->username ?? $user->email ?? $user->phone);
    }

    public function authenticateCode(Request $request, InstallerService $installer, Google2FA $totp): JsonResponse
    {
        if (! $installer->isInstalled()) {
            return $this->installationRequired();
        }

        $input = $request->validate(['code' => ['required', 'string', 'max:12']]);
        $request->merge(['code' => IranianMobile::digits($input['code'])]);
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $challenge = $request->session()->get(self::CHALLENGE);
        if (! $challenge || $challenge['expires'] <= now()->timestamp || $challenge['attempts'] >= 5) {
            $request->session()->forget(self::CHALLENGE);
            return response()->json(['error' => 'مهلت تأیید تمام شده است. از مرحلهٔ اول شروع کنید.', 'code' => 'ADMIN_CHALLENGE_EXPIRED'], 422);
        }

        $challenge['attempts']++;
        $request->session()->put(self::CHALLENGE, $challenge);
        $limitKey = isset($challenge['user_id'])
            ? 'admin-totp:user:'.$challenge['user_id'] : 'admin-totp:license:'.$challenge['license_id'];
        if (RateLimiter::tooManyAttempts($limitKey, 8)) {
            return response()->json(['error' => 'تلاش‌های زیادی انجام شده است. چند دقیقهٔ دیگر دوباره امتحان کنید.'], 429);
        }
        RateLimiter::hit($limitKey, 300);

        try {
            $user = DB::transaction(function () use ($challenge, $totp, $data) {
                if (isset($challenge['license_id'])) {
                    return $this->redeemLicense($challenge, $totp, $data['code']);
                }

                $user = User::whereKey($challenge['user_id'])->where('role', 'admin')->lockForUpdate()->first();
                if (! $user || ! hash_equals($challenge['password_hash'], (string) $user->password)
                    || $challenge['enrollment'] === $user->totp_enabled) {
                    return null;
                }
                $secret = $challenge['enrollment'] ? Crypt::decryptString($challenge['secret']) : $user->totp_secret;
                $step = $totp->verifyKeyNewer($secret, $data['code'], $user->totp_last_step ?? 0, 1);
                if ($step === false) {
                    return null;
                }

                if ($challenge['enrollment']) {
                    $user->totp_secret = $secret;
                    $user->totp_enabled = true;
                }
                $user->forceFill(['totp_last_step' => $step, 'last_login_at' => now()])->save();
                return $user;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $user = null;
        }

        if (! $user) {
            return response()->json(['error' => 'کد معتبر نیست یا قبلاً استفاده شده است.'], 422);
        }

        RateLimiter::clear($limitKey);
        $request->session()->forget(self::CHALLENGE);
        Auth::login($user);
        $request->session()->regenerate(true);
        $request->session()->put(AdminAccess::SESSION_KEY, AdminAccess::proof($user));
        $this->audit($request, 'ADMIN_LOGIN_SUCCESS', $user->email ?? $user->username ?? 'admin', 'ورود موفق با تأیید دومرحله‌ای');

        return $this->session($request, $installer);
    }

    private function beginChallenge(Request $request, Google2FA $totp, array $challenge, string $identity): JsonResponse
    {
        $enrollment = $challenge['enrollment'] ?? true;
        $result = ['authenticated' => false, 'stage' => $enrollment ? 'enroll' : 'verify'];
        if ($enrollment) {
            $secret = $totp->generateSecretKey();
            $challenge['secret'] = Crypt::encryptString($secret);
            $uri = $totp->getQRCodeUrl('Gym', $identity, $secret);
            $writer = new Writer(new ImageRenderer(new RendererStyle(232, 4), new SvgImageBackEnd));
            $result['qr'] = 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($uri));
            $result['manualKey'] = $secret;
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put(self::CHALLENGE, $challenge + [
            'expires' => now()->addMinutes(10)->timestamp,
            'attempts' => 0,
        ]);
        $result['csrfToken'] = $request->session()->token();

        return response()->json($result);
    }

    private function redeemLicense(array $challenge, Google2FA $totp, string $code): ?User
    {
        $license = DB::table('admin_licenses')->where('id', $challenge['license_id'])
            ->whereNull('used_at')->where('expires_at', '>', now())->lockForUpdate()->first();
        if (! $license || $this->accountExists($challenge['username'], $challenge['phone'], $challenge['email'])) {
            return null;
        }
        $secret = Crypt::decryptString($challenge['secret']);
        $step = $totp->verifyKeyNewer($secret, $code, 0, 1);
        if ($step === false) {
            return null;
        }

        $user = new User([
            'name' => $challenge['username'],
            'username' => $challenge['username'],
            'phone' => $challenge['phone'],
            'email' => $challenge['email'],
            'role' => 'admin',
            'totp_enabled' => true,
            'totp_secret' => $secret,
            'password' => $challenge['password_hash'],
        ]);
        $user->forceFill(['totp_last_step' => $step, 'last_login_at' => now()])->save();
        DB::table('admin_licenses')->where('id', $license->id)->update(['used_at' => now(), 'updated_at' => now()]);

        return $user;
    }

    private function accountExists(string $username, ?string $phone, ?string $email): bool
    {
        $query = User::where('username', $username);
        if ($phone) {
            return $query->orWhereIn('phone', IranianMobile::variants($phone))->exists();
        }

        return $query->orWhere('email', $email)->exists();
    }

    private function installationRequired(): JsonResponse
    {
        return response()->json([
            'error' => 'ابتدا نصب اولیهٔ سامانه را تکمیل کنید.',
            'setupRequired' => true,
        ], 403);
    }

    private function audit(Request $request, string $action, string $actor, string $details): void
    {
        AuditLog::create([
            'action' => $action,
            'actor' => $actor,
            'ip_address' => (string) $request->ip(),
            'details' => $details,
            'created_at' => now(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $actor = (string) ($request->user()?->email ?? 'admin');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        AuditLog::create([
            'action' => 'ADMIN_LOGOUT',
            'actor' => $actor,
            'ip_address' => (string) $request->ip(),
            'details' => 'خروج از نشست مدیریت',
            'created_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['bail', 'required', 'string', 'min:12',
                static function ($attribute, $value, $fail): void {
                    if (strlen($value) > 72) {
                        $fail('رمز عبور حداکثر می‌تواند ۷۲ بایت باشد.');
                    }
                }],
            'newEmail' => ['nullable', 'email', 'max:190', 'unique:users,email,' . $request->user()->id],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (! Hash::check((string) $request->input('currentPassword'), (string) $user->password)) {
            return response()->json([
                'error' => 'رمز عبور فعلی اشتباه است.',
            ], 400);
        }

        $user->password = Hash::make((string) $request->input('newPassword'));
        $user->must_change_password = false;

        if ($request->filled('newEmail')) {
            $user->email = strtolower(trim((string) $request->input('newEmail')));
        }

        $user->save();

        // Rotating the password also revokes other active database-backed
        // sessions. The current browser keeps a freshly rotated session ID.
        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())->delete();
        }
        // Rotate the session identifier without unexpectedly invalidating the
        // CSRF token currently held by the already-authenticated admin UI.
        $request->session()->migrate(true);

        AuditLog::create([
            'action' => 'ADMIN_PASSWORD_CHANGED',
            'actor' => (string) $user->email,
            'ip_address' => (string) $request->ip(),
            'details' => 'رمز عبور مدیریت با موفقیت تغییر یافت.',
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'email' => $user->email,
        ]);
    }
}

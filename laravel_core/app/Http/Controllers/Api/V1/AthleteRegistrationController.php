<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Services\Auth\AdminAccess;
use App\Services\Auth\IranianMobile;
use App\Services\Notifications\MeliPayamakReceipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Database\QueryException;

class AthleteRegistrationController
{
    public function requestCode(Request $request): JsonResponse
    {
        $data = $request->validate(['phone'=>['required','string','max:25']]);
        $phone = IranianMobile::normalize($data['phone']);
        if ($phone === null) return response()->json(['error'=>'شماره موبایل معتبر نیست.'], 422);
        // Do not reveal registered numbers to anonymous callers. A signed-in
        // athlete is allowed to verify their OWN coach-created account.
        $phoneVariants = IranianMobile::variants($phone);
        $existingOwner = User::whereIn('phone', $phoneVariants)->first();
        $sameUnverifiedAthlete = $existingOwner && $request->user()
            && $existingOwner->id === $request->user()->id
            && $existingOwner->role === 'athlete'
            && ! $existingOwner->phone_verified_at;
        if ($existingOwner && ! $sameUnverifiedAthlete) {
            return response()->json(['ok' => true, 'expires_in_seconds' => 300]);
        }
        return $this->sendCode($phone, 'legacy');
    }

    public function requestSigninCode(Request $request): JsonResponse
    {
        $phone = $this->submittedPhone($request);
        if (! $phone) {
            return response()->json(['error' => 'شماره موبایل معتبر وارد کنید.'], 422);
        }

        // Send the same response for all valid numbers. Only a holder of the
        // SMS code can discover whether profile details are needed.
        return $this->sendCode($phone, 'signin');
    }

    private function sendCode(string $phone, string $purpose): JsonResponse
    {
        $token = config('services.athlete_sms.token');
        $bodyId = config('services.athlete_sms.body_id');
        if (! $token || ! $bodyId) return response()->json(['error' => 'سرویس پیامک فعال نیست.'], 503);

        $code = (string) random_int(100000, 999999);
        $codeHash = hash_hmac('sha256', $code, (string) config('app.key'));
        // Reserve the OTP BEFORE contacting the SMS provider. Concurrent callers
        // cannot overwrite a code that may already have been sent to the user.
        try {
            $reserved = DB::transaction(function () use ($phone, $codeHash, $purpose): bool {
                $entry = DB::table('athlete_phone_verifications')
                    ->where('phone', $phone)->lockForUpdate()->first();
                if ($entry && $entry->updated_at &&
                    \Illuminate\Support\Carbon::parse($entry->updated_at)->greaterThan(now()->subSeconds(120))) {
                    return false;
                }
                $fields = [
                    'code_hash' => $codeHash, 'attempts' => 0, 'purpose' => $purpose, 'proof_hash' => null,
                    'expires_at' => now()->addMinutes(5), 'verified_at' => null,
                    'updated_at' => now(),
                ];
                if ($entry) {
                    DB::table('athlete_phone_verifications')->where('id', $entry->id)->update($fields);
                } else {
                    DB::table('athlete_phone_verifications')->insert(array_merge(
                        ['phone' => $phone, 'created_at' => now()], $fields
                    ));
                }
                return true;
            }, 3);
        } catch (QueryException $e) {
            // Unique(phone) also handles two simultaneous first requests.
            if (in_array((string) $e->getCode(), ['23000', '23505', '19'], true)) {
                return response()->json(['error' => 'لطفاً دو دقیقه بعد دوباره تلاش کنید.'], 429);
            }
            throw $e;
        }
        if (! $reserved) return response()->json(['error' => 'لطفاً دو دقیقه بعد دوباره تلاش کنید.'], 429);

        try {
            $response = Http::timeout(8)->acceptJson()->post('https://console.melipayamak.com/api/send/shared/'.rawurlencode($token), [
                'bodyId'=>(int)$bodyId, 'to'=>$phone, 'args'=>[$code],
            ]);
            $result = MeliPayamakReceipt::classify($response);
            if ($result['state'] !== 'accepted') {
                // Do not remove the reserved code on an ambiguous provider response:
                // the SMS may have been delivered, and re-sending would be unsafe.
                Log::warning('Athlete OTP provider did not confirm acceptance', [
                    'http_status' => $response->status(),
                    'outcome' => $result['state'],
                ]);
                return response()->json([
                    'error' => $result['state'] === 'unknown'
                        ? 'وضعیت ارسال پیامک مشخص نیست؛ در صورت دریافت کد از همان کد استفاده کنید.'
                        : 'سرویس پیامک درخواست را نپذیرفت. لطفاً بعداً تلاش کنید.',
                    'code' => $result['state'] === 'unknown' ? 'OTP_PROVIDER_UNKNOWN' : 'OTP_PROVIDER_REJECTED',
                ], 503);
            }
        } catch (\Throwable $e) {
            Log::warning('Athlete OTP provider request failed', ['type'=>get_class($e)]);
            return response()->json(['error'=>'وضعیت ارسال پیامک مشخص نیست؛ اگر کد رسید از همان استفاده کنید.', 'code' => 'OTP_PROVIDER_UNKNOWN'], 503);
        }
        return response()->json(['ok'=>true,'expires_in_seconds'=>300]);
    }

    public function requestLoggedInCode(Request $request): JsonResponse
    {
        $athlete = $request->user();
        if (! $athlete || $athlete->role !== 'athlete') {
            return response()->json(['error' => 'نشست ورزشکار معتبر نیست.'], 401);
        }
        if ($athlete->phone_verified_at) return response()->json(['ok' => true, 'already_verified' => true]);
        $request->merge(['phone' => $athlete->phone]);
        return $this->requestCode($request);
    }

    public function verifyLoggedInCode(Request $request): JsonResponse
    {
        $code = $request->validate(['code' => ['required', 'string', 'max:12']])['code'];
        $request->merge(['code' => IranianMobile::digits($code)]);
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $athleteId = $request->user()->id;
        return DB::transaction(function () use ($data, $athleteId): JsonResponse {
            $athlete = User::whereKey($athleteId)->lockForUpdate()->first();
            if (! $athlete || $athlete->role !== 'athlete') {
                return response()->json(['error' => 'نشست معتبر نیست.'], 401);
            }
            if ($athlete->phone_verified_at) return response()->json(['ok' => true, 'already_verified' => true]);
            $entry = DB::table('athlete_phone_verifications')->where('phone', IranianMobile::normalize((string) $athlete->phone))->where('purpose', 'legacy')
                ->lockForUpdate()->first();
            if (! $entry || $entry->verified_at || now()->greaterThan($entry->expires_at) || $entry->attempts >= 5) {
                return response()->json(['error' => 'کد منقضی یا نامعتبر است.'], 422);
            }
            DB::table('athlete_phone_verifications')->where('id', $entry->id)->increment('attempts');
            if (! hash_equals((string) $entry->code_hash,
                hash_hmac('sha256', $data['code'], (string) config('app.key')))) {
                return response()->json(['error' => 'کد منقضی یا نامعتبر است.'], 422);
            }
            $athlete->forceFill(['phone_verified_at' => now()])->save();
            DB::table('athlete_phone_verifications')->where('id', $entry->id)->delete();
            return response()->json(['ok' => true, 'phone_verified' => true]);
        }, 3);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'=>['required','string','max:120'], 'phone'=>['required','string','max:25'],
            'code'=>['required','digits:6'], 'password'=>['required','string','min:10','max:128','confirmed'],
        ]);
        $phone = IranianMobile::normalize($data['phone']);
        if ($phone === null) return response()->json(['error'=>'شماره موبایل معتبر نیست.'],422);
        return DB::transaction(function () use ($data,$phone,$request) {
            $entry = DB::table('athlete_phone_verifications')->where('phone',$phone)->where('purpose', 'legacy')->lockForUpdate()->first();
            if (!$entry || $entry->verified_at || now()->greaterThan($entry->expires_at) || $entry->attempts >= 5) {
                return response()->json(['error'=>'کد منقضی یا نامعتبر است.'],422);
            }
            DB::table('athlete_phone_verifications')->where('id',$entry->id)->increment('attempts');
            if (!hash_equals($entry->code_hash,hash_hmac('sha256',$data['code'],config('app.key')))) {
                return response()->json(['error'=>'کد منقضی یا نامعتبر است.'],422);
            }
            if (User::whereIn('phone', IranianMobile::variants($phone))->exists()) {
                return response()->json(['error'=>'شماره قبلاً ثبت شده است.'],409);
            }
            $user = User::create(['name'=>$data['name'],'phone'=>$phone,'role'=>'athlete','password'=>Hash::make($data['password'])]);
            $user->forceFill(['phone_verified_at'=>now()])->save();
            DB::table('athlete_phone_verifications')->where('id',$entry->id)->delete();
            Auth::login($user);
            $request->session()->regenerate();
            return response()->json(['registered'=>true, 'authenticated'=>true,
                'csrfToken'=>$request->session()->token()],201);
        });
    }

    public function verifySigninCode(Request $request): JsonResponse
    {
        $phone = $this->submittedPhone($request);
        if (! $phone) {
            return response()->json(['error' => 'شماره موبایل معتبر وارد کنید.'], 422);
        }
        $code = $request->validate(['code' => ['required', 'string', 'max:12']])['code'];
        $code = IranianMobile::digits($code);
        if (! preg_match('/^[0-9]{6}$/D', $code)) {
            return $this->invalidCode();
        }

        $result = DB::transaction(function () use ($phone, $code): array {
            $entry = DB::table('athlete_phone_verifications')->where('phone', $phone)
                ->where('purpose', 'signin')->lockForUpdate()->first();
            if (! $entry || $entry->verified_at || now()->greaterThanOrEqualTo($entry->expires_at) || $entry->attempts >= 5) {
                return ['invalid' => true];
            }
            DB::table('athlete_phone_verifications')->where('id', $entry->id)->increment('attempts');
            if (! hash_equals($entry->code_hash, hash_hmac('sha256', $code, (string) config('app.key')))) {
                return ['invalid' => true];
            }

            $owners = User::whereIn('phone', IranianMobile::variants($phone))->lockForUpdate()->get();
            if ($owners->isNotEmpty()) {
                DB::table('athlete_phone_verifications')->where('id', $entry->id)->update(['verified_at' => now(), 'proof_hash' => null]);
                if ($owners->count() !== 1 || $owners->first()->role !== 'athlete') {
                    return ['unavailable' => true];
                }

                $athlete = $owners->first();
                $athlete->forceFill([
                    'phone' => $phone,
                    'phone_verified_at' => $athlete->phone_verified_at ?? now(),
                    'last_login_at' => now(),
                ])->save();
                return ['athlete' => $athlete];
            }

            $proof = bin2hex(random_bytes(32));
            DB::table('athlete_phone_verifications')->where('id', $entry->id)->update([
                'verified_at' => now(),
                'expires_at' => now()->addMinutes(10),
                'proof_hash' => hash('sha256', $proof),
            ]);
            return ['proof' => $proof];
        }, 3);

        if (isset($result['invalid'])) {
            return $this->invalidCode();
        }
        if (isset($result['unavailable'])) {
            return response()->json(['error' => 'این شماره قابل استفاده برای حساب مشتری نیست.'], 409);
        }
        if (isset($result['athlete'])) {
            return $this->startAthleteSession($request, $result['athlete']);
        }

        // A temporary proof is kept in the current browser's server session.
        // The used SMS code cannot open another session or create an account.
        $request->session()->regenerate(true);
        $request->session()->put('athlete.pending_profile', ['phone' => $phone, 'proof' => $result['proof']]);

        return response()->json([
            'requiresProfile' => true,
            'csrfToken' => $request->session()->token(),
        ]);
    }

    public function completeSigninProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'firstName' => ['required', 'string', 'max:60'],
            'lastName' => ['required', 'string', 'max:59'],
        ]);
        $pending = $request->session()->get('athlete.pending_profile');
        if (! $pending) {
            return $this->invalidCode();
        }

        try {
            $athlete = DB::transaction(function () use ($pending, $data): ?User {
                $phone = $pending['phone'];
                $entry = DB::table('athlete_phone_verifications')->where('phone', $phone)
                    ->where('purpose', 'signin')->lockForUpdate()->first();
                if (! $entry || ! $entry->proof_hash || now()->greaterThanOrEqualTo($entry->expires_at)
                    || ! hash_equals($entry->proof_hash, hash('sha256', $pending['proof']))) {
                    return null;
                }
                if (User::whereIn('phone', IranianMobile::variants($phone))->exists()) {
                    DB::table('athlete_phone_verifications')->where('id', $entry->id)->update(['verified_at' => now(), 'proof_hash' => null]);
                    return null;
                }

                $athlete = new User([
                    'name' => $data['firstName'].' '.$data['lastName'],
                    'phone' => $phone,
                    'role' => 'athlete',
                ]);
                $athlete->forceFill(['phone_verified_at' => now(), 'last_login_at' => now()])->save();
                DB::table('athlete_phone_verifications')->where('id', $entry->id)->update(['verified_at' => now(), 'proof_hash' => null]);

                return $athlete;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $athlete = null;
        }

        $request->session()->forget('athlete.pending_profile');
        if (! $athlete) {
            return $this->invalidCode();
        }

        return $this->startAthleteSession($request, $athlete, 201);
    }

    private function submittedPhone(Request $request): ?string
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:32']]);
        return IranianMobile::normalize($data['phone']);
    }

    private function invalidCode(): JsonResponse
    {
        return response()->json(['error' => 'کد نامعتبر یا منقضی است. در صورت نیاز کد تازه بگیرید.'], 422);
    }

    private function startAthleteSession(Request $request, User $athlete, int $status = 200): JsonResponse
    {
        $request->session()->forget(['athlete.pending_profile', 'admin.authenticator_challenge', AdminAccess::SESSION_KEY]);
        Auth::login($athlete);
        $request->session()->regenerate(true);

        return response()->json([
            'authenticated' => true,
            'csrfToken' => $request->session()->token(),
        ], $status);
    }
}

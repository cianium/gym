<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\EnsureSystemInstalled;
use App\Models\User;
use App\Services\Installer\InstallerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use RefreshDatabase;

    private string $csrf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(InstallerService::class)->shouldReceive('isInstalled')->andReturn(true);
        $this->withoutMiddleware(EnsureSystemInstalled::class);
        $this->csrf = $this->getJson('/api/v1/auth/session')->assertOk()->json('csrfToken');
    }

    private function postWithCsrf(string $path, array $data): TestResponse
    {
        $response = $this->postJson('/api/v1/'.$path, $data, ['X-CSRF-Token' => $this->csrf]);
        $this->csrf = $response->json('csrfToken') ?? $this->csrf;
        return $response;
    }

    private function insertLicense(string $key): void
    {
        DB::table('admin_licenses')->insert([
            'key_hash' => hash('sha256', $key),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function seedCode(string $phone, string $code = '583412', bool $expired = false): void
    {
        DB::table('athlete_phone_verifications')->insert([
            'phone' => $phone,
            'code_hash' => hash_hmac('sha256', $code, (string) config('app.key')),
            'purpose' => 'signin',
            'expires_at' => $expired ? now()->subMinute() : now()->addMinutes(5),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_stateful_api_session_cookie_remains_encrypted_for_web_navigation(): void
    {
        config(['sanctum.stateful' => ['localhost']]);
        $response = $this->getJson('/api/v1/auth/session', ['Referer' => 'http://localhost/admin/login']);
        $response->assertOk()->assertCookie(config('session.cookie'));
        $encrypted = $response->getCookie(config('session.cookie'), false)->getValue();
        $id = $response->getCookie(config('session.cookie'))->getValue();
        $this->assertNotSame($id, $encrypted);
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]{40}$/D', $id);
    }

    public function test_coach_license_is_redeemed_only_after_authenticator_confirmation(): void
    {
        $key = str_repeat('ba', 32);
        $this->insertLicense($key);
        $payload = [
            'username' => 'Coach.One',
            'contact' => 'coach@example.test',
            'license' => $key,
            'password' => 'LongEnough123',
            'password_confirmation' => 'LongEnough123',
        ];
        $this->postJson('/api/v1/auth/admin/register', $payload)->assertForbidden();
        $this->postWithCsrf('auth/admin/register', array_replace($payload, ['license' => str_repeat('ff', 32)]))
            ->assertUnprocessable();
        $setup = $this->postWithCsrf('auth/admin/register', $payload)->assertOk()
            ->assertJsonPath('authenticated', false)->assertJsonPath('stage', 'enroll');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $setup->json('qr'));
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseHas('admin_licenses', ['key_hash' => hash('sha256', $key), 'used_at' => null]);
        $this->getJson('/api/v1/admin/products')->assertUnauthorized();

        $totp = new Google2FA;
        $secret = $setup->json('manualKey');
        $code = $totp->getCurrentOtp($secret);
        $this->postWithCsrf('auth/admin/authenticator', ['code' => $code])->assertOk()
            ->assertJsonPath('authenticated', true)->assertJsonMissingPath('manualKey');
        $user = User::where('username', 'coach.one')->firstOrFail();
        $this->assertNull($user->phone);
        $this->assertSame($secret, $user->totp_secret);
        $this->assertNotSame($secret, $user->getRawOriginal('totp_secret'));
        $this->getJson('/api/v1/admin/products')->assertOk();
        $this->postWithCsrf('auth/admin/logout', [])->assertOk();
        $this->csrf = $this->getJson('/api/v1/auth/session')->json('csrfToken');
        $this->postWithCsrf('auth/admin/register', array_replace($payload, ['username' => 'another-coach']))->assertUnprocessable();

        $this->postWithCsrf('auth/admin/login', ['username' => 'coach@example.test', 'password' => $payload['password']])
            ->assertOk()->assertJsonPath('stage', 'verify')->assertJsonMissingPath('manualKey');
        $this->postWithCsrf('auth/admin/authenticator', ['code' => $code])->assertUnprocessable();
        $this->postWithCsrf('auth/admin/authenticator', ['code' => $totp->oathTotp($secret, $user->totp_last_step + 1)])
            ->assertOk()->assertJsonPath('authenticated', true);
    }

    public function test_existing_admin_must_enroll_on_first_login_and_can_use_mobile_identifier(): void
    {
        $user = User::create([
            'name' => 'Owner', 'username' => 'owner', 'phone' => '09121113344', 'role' => 'admin',
            'password' => 'ExistingPassword12', 'must_change_password' => true,
        ]);
        $this->actingAs($user)->getJson('/api/v1/admin/products')->assertUnauthorized();
        $this->getJson('/api/v1/bootstrap')->assertOk()->assertJsonMissingPath('orders');
        Auth::logout();

        $setup = $this->postWithCsrf('auth/admin/login', [
            'username' => '+۹۸۹۱۲۱۱۱۳۳۴۴', 'password' => 'ExistingPassword12',
        ])->assertOk()->assertJsonPath('stage', 'enroll');
        $this->getJson('/api/v1/auth/session')->assertOk()->assertJsonPath('authenticated', false);
        $this->postWithCsrf('auth/admin/authenticator', [
            'code' => (new Google2FA)->getCurrentOtp($setup->json('manualKey')),
        ])->assertOk()->assertJsonPath('mustChangePassword', true);
        $this->getJson('/api/v1/admin/products')->assertForbidden()->assertJsonPath('code', 'PASSWORD_CHANGE_REQUIRED');
    }

    public function test_otp_request_does_not_disclose_whether_an_athlete_exists(): void
    {
        User::create(['name' => 'Existing', 'phone' => '09121230001', 'role' => 'athlete']);
        config(['services.athlete_sms.token' => 'fake-token', 'services.athlete_sms.body_id' => 7]);
        Http::preventStrayRequests();
        Http::fake(['https://console.melipayamak.com/*' => Http::response(['recId' => 902], 200)]);
        $first = $this->postWithCsrf('athlete/signin/request', ['phone' => '09121230001'])->assertOk();
        $second = $this->postWithCsrf('athlete/signin/request', ['phone' => '۰۹۱۲۱۲۳۰۰۰۲'])->assertOk();
        $this->assertSame($first->json(), $second->json());
        Http::assertSentCount(2);
        $this->postWithCsrf('athlete/signin/request', ['phone' => '09121230001'])->assertTooManyRequests();
    }

    public function test_customer_cannot_sign_in_with_legacy_password_endpoint(): void
    {
        $this->postJson('/api/v1/athlete/login', ['identifier' => '09121230003', 'password' => 'OldPassword123'])
            ->assertGone()->assertJsonPath('code', 'SMS_SIGNIN_REQUIRED');
        $this->getJson('/api/v1/athlete/me')->assertUnauthorized();
    }

    public function test_otp_signs_in_existing_customer_without_a_password_or_another_profile(): void
    {
        $user = User::create(['name' => 'Existing Athlete', 'phone' => '+989121230003', 'role' => 'athlete']);
        $this->seedCode('09121230003');
        $this->postWithCsrf('athlete/signin/verify', ['phone' => '09121230003', 'code' => '۵۸۳۴۱۲'])
            ->assertOk()->assertJsonPath('authenticated', true)->assertJsonMissingPath('requiresProfile');
        $this->assertDatabaseCount('users', 1);
        $this->getJson('/api/v1/athlete/me')->assertOk()->assertJsonPath('athlete.id', $user->id)
            ->assertJsonPath('athlete.phone', '09121230003')->assertJsonPath('athlete.phone_verified', true);
        $this->postWithCsrf('athlete/signin/verify', ['phone' => '09121230003', 'code' => '583412'])->assertUnprocessable();
    }

    public function test_new_customer_requires_phone_proof_and_only_names_to_create_account(): void
    {
        $profile = ['firstName' => 'نام', 'lastName' => 'آزمایشی'];
        $this->postWithCsrf('athlete/signin/profile', $profile)->assertUnprocessable();
        $this->seedCode('09121230004');
        $this->postWithCsrf('athlete/signin/verify', ['phone' => '09121230004', 'code' => '000000'])->assertUnprocessable();
        $this->postWithCsrf('athlete/signin/verify', ['phone' => '09121230004', 'code' => '583412'])
            ->assertOk()->assertJsonPath('requiresProfile', true)->assertJsonMissingPath('authenticated');
        $this->assertDatabaseCount('users', 0);
        $this->getJson('/api/v1/athlete/me')->assertUnauthorized();
        $this->postWithCsrf('athlete/signin/profile', $profile + ['phone' => '09121230000'])
            ->assertCreated()->assertJsonPath('authenticated', true);
        $this->assertDatabaseHas('users', [
            'name' => 'نام آزمایشی', 'phone' => '09121230004', 'role' => 'athlete', 'password' => null,
        ]);
        $this->postWithCsrf('athlete/signin/profile', $profile)->assertUnprocessable();
    }

    public function test_sms_signin_rejects_expired_codes_and_cannot_authenticate_admin(): void
    {
        User::create(['name' => 'Admin', 'phone' => '09121230005', 'role' => 'admin']);
        $this->seedCode('09121230005');
        $this->seedCode('09121230006', expired: true);
        $this->postWithCsrf('athlete/signin/verify', ['phone' => '09121230006', 'code' => '583412'])->assertUnprocessable();
        $this->postWithCsrf('athlete/signin/verify', ['phone' => '09121230005', 'code' => '583412'])->assertConflict();
        $this->getJson('/api/v1/auth/session')->assertOk()->assertJsonPath('authenticated', false);
        $this->getJson('/api/v1/admin/products')->assertUnauthorized();
    }
}

<?php

declare(strict_types=1);

use App\Services\Installer\InstallerService;
use App\Services\Payments\PaymentService;
use App\Services\Notifications\BookingSmsOutbox;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Shared-hosting-safe inventory release: execute `php artisan schedule:run`
// once per minute using the cPanel cron manager. Never expire payments with
// unresolved bank verification (verification_pending/processing).
Artisan::command('payments:expire-pending', function (): void {
    if (! app(InstallerService::class)->isInstalled()) {
        $this->comment('Skipping payment expiry: application has not been installed.');
        return;
    }

    $count = app(PaymentService::class)->expireStalePendingOrders(30);
    $this->info("Expired {$count} abandoned payment(s).");
})->purpose('Release inventory from abandoned, unverified checkout orders');

Schedule::command('payments:expire-pending')->everyFiveMinutes()->withoutOverlapping();

// Transactional outbox; requires cPanel cron running schedule:run once per minute.
Artisan::command('coaching:send-booking-sms', function (BookingSmsOutbox $outbox): void {
    if (! app(InstallerService::class)->isInstalled()) {
        $this->comment('Skipping SMS: application has not been installed.');
        return;
    }
    $result = $outbox->dispatch(10);
    $this->info(json_encode($result, JSON_UNESCAPED_UNICODE));
})->purpose('Process confirmed coaching consultation SMS outbox without duplicate retries');

Schedule::command('coaching:send-booking-sms')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('gym:admin-license', function (): int {
    if (! app(InstallerService::class)->isInstalled()) {
        $this->error('Finish installing Gym before issuing a coach registration key.');
        return 1;
    }

    $key = bin2hex(random_bytes(32));
    \Illuminate\Support\Facades\DB::table('admin_licenses')->insert([
        'key_hash' => hash('sha256', $key),
        'expires_at' => now()->addDay(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $this->info('One-time coach registration key. Expires in 24 hours.');
    $this->line($key);

    return 0;
})->purpose('Issue a one-time invitation for a new coach administrator');

Artisan::command('gym:reset-admin-authenticator {username}', function (): int {
    $user = \App\Models\User::where('role', 'admin')->where('username', $this->argument('username'))->first();
    if (! $user) {
        $this->error('Administrator not found.');
        return 1;
    }
    if (! $this->confirm('Reset the authenticator and invalidate all admin sessions for this account?')) {
        return 1;
    }

    $user->forceFill(['totp_enabled' => false, 'totp_secret' => null, 'totp_last_step' => null])->save();
    $this->info('The administrator must enroll a new authenticator on the next login.');

    return 0;
})->purpose('Recover a coach account after loss of its authenticator');

Artisan::command('gym:club-notices {--reminders}', function (): void {
    if (!app(InstallerService::class)->isInstalled() || !\Illuminate\Support\Facades\Schema::hasTable('gym_inbox')) return;
    if ($this->option('reminders')) \App\Services\Notifications\ClubNotices::reminders();
    else \App\Services\Notifications\ClubNotices::dispatch();
});
Schedule::command('gym:club-notices --reminders')->dailyAt('09:00')->timezone('Asia/Tehran')->withoutOverlapping();
Schedule::command('gym:club-notices')->everyFiveMinutes()->withoutOverlapping();

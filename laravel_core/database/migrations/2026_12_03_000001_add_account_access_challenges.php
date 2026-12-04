<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable()->change();
            $table->text('totp_secret')->nullable();
            $table->boolean('totp_enabled')->default(false);
            $table->unsignedBigInteger('totp_last_step')->nullable();
        });
        Schema::create('admin_licenses', function (Blueprint $table): void {
            $table->id();
            $table->string('key_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
        Schema::table('athlete_phone_verifications', function (Blueprint $table): void {
            $table->string('purpose', 16)->default('legacy');
            $table->string('proof_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('phone')->exists()) {
            throw new RuntimeException('The old schema requires a phone for every account. Assign a phone to email-only accounts before rolling back.');
        }

        Schema::table('athlete_phone_verifications', function (Blueprint $table): void {
            $table->dropColumn(['purpose', 'proof_hash']);
        });
        Schema::dropIfExists('admin_licenses');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['totp_secret', 'totp_enabled', 'totp_last_step']);
            $table->string('phone', 20)->nullable(false)->change();
        });
    }
};

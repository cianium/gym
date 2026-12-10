<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            // Keep the historical owner even if the account is removed. Turning
            // this into null on deletion would reopen legacy phone-based access.
            $table->unsignedBigInteger('athlete_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['athlete_id']);
            $table->dropColumn('athlete_id');
        });
    }
};

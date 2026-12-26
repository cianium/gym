<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('training_progress', static function (Blueprint $table): void {
            $table->json('workout')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('training_progress', static function (Blueprint $table): void {
            $table->dropColumn('workout');
        });
    }
};

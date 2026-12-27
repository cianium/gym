<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gym_team', function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->constrained('gym_clubs');
            $t->foreignId('user_id')->constrained('users');
            $t->boolean('attendance');
            $t->boolean('nutrition');
            $t->timestamps();
            $t->unique(['club_id','user_id']);
        });
        Schema::create('gym_passes', function (Blueprint $t) {
            $t->foreignId('term_id')->primary()->constrained('gym_terms');
            $t->string('digest',64)->unique();
            $t->timestamp('expires_at');
        });
        Schema::create('gym_visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('term_id')->constrained('gym_terms');
            $t->foreignId('admitted_by')->constrained('users');
            $t->foreignId('released_by')->nullable()->constrained('users');
            $t->timestamp('entered_at');
            $t->timestamp('left_at')->nullable();
            $t->index(['term_id','left_at']);
        });
        Schema::create('gym_meals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('term_id')->constrained('gym_terms');
            $t->foreignId('author_id')->constrained('users');
            $t->date('day');
            $t->string('title',100);
            $t->json('meals');
            $t->boolean('published');
            $t->timestamps();
            $t->index(['term_id','day']);
        });
        Schema::create('gym_payments', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('term_id')->constrained('gym_terms');
            $t->string('purpose',16);
            $t->unsignedBigInteger('amount_irr');
            $t->string('authority',120)->nullable()->unique();
            $t->string('reference',120)->nullable()->unique();
            $t->string('status',32);
            $t->timestamps();
            $t->index(['term_id','status']);
        });
    }

    public function down(): void
    {
        foreach (['gym_payments','gym_meals','gym_visits','gym_passes','gym_team'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};

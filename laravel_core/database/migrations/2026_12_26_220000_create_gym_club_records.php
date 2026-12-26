<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gym_clubs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $t->string('name', 120);
            $t->string('address', 255)->nullable();
            $t->boolean('open')->default(true);
            $t->timestamps();
            $t->unique(['owner_id','name']);
        });
        Schema::create('gym_terms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->constrained('gym_clubs')->restrictOnDelete();
            $t->foreignId('athlete_id')->constrained('users')->restrictOnDelete();
            $t->string('title', 120);
            $t->date('starts_on');
            $t->date('ends_on');
            $t->unsignedBigInteger('fee_irr');
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
            $t->index(['club_id','athlete_id','ends_on']);
        });
        Schema::create('gym_journal', function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->constrained('gym_clubs')->restrictOnDelete();
            $t->foreignId('term_id')->nullable()->constrained('gym_terms')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->uuid('event_key');
            $t->string('kind', 20);
            $t->string('debit', 24);
            $t->string('credit', 24);
            $t->unsignedBigInteger('amount_irr');
            $t->string('memo', 200);
            $t->unsignedBigInteger('reversal_of')->nullable()->unique();
            $t->timestamp('created_at');
            $t->unique(['club_id','event_key']);
            $t->index(['club_id','created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gym_journal');
        Schema::dropIfExists('gym_terms');
        Schema::dropIfExists('gym_clubs');
    }
};

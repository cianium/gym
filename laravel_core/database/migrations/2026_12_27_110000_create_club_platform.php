<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('gym_clubs', function (Blueprint $t) {
            $t->string('license_state',16)->default('legacy');
            $t->date('license_until')->nullable()->index();
            $t->unsignedInteger('license_revision')->default(0);
            $t->string('brand_name',100)->nullable();
            $t->string('accent',7)->default('#ff824d');
            $t->uuid('logo_key')->nullable()->unique();
        });
        Schema::create('gym_logos',function (Blueprint $t) {
            $t->foreignId('club_id')->primary()->constrained('gym_clubs');
            $t->string('mime',32);
            $t->mediumText('image');
        });
        Schema::create('gym_audit',function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->constrained('gym_clubs');
            $t->foreignId('actor_id')->constrained('users');
            $t->string('action',32);
            $t->json('changes');
            $t->string('reason',200);
            $t->timestamp('created_at');
        });
        Schema::create('gym_inbox',function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->constrained('gym_clubs');
            $t->foreignId('user_id')->constrained('users');
            $t->string('event_key',150)->unique();
            $t->string('topic',80);
            $t->string('body',500);
            $t->timestamp('read_at')->nullable();
            $t->string('sms',16)->default('off');
            $t->timestamp('claimed_at')->nullable();
            $t->string('receipt',32)->nullable();
            $t->timestamp('created_at');
            $t->index(['sms','id']);
            $t->index(['user_id','read_at']);
        });
        Schema::create('gym_sms_consent',function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained('users');
            $t->boolean('enabled');
            $t->string('phone_digest',64);
            $t->timestamp('updated_at');
        });
    }

    public function down(): void
    {
        foreach (['gym_sms_consent','gym_inbox','gym_audit','gym_logos'] as $name) Schema::dropIfExists($name);
        Schema::table('gym_clubs',function (Blueprint $t) {
            $t->dropUnique(['logo_key']);
            $t->dropIndex(['license_until']);
            $t->dropColumn(['license_state','license_until','license_revision','brand_name','accent','logo_key']);
        });
    }
};

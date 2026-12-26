<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\TrainingPlan;
use App\Models\TrainingProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LiveWorkoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_workout_is_owned_versioned_and_keeps_manual_progress(): void
    {
        $url = '/api/v1/athlete/progress';
        $this->getJson($url)->assertUnauthorized();
        $user = static fn ($phone, $role) => User::create([
            'name' => 'Fixture', 'role' => $role, 'phone' => $phone,
            'email' => $phone.'@example.test', 'password' => 'SyntheticPassword123!',
        ]);
        $owner = $user('09120000731', 'athlete');
        $other = $user('09120000732', 'athlete');
        $coach = $user('09120000733', 'admin');
        $plan = TrainingPlan::create([
            'athlete_id' => $owner->id, 'coach_id' => $coach->id, 'status' => 'published',
            'title' => 'Workout', 'sessions' => [['day' => 'A', 'exercises' => [
                ['name' => 'Squat', 'sets' => 3, 'reps' => '10', 'exercise_id' => 'Barbell_Squat'],
            ]]],
        ]);
        $version = $this->actingAs($owner)->getJson('/api/v1/athlete/plans')->assertOk()->json('plans.0.session_version');
        $base = ['training_plan_id' => $plan->id, 'session_day' => 'A', 'performed_on' => today()->toDateString()];
        $this->postJson($url, $base)->assertForbidden();
        $token = str_repeat('a', 40);
        $this->withSession(['_token' => $token])->withHeader('X-CSRF-Token', $token);
        $this->postJson($url, $base + ['notes' => 'keep'])->assertOk();
        $send = fn ($action, $revision, $fields = []) => $this->postJson($url, $base + [
            'workout' => $fields + ['action' => $action, 'revision' => $revision, 'version' => $version],
        ]);
        $set = ['exercise' => 0, 'kg' => 42.25, 'reps' => 8, 'rest' => 60];
        $this->actingAs($other);
        $send('add', 0, $set)->assertNotFound();
        $this->getJson($url)->assertJsonCount(0, 'progress');
        $this->actingAs($owner);
        $send('add', 0, ['kg' => -5] + $set)->assertUnprocessable();
        $send('add', 0, ['exercise' => 1] + $set)->assertUnprocessable();
        $send('finish', 0)->assertUnprocessable();
        $send('add', 0, $set)->assertOk()->assertJsonPath('progress.notes', 'keep')
            ->assertJsonPath('progress.workout.exercises.0.sets.0.kg', 42.25);
        $send('add', 0, $set)->assertConflict();
        $send('edit', 1, ['set' => 0, 'kg' => 0] + $set)->assertOk();
        $send('add', 2, $set)->assertOk();
        $send('remove', 3, ['exercise' => 0, 'set' => 1])->assertOk();
        $this->postJson($url, $base + ['notes'=>'updated'])->assertOk();
        $this->getJson($url)->assertJsonPath('progress.0.workout.exercises.0.sets.0.kg', 0);
        $send('finish', 4)->assertOk()->assertJsonPath('progress.notes', 'updated');
        $send('add', 5, $set)->assertConflict();
        $this->assertSame(1, TrainingProgress::count());
        $this->assertNotNull(TrainingProgress::first()->workout['finished_at']);
    }
}

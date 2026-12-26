<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Training\PersianExerciseLabels;
use App\Models\User;
use App\Models\TrainingPlan;
use App\Http\Middleware\VerifyAdminCsrfToken;
use App\Services\Training\ExerciseCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ExerciseCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_metadata_is_complete_and_excludes_unreviewed_media(): void
    {
        $catalog = app(ExerciseCatalog::class);
        $rows = $catalog->records();
        $this->assertCount(880, $rows);
        $this->assertCount(880, array_unique(array_column($rows, 'id')));
        foreach ($rows as $row) {
            $this->assertNotEmpty($row['primaryMuscles']);
            $this->assertArrayNotHasKey('images', $row);
            $this->assertArrayNotHasKey('instructions', $row);
        }
        $this->assertSame(584, $catalog->search(['category' => 'strength'])['total']);
        $this->assertSame(123, $catalog->search(['equipment' => 'dumbbell'])['total']);
        $this->assertSame(0, $catalog->search(['q' => 'no-such-exercise-999999'])['total']);
    }

    public function test_persian_labels_preserve_original_ids_and_filters(): void
    {
        $catalog = app(ExerciseCatalog::class);
        foreach ($catalog->facets() as $values) {
            foreach ($values as $value) {
                $this->assertArrayHasKey($value, PersianExerciseLabels::FACETS);
            }
        }
        $this->assertCount(880, PersianExerciseLabels::NAMES);
        foreach (PersianExerciseLabels::NAMES as $id => $label) {
            $this->assertTrue($catalog->contains($id));
            $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]+$/', $id);
            $this->assertMatchesRegularExpression('/[آ-ی]/u', $label);
            $this->assertSame($id, $catalog->search(['q' => $label])['data'][0]['id']);
            $this->assertFileExists(base_path('../docs/assets/gym-movements/'.$id.'.svg'));
        }
        $rows = $catalog->search(['q' => 'اسكوات', 'equipment' => 'barbell'])['data'];
        $this->assertContains('Barbell_Squat', array_column($rows, 'id'));
        $this->assertSame('Plank', $catalog->search(['q' => 'پلانك'])['data'][0]['name']);
        $this->assertSame('پلانک', $catalog->search(['q' => 'Plank'])['data'][0]['name_fa']);
        $this->assertGreaterThan(0, $catalog->search(['q' => 'سيم كش'])['total']);
    }

    public function test_catalog_requires_admin_authentication_and_valid_filters(): void
    {
        $this->getJson('/api/v1/admin/exercises')->assertUnauthorized();
        $this->get('/coach/exercises')->assertRedirect('/admin');
        $athlete = User::create(['name' => 'Athlete', 'phone' => '09120000981', 'role' => 'athlete', 'password' => 'SyntheticPassword123!']);
        $this->actingAs($athlete)->getJson('/api/v1/admin/exercises')->assertUnauthorized();
        $admin = User::create(['name' => 'Coach', 'phone' => '09120000982', 'email' => 'catalog@example.test', 'role' => 'admin', 'password' => 'SyntheticPassword123!']);
        $this->actingAs($admin)->getJson('/api/v1/admin/exercises')->assertUnauthorized();
        $this->actingAsAdmin($admin);
        $this->getJson('/api/v1/admin/exercises?category=strength&page=2')->assertOk()
            ->assertJsonPath('total', 584)->assertJsonPath('page', 2)->assertJsonCount(24, 'data');
        $this->getJson('/api/v1/admin/exercises?equipment=dumbbell&level=beginner')->assertOk();
        $this->getJson('/api/v1/admin/exercises?category=invalid')->assertUnprocessable();
        $this->getJson('/api/v1/admin/exercises?q[]=invalid')->assertUnprocessable();
        $this->getJson('/api/v1/admin/exercises?page=0')->assertUnprocessable();
        $this->get('/coach/exercises?q='.urlencode('پلانک'))->assertOk()->assertSee('Plank')->assertSee('شکم')
            ->assertSee('/assets/gym-movements/Plank.svg')
            ->assertSee('data-muscle="abdominals"', false);
        $this->get('/coach/exercises?muscle=chest')->assertOk()
            ->assertSee('data-muscle="chest" aria-label="سینه" aria-pressed="true"', false);
        $this->get('/coach/exercises?q=Squat')->assertOk()->assertSee('بانک حرکات ورزشی')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_plan_accepts_known_catalog_id_and_preserves_legacy_custom_exercises(): void
    {
        $this->withoutMiddleware(VerifyAdminCsrfToken::class);
        $admin = User::create(['name' => 'Coach', 'phone' => '09120000983', 'email' => 'plan-catalog@example.test', 'role' => 'admin', 'password' => 'SyntheticPassword123!']);
        $athlete = User::create(['name' => 'Athlete', 'phone' => '09120000984', 'role' => 'athlete', 'password' => 'SyntheticPassword123!']);
        $this->actingAsAdmin($admin);
        $payload = ['athlete_id' => $athlete->id, 'title' => 'Catalogue test', 'status' => 'draft', 'sessions' => [['day' => 'Monday', 'exercises' => [
            ['name' => '3/4 Sit-Up', 'exercise_id' => '3_4_Sit-Up', 'sets' => 3, 'reps' => '12'],
            ['name' => 'Custom exercise', 'sets' => 2, 'reps' => '8'],
        ]]]];
        $id = $this->postJson('/api/v1/admin/training-plans', $payload)->assertCreated()
            ->assertJsonPath('plan.sessions.0.exercises.0.exercise_id', '3_4_Sit-Up')->json('plan.id');
        $this->assertSame('Custom exercise', TrainingPlan::findOrFail($id)->sessions[0]['exercises'][1]['name']);
        $payload['sessions'][0]['exercises'][0]['exercise_id'] = 'unknown-catalog-id';
        $this->putJson('/api/v1/admin/training-plans/'.$id, $payload)->assertUnprocessable();
        $this->assertSame('3_4_Sit-Up', TrainingPlan::findOrFail($id)->sessions[0]['exercises'][0]['exercise_id']);
        unset($payload['sessions'][0]['exercises'][0]['exercise_id']);
        $this->putJson('/api/v1/admin/training-plans/'.$id, $payload)->assertOk();
        $this->assertArrayNotHasKey('exercise_id', TrainingPlan::findOrFail($id)->sessions[0]['exercises'][0]);
    }
}

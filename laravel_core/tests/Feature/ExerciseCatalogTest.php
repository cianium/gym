<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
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
        $this->get('/coach/exercises?q=Squat')->assertOk()->assertSee('بانک حرکات ورزشی')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}

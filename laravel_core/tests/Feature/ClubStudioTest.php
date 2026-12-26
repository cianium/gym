<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\TrainingPlan;
use App\Models\TrainingProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ClubStudioTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role, int $suffix): User
    {
        return User::create(['role'=>$role,'name'=>'Fixture'.$suffix,'phone'=>'0912000730'.$suffix,
            'email'=>'studio'.$suffix.'@example.test','password'=>'SyntheticPassword123!']);
    }

    public function test_private_membership_and_atomic_journal(): void
    {
        $base = '/coach/studio';
        $this->get($base)->assertUnauthorized();
        $owner = $this->person('admin',1);
        $member = $this->person('athlete',2);
        $other = $this->person('admin',3);
        $this->actingAs($member)->get($base)->assertUnauthorized();
        $this->actingAsAdmin($owner)->get($base)->assertOk();
        $this->post($base.'/clubs',['name'=>'North','open'=>1])->assertRedirect();
        $club = DB::table('gym_clubs')->first()->id;
        $url = $base.'/'.$club;
        $issue = ['kind'=>'issue','title'=>'Annual','athlete_id'=>$member->id,'amount'=>120000,
            'starts_on'=>today()->toDateString(),'duration'=>30,'memo'=>'first','event_key'=>(string)Str::uuid()];
        $this->post($url,$issue)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($url,$issue)->assertRedirect();
        $this->assertDatabaseCount('gym_journal',1);
        $this->assertDatabaseHas('gym_terms',['fee_irr'=>1200000,'ends_on'=>today()->addDays(29)->toDateString()]);
        $term = DB::table('gym_terms')->first()->id;
        $this->get($base.'?filter=due')->assertOk()->assertSee('Annual')->assertSee('120,000');
        $this->postJson($url,['event_key'=>(string)Str::uuid()]+$issue)->assertUnprocessable();
        $this->post($url,['event_key'=>(string)Str::uuid(),'starts_on'=>today()->addDays(30)->toDateString()]+$issue)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('gym_terms',2);
        $post = fn ($kind,$fields=[]) => $this->postJson($url,$fields+[
            'kind'=>$kind,'term'=>$term,'event_key'=>(string)Str::uuid(),'memo'=>'receipt']);
        $post('payment',['amount'=>50000])->assertRedirect();
        $post('payment',['amount'=>70001])->assertUnprocessable();
        $post('refund',['amount'=>50001])->assertUnprocessable();
        $post('cancel')->assertUnprocessable();
        $this->get($base)->assertOk()->assertSee('70,000');
        $this->actingAs($member)->get('/athlete/memberships')->assertOk()->assertSee('North')->assertSee('70,000')->assertDontSee('receipt');
        $this->actingAs($this->person('athlete',4))->get('/athlete/memberships')->assertOk()->assertDontSee('North');
        $this->actingAsAdmin($other)->get($base.'?club='.$club)->assertNotFound();
        $post('payment',['amount'=>100])->assertNotFound();
        $this->actingAsAdmin($owner);
        $post('refund',['amount'=>50000])->assertRedirect();
        $post('cancel')->assertRedirect();
        $post('payment',['amount'=>1])->assertUnprocessable();
        $post('expense',['amount'=>10000])->assertRedirect();
        $expense = DB::table('gym_journal')->where('kind','expense')->first()->id;
        $this->get($base)->assertOk()->assertSee('برگشت این هزینه');
        $post('reverse',compact('expense'))->assertRedirect();
        $post('reverse',compact('expense'))->assertUnprocessable();
        $this->assertDatabaseCount('gym_journal',7);
        $csv = $this->get($base.'?club='.$club.'&export=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('payment,cash,receivable,500000', $csv);
        $this->assertStringNotContainsString('receipt',$csv);
        $this->get($base.'?until='.today()->subDay()->toDateString())->assertOk()
            ->assertViewHas('flow',fn ($flow)=>$flow->isEmpty())->assertViewHas('billed',1200000);
        $this->get($base.'?filter=cancelled')->assertOk()->assertSee('لغوشده');
    }

    public function test_only_own_completed_sessions_contribute_volume(): void
    {
        $coach = $this->person('admin',1);
        $member = $this->person('athlete',2);
        $plan = TrainingPlan::create(['coach_id'=>$coach->id,'athlete_id'=>$member->id,
            'title'=>'Example','status'=>'published','sessions'=>[['day'=>'A','exercises'=>[['name'=>'Squat']]]]]);
        foreach ([0,1,29] as $days) {
            $entry = new TrainingProgress(['training_plan_id'=>$plan->id,'athlete_id'=>$member->id,
                'session_day'=>'A','performed_on'=>today()->subDays($days)->toDateString(),'effort'=>7]);
            $entry->workout = ['finished_at'=>$days===1 ? null : now()->toIso8601String(),
                'exercises'=>[['name'=>'Squat','exercise_id'=>null,'sets'=>[['kg'=>42.5,'reps'=>8]]]]];
            $entry->save();
        }
        $this->actingAsAdmin($coach)->get('/coach/studio')->assertOk()->assertSee('340.00')->assertSee('Squat')
            ->assertViewHas('report',fn ($r)=>$r['periods'][1]['sessions']===1 && $r['periods'][0]['sets']===1 && $r['periods'][1]['reports']===2);
        $this->actingAsAdmin($this->person('admin',3))->get('/coach/studio?athlete='.$member->id)->assertNotFound();
    }
}

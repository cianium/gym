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

    private function termFixture(): array
    {
        $owner = $this->person('admin',1);
        $member = $this->person('athlete',2);
        $member->forceFill(['phone_verified_at'=>now()])->save();
        $this->actingAsAdmin($owner)->post('/coach/studio/clubs',['name'=>'First','open'=>1])->assertSessionHasNoErrors();
        $club = DB::table('gym_clubs')->first()->id;
        $this->post('/coach/studio/'.$club,['kind'=>'issue','title'=>'Annual','athlete_id'=>$member->id,
            'amount'=>100000,'starts_on'=>today()->toDateString(),'duration'=>30,'memo'=>'first','event_key'=>(string)Str::uuid()])
            ->assertSessionHasNoErrors();
        return [$owner,$member,$club,DB::table('gym_terms')->first()->id];
    }

    public function test_delegation_single_use_pass_and_meal_publication(): void
    {
        [$owner,$member,$club,$term] = $this->termFixture();
        $team = '/coach/team/'.$club;
        $other = $this->person('athlete',3);
        $other->forceFill(['phone_verified_at'=>now()])->save();
        $this->get('/coach/team')->assertOk();
        $this->post($team,['phone'=>$other->phone,'attendance'=>1])->assertSessionHasNoErrors();
        $this->actingAs($other)->get('/coach/team')->assertOk()->assertDontSee('برنامه‌ساز تغذیه');
        $this->post('/athlete/memberships/'.$term.'/pass')->assertNotFound();
        $pass = $this->actingAs($member)->post('/athlete/memberships/'.$term.'/pass')->assertOk()->assertSee('<svg',false);
        $code = $pass->viewData('code');
        $this->assertNotEmpty($pass->viewData('path'));
        $this->actingAs($other)->post($team.'/visit',['mode'=>'in','code'=>$code])->assertSessionHasNoErrors();
        $this->postJson($team.'/visit',['mode'=>'in','code'=>$code])->assertUnprocessable();
        $visit = DB::table('gym_visits')->first()->id;
        $this->post($team.'/visit',['mode'=>'out','visit'=>$visit])->assertSessionHasNoErrors();
        $this->assertNotNull(DB::table('gym_visits')->first()->left_at);
        $stale = $this->actingAs($member)->post('/athlete/memberships/'.$term.'/pass')->assertOk()->viewData('code');
        $this->travel(91)->seconds();
        $this->actingAs($other)->postJson($team.'/visit',['mode'=>'in','code'=>$stale])->assertUnprocessable();
        $this->travelBack();
        $meal = ['term'=>$term,'day'=>today()->toDateString(),'title'=>'MealABC','meals'=>['lunch'=>'Test lunch']];
        $this->postJson($team.'/meal',['mode'=>'draft']+$meal)->assertForbidden();
        $this->actingAsAdmin($owner)->post($team,['user_id'=>$other->id,'nutrition'=>1])->assertSessionHasNoErrors();
        $this->actingAs($other)->post($team.'/meal',['mode'=>'draft']+$meal)->assertSessionHasNoErrors();
        $this->get('/coach/team')->assertOk()->assertSee('MealABC')->assertDontSee('ثبت حضور');
        $this->actingAs($member)->get('/athlete/memberships')->assertOk()->assertDontSee('MealABC');
        $plan = DB::table('gym_meals')->first()->id;
        $this->actingAs($other)->post($team.'/meal',['mode'=>'publish','plan'=>$plan]+$meal)->assertSessionHasNoErrors();
        $this->actingAs($member)->get('/athlete/memberships')->assertOk()->assertSee('Test lunch');
        $this->actingAsAdmin($owner)->post($team,['user_id'=>$other->id])->assertSessionHasNoErrors();
        $this->actingAs($other)->get('/coach/team')->assertForbidden();
    }

    public function test_verified_wallet_payment_and_late_bank_return(): void
    {
        [$owner,$member,$club,$term] = $this->termFixture();
        config(['services.zarinpal.sandbox'=>false,'services.zarinpal.merchant_id'=>str_repeat('x',36)]);
        $this->app->forgetInstance(\App\Services\Payments\PaymentService::class);
        $this->app->forgetInstance(\App\Services\Payments\ZarinpalGateway::class);
        $http = \Illuminate\Support\Facades\Http::class;
        $http::preventStrayRequests();
        $http::fake([
            '*/request.json'=>$http::sequence()->push(['data'=>['code'=>100,'authority'=>'A000000001']])
                ->push(['data'=>['code'=>100,'authority'=>'A000000002']]),
            '*/verify.json'=>$http::sequence()->push([],503)->push(['data'=>['code'=>100,'ref_id'=>'bank1']])
                ->push(['data'=>['code'=>101,'ref_id'=>'bank2']]),
        ]);
        $path = '/athlete/memberships/'.$term.'/pay';
        $id = (string)Str::uuid();
        $this->actingAs($member)->post($path,['key'=>$id,'purpose'=>'deposit','amount'=>60000])
            ->assertRedirect('https://payment.zarinpal.com/pg/StartPay/A000000001');
        $callback = '/athlete/membership-payment/'.$id;
        $this->get($callback.'?Status=OK&Authority=incorrect')->assertNotFound();
        $this->get($callback.'?Status=OK&Authority=A000000001')->assertRedirect();
        $this->assertDatabaseHas('gym_payments',['id'=>$id,'status'=>'pending']);
        $this->assertDatabaseCount('gym_journal',1);
        $this->post($callback.'/retry')->assertRedirect();
        $this->get($callback.'?Status=OK&Authority=A000000001')->assertRedirect();
        $this->assertDatabaseCount('gym_journal',2);
        $cmd = ['key'=>(string)Str::uuid(),'purpose'=>'wallet','amount'=>40000];
        $this->post($path,$cmd)->assertRedirect();
        $this->post($path,$cmd)->assertRedirect();
        $this->assertDatabaseCount('gym_journal',3);
        $this->postJson($path,['key'=>(string)Str::uuid()]+$cmd)->assertUnprocessable();
        $id = (string)Str::uuid();
        $this->post($path,['key'=>$id,'purpose'=>'tuition','amount'=>60000])->assertRedirect();
        $this->actingAsAdmin($owner)->post('/coach/studio/'.$club,['kind'=>'payment','term'=>$term,
            'event_key'=>(string)Str::uuid(),'amount'=>10000,'memo'=>'cash'])->assertSessionHasNoErrors();
        $this->actingAs($member)->get('/athlete/membership-payment/'.$id.'?Status=OK&Authority=A000000002')->assertRedirect();
        $this->assertSame(300000,\App\Services\Payments\ClubLedger::balance($club,$member->id));
        $this->get('/athlete/memberships')->assertOk()->assertSee('30,000');
        $this->actingAsAdmin($owner)->get('/coach/studio')->assertOk()->assertViewHas('received',1000000)
            ->assertViewHas('wallets',300000);
    }

    public function test_super_admin_license_guards_and_branding(): void
    {
        [$owner,$member,$club,$term] = $this->termFixture();
        $root = $this->person('admin',5);
        config(['services.gym_platform.admins'=>[(string)$root->id]]);
        $path = '/admin/platform';
        $this->get($path)->assertForbidden();
        $this->actingAs($root)->get($path)->assertUnauthorized();
        $this->actingAsAdmin($root)->get($path)->assertOk()->assertSee('First');
        $url = $path.'/clubs/'.$club;
        $act = fn($action,$revision,$extra=[])=>$this->postJson($url,$extra+compact('action','revision')+[
            'key'=>(string)Str::uuid(),'reason'=>'tested',
        ]);
        $act('activate',0,['until'=>today()->addDays(2)->toDateString()])->assertRedirect();
        $act('extend',0,['days'=>10])->assertUnprocessable();
        $act('extend',1,['days'=>10])->assertRedirect();
        $this->assertDatabaseHas('gym_clubs',['id'=>$club,'license_until'=>today()->addDays(12)->toDateString()]);
        $act('suspend',2)->assertRedirect();
        $this->assertDatabaseCount('gym_audit',3);
        $this->actingAs($member)->postJson('/athlete/memberships/'.$term.'/pass')->assertUnprocessable();
        $this->actingAsAdmin($owner)->postJson('/coach/studio/'.$club,[
            'kind'=>'payment','term'=>$term,'amount'=>1,'memo'=>'test','event_key'=>(string)Str::uuid()
        ])->assertUnprocessable();
        $this->get('/notifications')->assertOk()->assertSee('تغییر لایسنس');
        $this->post('/notifications',['action'=>'all'])->assertRedirect();
        $this->actingAsAdmin($root);
        $act('activate',3,['until'=>today()->toDateString()])->assertRedirect();
        $this->get($path.'?state=active')->assertOk()->assertSee('تاریخچه تغییرات');
        $brand = '/coach/studio/'.$club.'/brand';
        $this->postJson($brand,['accent'=>'#339911'])->assertNotFound();
        $this->actingAsAdmin($owner)->postJson($brand,['accent'=>'invalid'])->assertUnprocessable();
        $logo = \Illuminate\Http\UploadedFile::fake()->image('logo.png',80,80);
        $this->post($brand,['brand_name'=>'StudioOne','accent'=>'#aa11bb','logo'=>$logo])->assertSessionHasNoErrors();
        $key = DB::table('gym_clubs')->where('id',$club)->value('logo_key');
        $this->get('/club-logo/'.$key)->assertOk()->assertHeader('Content-Type','image/png');
        $this->actingAs($member)->get('/athlete/memberships')->assertOk()->assertSee('StudioOne');
        $this->get('/notifications')->assertOk()->assertDontSee('تغییر لایسنس');
        $this->travel(2)->days();
        $this->postJson('/athlete/memberships/'.$term.'/pass')->assertUnprocessable();
        $this->travelBack();
    }

    public function test_notice_consent_deduplication_and_ambiguous_sms(): void
    {
        [$owner,$member,$club,$term] = $this->termFixture();
        $notices = \App\Services\Notifications\ClubNotices::class;
        config(['services.gym_platform.sms_enabled'=>true,'services.gym_platform.body_id'=>123,
            'services.gym_platform.token'=>'fixture']);
        $this->actingAs($member)->post('/notifications',['action'=>'enable'])->assertSessionHasNoErrors();
        $http = \Illuminate\Support\Facades\Http::class;
        $http::preventStrayRequests();
        $http::fake(['*/shared/fixture'=>$http::sequence()->push(['recId'=>99])->push([],503)]);
        foreach (['test1','test1','test2'] as $key) $notices::add($club,$member->id,$key,'notice','private');
        $notices::dispatch();
        $notices::dispatch();
        $this->assertDatabaseHas('gym_inbox',['event_key'=>'test1','sms'=>'accepted','receipt'=>'99']);
        $this->assertDatabaseHas('gym_inbox',['event_key'=>'test2','sms'=>'unknown']);
        $notices::add($club,$member->id,'test3','notice','private');
        $this->post('/notifications',['action'=>'disable'])->assertRedirect();
        $notices::dispatch();
        $http::assertSentCount(2);
        $this->assertDatabaseHas('gym_inbox',['event_key'=>'test3','sms'=>'cancelled']);
        $this->travel(25)->days();
        $notices::reminders();
        $notices::reminders();
        $this->assertSame(1,DB::table('gym_inbox')->where('event_key','term-end:'.$term)->count());
        $this->travelBack();
    }

    public function test_new_club_pending_and_owner_alert_is_private(): void
    {
        $root = $this->person('admin',6);
        $owner = $this->person('admin',7);
        config(['services.gym_platform.admins'=>[(string)$root->id]]);
        $this->actingAsAdmin($owner)->post('/coach/studio/clubs',['name'=>'South','open'=>1])->assertSessionHasNoErrors();
        $club = DB::table('gym_clubs')->first();
        $this->assertSame('pending',$club->license_state);
        $this->postJson('/coach/studio/'.$club->id.'/brand',['accent'=>'#f57722'])->assertUnprocessable();
        $this->actingAsAdmin($root)->get('/admin/platform?state=pending')->assertOk()->assertSee('South');
        $send = ['action'=>'notify','reason'=>'PrivateAlert','revision'=>0,'key'=>(string)Str::uuid()];
        for ($i=0;$i<2;$i++) $this->post('/admin/platform/clubs/'.$club->id,$send)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('gym_inbox',1);
        $this->get('/notifications')->assertOk()->assertDontSee('PrivateAlert');
        $this->actingAsAdmin($owner)->get('/notifications')->assertOk()->assertSee('PrivateAlert');
    }
}

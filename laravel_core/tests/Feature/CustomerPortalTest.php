<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\VerifyAdminCsrfToken;
use App\Models\CoachMessage;
use App\Models\DigitalEntitlement;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    private function athlete(string $phone, string $role = 'athlete'): User
    {
        $user = User::create(['name' => 'Portal fixture', 'phone' => $phone, 'role' => $role, 'password' => 'FixturePassword!123']);
        $user->forceFill(['phone_verified_at' => now(), 'created_at' => now()->subDays(2)])->save();
        return $user;
    }

    private function order(string $id, string $phone, ?User $owner = null): Order
    {
        return Order::create([
            'id' => $id,
            'athlete_id' => $owner?->id,
            'order_number' => 'QA-' . $id,
            'tracking_code' => 'RECEIPT-' . $id,
            'access_token' => bin2hex(random_bytes(24)),
            'gateway' => 'zarinpal',
            'payment_status' => 'paid',
            'customer_phone' => $phone,
            'customer_name' => 'Receipt name',
            'customer_address' => 'Private delivery address',
            'subtotal_toman' => 120000,
            'total_amount_toman' => 120000,
        ]);
    }

    public function test_orders_follow_account_binding_and_only_eligible_legacy_receipts(): void
    {
        $athlete = $this->athlete('09120000000');
        $other = $this->athlete('09120000001');
        $bound = $this->order('bound', $other->phone, $athlete);
        $foreign = $this->order('foreign', $athlete->phone, $other);
        $legacy = $this->order('legacy', '+989120000000');
        $old = $this->order('old', $athlete->phone);
        $old->forceFill(['created_at' => now()->subWeek()])->save();
        $bound->items()->create(['title' => 'Physical kit', 'type' => 'physical', 'qty' => 2, 'unit_price_toman' => 60000]);

        $history = $this->actingAs($athlete)->getJson('/api/v1/athlete/orders')->assertOk()
            ->assertJsonCount(2, 'orders')->assertJsonFragment(['id' => $bound->id])
            ->assertJsonFragment(['id' => $legacy->id])
            ->assertJsonFragment(['title' => 'Physical kit', 'type' => 'physical', 'qty' => 2])
            ->assertJsonPath('has_more', false);
        $history->assertDontSee($bound->access_token, false)->assertDontSee('Private delivery address');
        $this->getJson('/api/v1/orders/bound')->assertOk();
        $this->getJson('/api/v1/orders/legacy')->assertOk();
        $missing = $this->getJson('/api/v1/orders/missing')->assertNotFound()->json();
        $this->withCookie('wl_order_token_foreign', $foreign->access_token)
            ->getJson('/api/v1/orders/foreign')->assertNotFound()->assertExactJson($missing);
        $this->getJson('/api/v1/orders/old')->assertNotFound()->assertExactJson($missing);
        $this->getJson('/api/v1/orders/old', ['X-Order-Token' => $old->access_token])->assertOk();
    }

    public function test_receipt_download_respects_entitlement_and_consumes_only_authorized_quota(): void
    {
        $owner = $this->athlete('09120000000');
        $other = $this->athlete('09120000001');
        $order = $this->order('download', $owner->phone, $owner);
        $token = 'dl_' . str_repeat('a', 24);
        $order->items()->create([
            'product_id' => 'training', 'title' => 'Workout PDF', 'type' => 'digital',
            'qty' => 1, 'unit_price_toman' => 120000, 'download_token' => $token,
        ]);
        $entitlement = DigitalEntitlement::create([
            'token' => $token, 'order_id' => $order->id, 'product_id' => 'training', 'customer_phone' => $owner->phone,
            'downloads_used' => 0, 'max_downloads' => 1, 'expires_at' => now()->addDay(),
        ]);

        Storage::fake('private_downloads')->put('training.pdf', '%PDF-1.4 fixture');
        $uri = '/api/v1/downloads/' . $token;
        $this->actingAs($other)->withCookie('wl_order_token_download', $order->access_token)
            ->getJson($uri)->assertUnauthorized();
        $this->assertSame(0, $entitlement->fresh()->downloads_used);
        $this->actingAs($owner)->getJson('/api/v1/orders/download')->assertOk()
            ->assertJsonPath('items.0.downloadStatus', 'available')->assertJsonPath('items.0.downloadToken', $token);
        $this->get($uri, ['X-Customer-Phone' => '+989120000000'])->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')->assertDownload('training-program-training.pdf');
        $this->getJson($uri)->assertTooManyRequests()->assertJsonPath('code', 'DOWNLOAD_QUOTA_EXCEEDED');
        $this->getJson('/api/v1/orders/download')->assertOk()
            ->assertJsonPath('items.0.downloadStatus', 'limit')->assertJsonPath('items.0.downloadToken', null);
        $this->assertSame(1, $entitlement->fresh()->downloads_used);
    }

    public function test_message_read_only_updates_displayed_messages_for_this_athlete(): void
    {
        $this->withoutMiddleware(VerifyAdminCsrfToken::class);
        $athlete = $this->athlete('09120000000');
        $other = $this->athlete('09120000001');
        $coach = $this->athlete('09120000002', 'admin');
        $foreign = CoachMessage::create(['athlete_id' => $other->id, 'sender_id' => $coach->id, 'body' => 'Private']);
        $seen = CoachMessage::create(['athlete_id' => $athlete->id, 'sender_id' => $coach->id, 'body' => 'Displayed']);
        $unseen = CoachMessage::create(['athlete_id' => $athlete->id, 'sender_id' => $coach->id, 'body' => 'New arrival']);

        $this->actingAs($athlete)->postJson('/api/v1/athlete/messages/read', ['through_id' => $seen->id])->assertOk();
        $this->assertNotNull($seen->fresh()->read_by_athlete_at);
        $this->assertNull($unseen->fresh()->read_by_athlete_at);
        $this->assertNull($foreign->fresh()->read_by_athlete_at);
    }
}

<?php

namespace Tests\Feature;

use App\Models\BillingProfile;
use App\Models\User;
use App\Services\Commerce\ProductCatalog;
use App\Services\PayPalService;
use App\Services\TakeoverPresaleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OneTimeBillingTest extends TestCase
{
    use RefreshDatabase;

    private User $fan;

    protected function beforeRefreshingDatabase(): void
    {
        if (! app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Estas pruebas requieren APP_ENV=testing y SQLite en memoria.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 10)->startOfDay());
        Http::preventStrayRequests();
        $this->fan = User::factory()->create(['royal_status' => 'open', 'royal_ends_at' => null]);
        $this->actingAs($this->fan);
        $paypal = $this->mock(PayPalService::class);
        $paypal->shouldReceive('createOrder')->andReturn(['order_id' => 'QA-A'], ['order_id' => 'QA-B']);
        $paypal->shouldReceive('captureOrder')->andReturnUsing(fn ($id) => [
            'order_id' => $id, 'capture_id' => 'CAP-'.$id, 'payer_id' => null, 'payload' => [],
        ]);
        $paypal->shouldReceive('verifyWebhook')->andReturnTrue();
    }

    private function purchase(array $keys): string
    {
        $data = [
            'identifier' => $this->fan->email, 'customer_name' => 'QA Local',
            'customer_email' => $this->fan->email, 'customer_country' => 'Panama',
            'product_keys' => $keys, 'currency' => 'USD',
        ];
        $id = $this->postJson('/checkout/paypal/orders', $data)->assertOk()->json('paypal_order_id');
        $this->postJson('/checkout/paypal', [...$data, 'paypal_order_id' => $id])
            ->assertOk()->assertJsonPath('status', 'completed');

        return 'CAP-'.$id;
    }

    public function test_one_time_purchase_does_not_announce_a_scheduled_charge(): void
    {
        app(TakeoverPresaleSeeder::class)->seed();
        $this->purchase([TakeoverPresaleSeeder::KEY]);
        $account = $this->get('/account')->assertOk();
        $billing = $account->viewData('billingSummary');
        $this->assertNull($billing['subscription_id']);
        $this->assertNull($billing['next_payment_date']);
        $this->assertNull($billing['amount']);
        $this->assertNull($billing['action']);
        $account->assertSee('Royal Pass access until')
            ->assertDontSee('Next charge')->assertDontSee('$3.99')
            ->assertDontSee('Pause subscription')->assertDontSee('Reactivate subscription');
        $before = $this->fan->billingProfile()->sole()->getAttributes();
        $this->post(route('account.subscription.pause'))->assertSessionHas('account_billing_status', 'No active subscription to pause.');
        $this->assertSame($before, $this->fan->billingProfile()->sole()->getAttributes());
        $this->mock(ProductCatalog::class)->shouldReceive('find')->andThrow(new \RuntimeException('Catalog unavailable'));
        $this->get('/account')->assertOk()->assertDontSee('Next charge')->assertDontSee('Pause subscription');
    }

    public function test_one_time_ticket_and_its_refund_preserve_a_real_subscription_and_only_its_confirmed_charge(): void
    {
        app(TakeoverPresaleSeeder::class)->seed();
        $profile = BillingProfile::create([
            'user_id' => $this->fan->id, 'provider' => 'paypal',
            'provider_subscription_id' => 'SUB-123', 'provider_customer_id' => 'BUYER-123',
            'status' => 'active', 'current_period_ends_at' => now()->addWeek(),
            'metadata' => ['next_payment' => ['at' => now()->addWeek()->toAtomString(), 'amount_cents' => 875, 'currency' => 'USD']],
        ]);
        $before = $profile->fresh()->getAttributes();
        $capture = $this->purchase([TakeoverPresaleSeeder::KEY]);
        $this->assertSame($before, $profile->fresh()->getAttributes());
        $this->get('/account')->assertOk()->assertSee('Next charge')->assertSee('$8.75')->assertSee('Pause subscription');
        $this->postJson('/paypal/refund', [
            'event_type' => 'PAYMENT.CAPTURE.REFUNDED',
            'resource' => ['id' => 'R-ROYAL', 'amount' => ['value' => '20.00', 'currency_code' => 'USD'],
                'supplementary_data' => ['related_ids' => ['capture_id' => $capture]]],
        ])->assertOk();
        $this->assertSame($before, $profile->fresh()->getAttributes());
        $this->app->make(PayPalService::class)->shouldReceive('suspendSubscription')->once()->with('SUB-123', \Mockery::type('string'));
        $this->post(route('account.subscription.pause'))->assertSessionHas('account_billing_status', 'Subscription paused.');
        $this->assertSame('paused', $profile->fresh()->status);
        $this->get('/account')->assertOk()->assertSee('Reactivate subscription')
            ->assertSee(config('user_hub.paypal_manage_url'), false)->assertDontSee('Next charge')->assertDontSee('Pause subscription');
    }

    public function test_incomplete_or_stale_provider_data_never_announces_a_charge(): void
    {
        $profile = BillingProfile::create([
            'user_id' => $this->fan->id, 'provider' => 'paypal',
            'provider_subscription_id' => 'SUB-456', 'status' => 'active',
            'current_period_ends_at' => now()->addMonth(),
        ]);
        foreach ([null, ['at' => now()->addMonth()->toAtomString()], ['at' => 'invalid', 'amount_cents' => 399, 'currency' => 'USD'],
            ['at' => now()->subDay()->toAtomString(), 'amount_cents' => 399, 'currency' => 'USD']] as $next) {
            $profile->update(['metadata' => ['next_payment' => $next]]);
            $this->get('/account')->assertOk()->assertSee('Pause subscription')
                ->assertDontSee('Next payment date')->assertDontSee('Next charge')->assertDontSee('$3.99');
        }
    }
}

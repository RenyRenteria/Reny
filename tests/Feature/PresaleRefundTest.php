<?php

namespace Tests\Feature;

use App\Models\AccessEvent;
use App\Models\Order;
use App\Models\OrderRefund;
use App\Models\PaypalRefundReview;
use App\Models\Ticket;
use App\Models\User;
use App\Reports\DashboardReportService;
use App\Reports\ReportRange;
use App\Services\Commerce\TicketInventory;
use App\Services\PayPalService;
use App\Services\TakeoverPresaleSeeder;
use App\Services\TicketCodeService;
use App\Services\UserHubPurchaseSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PresaleRefundTest extends TestCase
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

    private function refund(string $capture, string $amount, string $id = 'QA-REFUND-01', ?string $line = null, string $currency = 'USD'): TestResponse
    {
        return $this->postJson('/paypal/refund', [
            'event_type' => 'PAYMENT.CAPTURE.REFUNDED',
            'resource' => [
                'id' => $id, 'custom_id' => $line,
                'amount' => ['value' => $amount, 'currency_code' => $currency],
                'supplementary_data' => ['related_ids' => ['capture_id' => $capture]],
            ],
        ]);
    }

    public function test_refunding_only_the_renewal_preserves_the_first_paid_pass(): void
    {
        $this->purchase(['royal']);
        $until = $this->fan->fresh()->royal_ends_at;
        $this->travel(1)->day();
        $renewal = $this->purchase(['royal']);
        $this->assertTrue($this->fan->fresh()->royal_ends_at->gt($until));
        $this->refund($renewal, '3.99')->assertOk();
        $this->assertSame('completed', Order::where('provider_capture_id', 'CAP-QA-A')->sole()->status);
        $user = $this->fan->fresh();
        $this->assertSame([true, $until->toDateString()], [$user->hasRoyalAccess(), $user->royal_ends_at->toDateString()]);
    }

    public function test_a_partial_refund_cannot_void_both_tickets_and_release_both_seats(): void
    {
        $event = app(TakeoverPresaleSeeder::class)->seed();
        $stock = app(TicketInventory::class);
        $before = $stock->remaining($event);
        $capture = $this->purchase([TakeoverPresaleSeeder::KEY, TakeoverPresaleSeeder::KEY]);
        $this->assertSame(4000, (int) Order::sum('amount_cents'));
        $this->assertSame(2, Ticket::where('status', 'confirmed')->count());
        $this->assertSame($before - 2, $stock->remaining($event));
        $this->refund($capture, '20.00')->assertOk()->assertJsonPath('status', 'pending_assignment');
        $this->refund($capture, '20.00')->assertOk()->assertJsonPath('refunded_orders', 0);
        $this->refund($capture, '20.01', 'OVER')->assertUnprocessable();
        $review = PaypalRefundReview::sole();
        $this->assertSame(2000, (int) Order::sum('refund_amount_cents') + $review->amount_cents);
        $this->assertSame(398, $stock->remaining($event));
        $this->assertNet(2000);
        [$first, $second] = Ticket::orderBy('id')->get();
        $url = route('admin.refunds.assign', $review);
        $data = ['amounts' => [$second->order_id => '20.00']];
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $this->actingAs($editor)->withSession(['admin_authenticated_at' => now()->timestamp])
            ->post($url, $data)->assertForbidden();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->withSession(['admin_authenticated_at' => now()->timestamp]);
        $this->post($url, ['amounts' => [9999 => '20']])->assertSessionHasErrors('amounts');
        $this->post($url, ['amounts' => [$first->order_id => '10']])->assertSessionHasErrors('amounts');
        $this->post($url, $data)->assertRedirect();
        $this->post($url, $data)->assertConflict();
        $this->assertSame($admin->id, $review->fresh()->assigned_by);
        $this->assertNotNull($review->fresh()->assigned_at);
        $this->assertSame(2000, (int) Order::sum('refund_amount_cents'));
        $this->assertNet(2000);
        $this->assertSame(399, $stock->remaining($event));
        $this->assertSame('confirmed', $first->fresh()->status);
        $this->assertSame('refunded', $second->fresh()->status);
        $this->assertTrue($this->fan->fresh()->royal_ends_at->eq(now()->addMonth()));
        $this->refund($capture, '20.00')->assertOk()->assertJsonPath('refunded_orders', 0);
        $codes = app(TicketCodeService::class);
        $this->postJson('/tickets/check-in', ['code' => $codes->displayCode($second)])->assertNotFound();
        $this->postJson('/tickets/check-in', ['code' => $codes->displayCode($first)])->assertOk();
    }

    private function scan(Ticket $ticket): TestResponse
    {
        return $this->postJson(route('tickets.check-in'), [
            'code' => app(TicketCodeService::class)->displayCode($ticket),
        ]);
    }

    public function test_refunding_an_admission_does_not_restore_stock_or_hide_a_historical_oversale(): void
    {
        $event = app(TakeoverPresaleSeeder::class)->seed();
        $event->update(['metadata' => [...$event->metadata, 'inventory' => 2]]);
        $capture = $this->purchase([TakeoverPresaleSeeder::KEY, TakeoverPresaleSeeder::KEY]);
        [$first, $used] = Ticket::orderBy('id')->get();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->withSession(['admin_authenticated_at' => now()->timestamp]);
        $time = $this->scan($used)->assertOk()->json('checked_in_at');
        $this->refund($capture, '20')->assertJsonPath('status', 'pending_assignment');
        $this->scan($first)->assertConflict()->assertJsonPath('status', 'refund_pending');
        $this->assertNull($first->fresh()->checked_in_at);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('El cupo sigue ocupado');
        $this->post(route('admin.refunds.assign', PaypalRefundReview::sole()), [
            'amounts' => [$used->order_id => '20.00'],
        ])->assertRedirect();

        $this->assertNet(2000);
        $this->assertSame('refunded', $used->fresh()->status);
        $this->assertSame($time, $used->fresh()->checked_in_at->toIso8601String());
        $this->scan($used)->assertNotFound();
        $this->scan($first)->assertOk();
        $this->assertSame(2, AccessEvent::where('event_name', 'ticket_checked_in')->count());
        $inventory = app(TicketInventory::class);
        $this->assertSame(0, $inventory->remaining($event));
        $this->assertSame(0, DB::transaction(fn () => $inventory->remaining($event, lock: true)));
        $this->artisan('commerce:audit-refunds')->assertSuccessful();

        $event->update(['metadata' => [...$event->metadata, 'inventory' => 1]]);
        $this->artisan('commerce:audit-refunds')
            ->expectsOutput("Evento #{$event->id} con aforo excedido: 2 de 1 cupos comprometidos.")
            ->assertFailed();
    }

    public function test_an_automatic_refund_releases_only_unused_places_and_does_not_block_another_capture(): void
    {
        $event = app(TakeoverPresaleSeeder::class)->seed();
        $pair = $this->purchase([TakeoverPresaleSeeder::KEY, TakeoverPresaleSeeder::KEY]);
        $single = $this->purchase([TakeoverPresaleSeeder::KEY]);
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MODERATOR]));
        $this->refund($pair, '20', 'A')->assertJsonPath('status', 'pending_assignment');
        $this->scan(Ticket::oldest('id')->first())->assertConflict()->assertJsonPath('status', 'refund_pending');
        $used = Ticket::latest('id')->first();
        $this->scan($used)->assertOk();
        $this->refund($single, '20', 'B')->assertJsonPath('refunded_orders', 1);
        $this->assertNotNull($used->fresh()->checked_in_at);
        $this->assertSame(397, app(TicketInventory::class)->remaining($event));
        $this->refund($pair, '20', 'C')->assertJsonPath('refunded_orders', 2);
        $this->assertSame(399, app(TicketInventory::class)->remaining($event));
        $this->assertNet(0);
    }

    public function test_two_pending_refunds_covering_the_capture_close_both_lines_once(): void
    {
        $event = app(TakeoverPresaleSeeder::class)->seed();
        $capture = $this->purchase([TakeoverPresaleSeeder::KEY, TakeoverPresaleSeeder::KEY]);
        $this->refund($capture, '20', 'A')->assertJsonPath('status', 'pending_assignment');
        $review = PaypalRefundReview::sole();
        $this->travel(1)->minute();
        $this->refund($capture, '20', 'B')->assertOk()->assertJsonPath('refunded_orders', 2)
            ->assertJsonPath('royal_status', 'refunded');
        foreach (['A', 'B'] as $id) {
            $this->refund($capture, '20', $id)->assertOk()->assertJsonPath('refunded_orders', 0);
            $this->assertSame(2000, OrderRefund::where('provider_refund_id', $id)->sole()->amount_cents);
        }
        $this->assertTrue($review->refunded_at->eq(OrderRefund::where('provider_refund_id', 'A')->sole()->refunded_at));
        $this->assertNotNull($review->fresh()->assigned_at);
        $this->assertNull($review->fresh()->assigned_by);
        $this->assertSame(400, app(TicketInventory::class)->remaining($event));
        $this->assertNet(0);
        $this->assertFalse($this->fan->fresh()->hasRoyalAccess());
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->withSession(['admin_authenticated_at' => now()->timestamp]);
        foreach (Ticket::all() as $ticket) {
            $this->scan($ticket)->assertNotFound();
        }
        $this->post(route('admin.refunds.assign', $review), ['amounts' => [1 => '20']])->assertConflict();
        $this->artisan('commerce:audit-refunds')->assertSuccessful();
    }

    public function test_total_refund_respects_the_explicit_line_and_splits_earlier_refunds_by_balance(): void
    {
        app(TakeoverPresaleSeeder::class)->seed();
        $capture = $this->purchase([TakeoverPresaleSeeder::KEY, TakeoverPresaleSeeder::KEY]);
        $line = Order::oldest('id')->first();
        $this->refund($capture, '2.50', 'A', $line->provider_order_id)->assertOk();
        $this->refund($capture, '4.50', 'B')->assertJsonPath('status', 'pending_assignment');
        $this->refund($capture, '23', 'C')->assertJsonPath('status', 'pending_assignment');
        $this->refund($capture, '10', 'D', $line->provider_order_id)->assertJsonPath('refunded_orders', 2);
        $this->assertSame(1000, $line->refunds()->where('provider_refund_id', 'D')->sole()->amount_cents);
        $this->assertSame([300, 2000], OrderRefund::where('provider_refund_id', 'C')->orderBy('order_id')->pluck('amount_cents')->all());
        $this->assertSame(0, PaypalRefundReview::whereNull('assigned_at')->count());
        $this->assertSame(2, Ticket::where('status', 'refunded')->count());
        $this->assertNet(0);
    }

    public function test_mixed_capture_preserves_digital_purchase_and_audit_only_reports_inconsistencies(): void
    {
        app(TakeoverPresaleSeeder::class)->seed();
        $capture = $this->purchase(['deluxe', TakeoverPresaleSeeder::KEY]);
        $ticket = Ticket::sole();
        $this->refund($capture, '20', 'LINE', $ticket->order->provider_order_id)->assertOk();
        $this->assertDatabaseHas('user_unlocks', ['product_key' => 'deluxe', 'status' => 'available']);
        $this->assertTrue($this->fan->fresh()->hasRoyalAccess());
        $this->artisan('commerce:audit-refunds')->assertSuccessful();

        $ticket->refresh()->update(['status' => 'confirmed']);
        $this->fan->update(['royal_status' => 'refunded']);
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $this->scan($ticket)->assertNotFound();
        $this->artisan('commerce:audit-refunds')->expectsOutput('Diferencias o pendientes encontrados: 2.')->assertFailed();
        $this->assertSame('confirmed', $ticket->fresh()->status);
        $this->assertFalse($this->fan->fresh()->hasRoyalAccess());
    }

    private function assertNet(int $cents): void
    {
        $reports = new DashboardReportService(ReportRange::fromRequest(request()));
        $this->assertSame($cents, $reports->kpis()['sales'][0]['current']);
        $this->assertSame($cents, array_sum(array_column($reports->products(), 'net_cents')));
    }

    public function test_only_full_line_coverage_releases_one_ticket_then_the_remaining_balance_releases_the_other(): void
    {
        $event = app(TakeoverPresaleSeeder::class)->seed();
        $stock = app(TicketInventory::class);
        $capture = $this->purchase([TakeoverPresaleSeeder::KEY, TakeoverPresaleSeeder::KEY]);
        $line = Order::orderByDesc('id')->first()->provider_order_id;
        $this->refund($capture, '10', 'A', $line)->assertOk();
        $this->assertSame(398, $stock->remaining($event));
        $this->assertSame(2, Ticket::where('status', 'confirmed')->count());
        $this->refund($capture, '10.01', 'EXCESS', $line)->assertUnprocessable();
        $this->refund($capture, '10', 'B', $line)->assertOk();
        $this->assertSame(399, $stock->remaining($event));
        $this->refund($capture, '20', 'C')->assertOk();
        $this->assertSame(400, $stock->remaining($event));
        $this->assertFalse($this->fan->fresh()->hasRoyalAccess());
        $this->assertSame(2, Ticket::where('status', 'refunded')->count());
        $this->assertNet(0);
    }

    public function test_invalid_amounts_currency_or_capture_cannot_change_the_order(): void
    {
        $capture = $this->purchase(['royal']);
        foreach (['', '0', '0.001', '-1', '1e0', '4.00'] as $amount) {
            $this->refund($capture, $amount)->assertUnprocessable();
        }
        $this->refund($capture, '3.99', currency: 'EUR')->assertUnprocessable();
        $this->refund('NO-MATCH', '3.99', line: Order::sole()->provider_order_id)->assertNotFound();
        $this->assertDatabaseCount('order_refunds', 0);
        $this->assertTrue($this->fan->fresh()->hasRoyalAccess());
    }

    public function test_refunding_the_initial_purchase_counts_from_the_renewal_and_does_not_revive_expired_months(): void
    {
        $first = $this->purchase(['royal']);
        $this->travel(1)->day();
        $second = $this->purchase(['royal']);
        $until = now()->addMonth();
        $this->refund($first, '3.99')->assertOk();
        $user = $this->fan->fresh();
        $this->assertTrue($user->hasRoyalAccess());
        $this->assertTrue($user->royal_ends_at->eq($until));
        $this->assertTrue($user->billingProfile->current_period_ends_at->eq($until));
        $this->refund($second, '3.99', 'SECOND')->assertOk();
        $this->assertFalse($user->fresh()->hasRoyalAccess());
    }

    public function test_expired_ticket_month_remains_expired_after_refunding_later_pass(): void
    {
        app(TakeoverPresaleSeeder::class)->seed();
        $this->purchase([TakeoverPresaleSeeder::KEY]);
        $until = $this->fan->fresh()->royal_ends_at;
        $this->travel(2)->months();
        $this->refund($this->purchase(['royal']), '3.99')->assertOk();
        $this->assertTrue($this->fan->fresh()->royal_ends_at->eq($until));
        $this->assertFalse($this->fan->fresh()->hasRoyalAccess());
    }

    public function test_replaying_a_refund_after_an_interrupted_sync_finishes_the_job_once(): void
    {
        app(TakeoverPresaleSeeder::class)->seed();
        $capture = $this->purchase([TakeoverPresaleSeeder::KEY]);
        $this->mock(UserHubPurchaseSync::class)->shouldReceive('recordRefund')->once()
            ->andThrow(new \RuntimeException('QA simulated interruption'));
        $this->refund($capture, '20.00')->assertServerError();
        $this->assertDatabaseCount('order_refunds', 0);
        $this->assertSame('completed', Order::sole()->status);
        $this->assertSame('confirmed', Ticket::sole()->status);
        $this->assertTrue($this->fan->fresh()->hasRoyalAccess());
        $this->app->forgetInstance(UserHubPurchaseSync::class);
        $this->refund($capture, '20.00')->assertOk();
        $this->refund($capture, '20.00')->assertOk()->assertJsonPath('refunded_orders', 0);
        $this->assertDatabaseCount('order_refunds', 1);
        $this->assertSame('refunded', Order::sole()->status);
        $this->assertSame('refunded', Ticket::sole()->status);
    }

    public function test_control_single_full_refund_and_normal_duplicate(): void
    {
        app(TakeoverPresaleSeeder::class)->seed();
        $capture = $this->purchase([TakeoverPresaleSeeder::KEY]);
        $this->refund($capture, '20.00')->assertOk()->assertJsonPath('refunded_orders', 1);
        $this->refund($capture, '20.00')->assertOk()->assertJsonPath('refunded_orders', 0);
        $this->assertDatabaseCount('order_refunds', 1);
        $this->assertSame('refunded', Ticket::sole()->status);
    }
}

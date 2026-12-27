<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\Services\Commerce\TicketInventory;
use App\Services\PayPalService;
use App\Services\TakeoverPresaleSeeder;
use App\Services\TicketCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AccountTicketsTest extends TestCase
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

    public function test_the_buyer_can_find_both_paid_ticket_codes(): void
    {
        app(TakeoverPresaleSeeder::class)->seed();
        $this->purchase([TakeoverPresaleSeeder::KEY, TakeoverPresaleSeeder::KEY]);
        $tickets = Ticket::where('status', 'confirmed')->get();
        $this->assertCount(2, $tickets);
        $this->post('/logout');
        $this->post('/login', ['identifier' => $this->fan->email, 'password' => 'password'])->assertSessionHasNoErrors();
        $account = $this->get('/account')->assertOk();
        $events = $account->viewData('registeredEvents');
        $target = $events->first()['cta_url'];
        $account->assertSee('Mis entradas')->assertSee('2 entradas');
        $this->assertCount(1, $events);
        $event = app(TakeoverPresaleSeeder::class)->seed();
        $event->update(['metadata' => [...$event->metadata, 'inventory' => 2]]);
        $this->assertSame(0, app(TicketInventory::class)->remaining($event));
        $first = app(TicketCodeService::class)->displayCode($tickets->first());
        $second = app(TicketCodeService::class)->displayCode($tickets->last());
        $this->assertNotSame($first, $second);
        $this->get($target)->assertOk()->assertSee($first)->assertSee($second);
        $tickets->first()->update(['status' => 'checked_in']);
        $this->get($target)->assertSee('Usada')->assertDontSee($first)->assertSee($second);
        $tickets->last()->update(['status' => 'refunded']);
        $this->get($target)->assertDontSee($second);
        $this->actingAs(User::factory()->create())->get($target)->assertNotFound();
        $this->post('/logout');
        $this->get($target)->assertRedirect(route('login'));
    }

    public function test_guest_checkout_owns_both_tickets(): void
    {
        auth()->logout();
        $this->fan->email = 'guest@example.test';
        app(TakeoverPresaleSeeder::class)->seed();
        $this->purchase([TakeoverPresaleSeeder::KEY, TakeoverPresaleSeeder::KEY]);
        $this->assertAuthenticated();
        $target = $this->get('/account')->assertSee('2 entradas')->viewData('registeredEvents')->first()['cta_url'];
        $page = $this->get($target)->assertOk();
        foreach (Ticket::all() as $ticket) {
            $page->assertSee(app(TicketCodeService::class)->displayCode($ticket));
        }
    }
}

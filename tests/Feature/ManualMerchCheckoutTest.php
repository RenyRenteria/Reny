<?php

namespace Tests\Feature;

use App\Models\ManualMerchCheckout;
use App\Models\Order;
use App\Models\User;
use App\Models\YoycolProduct;
use App\Services\Commerce\OfficialMerch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ManualMerchCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'manual_merch.enabled' => true, 'manual_merch.shipping_mode' => 'separate',
            'yoycol.enabled' => false, 'yoycol.access_key' => null, 'yoycol.secret_key' => null,
            'services.paypal.base_url' => 'https://paypal.test',
            'services.paypal.client_id' => 'test', 'services.paypal.client_secret' => 'test',
            'admin.cms_enabled' => true,
        ]);
        Http::preventStrayRequests();
    }

    public function test_all_eight_pieces_open_checkout_without_supplier_credentials_or_catalog(): void
    {
        $pieces = app(OfficialMerch::class)->pieces();
        foreach (['/', '/newlanding', '/store', '/merch'] as $path) {
            $response = $this->get($path)->assertOk()->assertSee('El envío se cotiza y cobra por separado');
            foreach ($pieces as $piece) {
                $response->assertSee('/store/checkout/merch-'.$piece['code']);
            }
        }
        foreach ($pieces as $piece) {
            $product = app(OfficialMerch::class)->manualProduct($piece['code']);
            $this->get('/store/checkout/'.$product['key'])->assertOk()
                ->assertSee($piece['name'])->assertSee('Confirm total')->assertSee('Shipping is not included.');
            $this->assertFileExists(public_path(parse_url($product['image_url'], PHP_URL_PATH)));
        }
        $this->get('/store/checkout/merch-DRAGON-WING')->assertSee('US3')->assertSee('US13');
        $this->assertDatabaseCount('yoycol_products', 0);
        Http::assertNothingSent();
    }

    public function test_disabled_or_unconfirmed_shipping_cannot_charge(): void
    {
        config(['manual_merch.shipping_mode' => null]);
        $this->get('/store/checkout/merch-V3-T07')->assertNotFound();
        $this->postJson('/checkout/merch/V3-T07/quote', $this->address())->assertNotFound();
        config(['manual_merch.shipping_mode' => 'included', 'manual_merch.enabled' => false]);
        $this->postJson('/checkout/paypal/orders', $this->customer())->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        Http::assertNothingSent();
    }

    public function test_manual_mode_disables_new_supplier_checkout_even_if_legacy_integration_is_enabled(): void
    {
        config(['yoycol.enabled' => true]);
        $product = YoycolProduct::create([
            'template_id' => 'OLD-TEMPLATE', 'design_code' => 'OLD-DESIGN', 'title' => 'Old supplier listing',
            'price_cents' => 4000, 'published' => true, 'synced_at' => now(),
            'variants' => [['id' => 'M', 'sku' => 'OLD-SKU', 'label' => 'M']],
        ]);
        $this->assertFalse($product->purchasable());
        $this->get('/store/checkout/'.$product->productKey())->assertNotFound();
        $this->postJson(route('yoycol.quote', $product), $this->address())->assertNotFound();
        config(['manual_merch.shipping_mode' => null]);
        $this->assertCount(0, app(OfficialMerch::class)->checkoutLinks());
        Http::assertNothingSent();
    }

    public function test_quote_checks_size_address_and_disclosure_and_encrypts_delivery_data(): void
    {
        foreach ([['variant_id' => 'invalid'], ['quantity' => 11], ['shipping_acknowledged' => false], ['address' => []]] as $invalid) {
            $this->postJson('/checkout/merch/V3-T07/quote', array_replace($this->address(), $invalid))->assertUnprocessable();
        }
        $quote = $this->quote(['quantity' => 2, 'amount_cents' => 1, 'shipping_cents' => 1]);
        $quote->assertJsonPath('amount_cents', 8000)->assertJsonPath('shipping_label', 'Quoted and paid separately');
        $saved = ManualMerchCheckout::findOrFail($quote->json('quote_id'));
        $this->assertSame('Test Street 123', $saved->snapshot['address']['address1']);
        $this->assertStringNotContainsString('Test Street', $saved->getRawOriginal('snapshot'));
        Http::assertNothingSent();
    }

    public function test_shipping_modes_produce_server_owned_totals(): void
    {
        config(['manual_merch.shipping_mode' => 'included']);
        $this->quote()->assertJsonPath('amount_cents', 4000)->assertJsonPath('shipping_cents', 0);
        config(['manual_merch.shipping_mode' => 'fixed', 'manual_merch.shipping_cents' => 1250]);
        $this->quote(['quantity' => 2])->assertJsonPath('amount_cents', 9250)->assertJsonPath('shipping_cents', 1250);
        config(['manual_merch.shipping_cents' => -1]);
        $this->postJson('/checkout/merch/V3-T07/quote', $this->address())->assertNotFound();
    }

    public function test_only_current_session_can_use_a_quote_once_for_its_original_product(): void
    {
        $this->fakePaypal();
        $id = $this->quote()->json('quote_id');
        $payload = [...$this->customer(), 'manual_merch_quote_id' => $id];
        $this->postJson('/checkout/paypal/orders', [...$payload, 'product_keys' => ['merch-T02']])->assertUnprocessable();
        $this->withSession(['manual_merch.quote_token' => 'different-browser']);
        $this->postJson('/checkout/paypal/orders', $payload)->assertUnprocessable();
        Http::assertNothingSent();
        $id = $this->quote()->json('quote_id');
        $payload['manual_merch_quote_id'] = $id;
        $this->postJson('/checkout/paypal/orders', $payload)->assertOk();
        $this->postJson('/checkout/paypal/orders', $payload)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_expired_quotes_changed_prices_and_shipping_must_be_reconfirmed(): void
    {
        $id = $this->quote()->json('quote_id');
        $payload = [...$this->customer(), 'manual_merch_quote_id' => $id];
        config(['official_merch.products.0.price' => 41]);
        $this->postJson('/checkout/paypal/orders', $payload)->assertUnprocessable();
        config(['official_merch.products.0.price' => 40, 'manual_merch.shipping_mode' => 'included']);
        $this->postJson('/checkout/paypal/orders', $payload)->assertUnprocessable();
        config(['manual_merch.shipping_mode' => 'separate']);
        $this->travel(16)->minutes();
        $this->postJson('/checkout/paypal/orders', $payload)->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_mixed_bags_and_local_references_cannot_bypass_manual_checkout(): void
    {
        $id = $this->quote()->json('quote_id');
        $payload = [...$this->customer(), 'manual_merch_quote_id' => $id];
        $this->postJson('/checkout/paypal/orders', [...$payload, 'product_keys' => ['merch-V3-T07', 'royal']])->assertUnprocessable();
        $this->postJson('/checkout/local', [...$payload, 'local_reference' => 'BANK123456'])->assertUnprocessable();
        $this->postJson('/checkout/paypal/orders', $this->customer())->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        Http::assertNothingSent();
    }

    public function test_completed_payment_preserves_size_quantity_and_address_without_supplier_orders(): void
    {
        config(['manual_merch.shipping_mode' => 'fixed', 'manual_merch.shipping_cents' => 1250]);
        $this->fakePaypal('92.50');
        $id = $this->quote(['quantity' => 2])->json('quote_id');
        $payload = [...$this->customer(), 'manual_merch_quote_id' => $id];
        $this->postJson('/checkout/paypal/orders', $payload)->assertOk();
        Http::assertSent(fn ($r) => $r->url() === 'https://paypal.test/v2/checkout/orders'
            && $r['purchase_units'][0]['amount']['value'] === '92.50'
            && $r['purchase_units'][0]['amount']['breakdown']['shipping']['value'] === '12.50'
            && $r['purchase_units'][0]['items'][0]['quantity'] === '2'
            && $r['purchase_units'][0]['items'][0]['name'] === 'Camiseta Marfil vivo · M'
            && $r['purchase_units'][0]['shipping']['address']['country_code'] === 'PA');
        $this->postJson('/checkout/paypal', [...$payload, 'paypal_order_id' => 'PAYPAL-MANUAL'])->assertOk()->assertJsonPath('status', 'completed');
        $order = Order::firstOrFail();
        $this->assertSame('completed', $order->status);
        $this->assertSame('manual', $order->metadata['merch']['fulfillment']);
        $this->assertSame(2, $order->metadata['merch']['quantity']);
        $this->assertSame('M', $order->manualMerchCheckout->snapshot['variant']);
        $this->assertNotNull($order->royal_granted_until);
        $this->assertDatabaseCount('yoycol_fulfillments', 0);
        Http::assertNotSent(fn ($r) => ! str_starts_with($r->url(), 'https://paypal.test/'));
    }

    public function test_timeout_cannot_be_cancelled_or_recaptured_and_is_recovered_without_charging_again(): void
    {
        $this->fakePaypal(timeout: true);
        $payload = [...$this->customer(), 'manual_merch_quote_id' => $this->quote()->json('quote_id')];
        $this->postJson('/checkout/paypal/orders', $payload)->assertOk();
        $capture = [...$payload, 'paypal_order_id' => 'PAYPAL-MANUAL'];
        $this->postJson('/checkout/paypal', $capture)->assertStatus(502);
        $this->postJson('/checkout/paypal/orders/cancel', ['paypal_order_id' => 'PAYPAL-MANUAL'])->assertUnprocessable();
        $this->postJson('/checkout/paypal', $capture)->assertUnprocessable();
        config(['manual_merch.enabled' => false]);
        $this->artisan('merch:recover-payments')->assertSuccessful();
        $order = Order::firstOrFail();
        $this->assertSame('completed', $order->status);
        $this->assertSame('CAPTURE-MANUAL', $order->provider_capture_id);
        $until = $order->royal_granted_until->toIso8601String();
        $this->artisan('merch:recover-payments')->assertSuccessful();
        $this->assertSame($until, $order->fresh()->royal_granted_until->toIso8601String());
        $this->assertCount(1, Http::recorded(fn ($r) => str_ends_with($r->url(), '/capture')));
    }

    public function test_wrong_amount_remains_pending_and_refunded_orders_are_not_recovered(): void
    {
        $this->fakePaypal('1.00');
        $payload = [...$this->customer(), 'manual_merch_quote_id' => $this->quote()->json('quote_id')];
        $this->postJson('/checkout/paypal/orders', $payload)->assertOk();
        $this->postJson('/checkout/paypal', [...$payload, 'paypal_order_id' => 'PAYPAL-MANUAL'])->assertUnprocessable();
        $this->artisan('merch:recover-payments')->assertSuccessful();
        $this->assertSame('pending', Order::firstOrFail()->status);
        Order::firstOrFail()->update(['refund_amount_cents' => 4000]);
        $this->fakePaypal();
        $this->artisan('merch:recover-payments')->assertSuccessful();
        $this->assertSame('pending', Order::firstOrFail()->status);
        $this->assertNull(Order::firstOrFail()->royal_granted_until);
    }

    public function test_operator_can_read_delivery_but_guests_and_fans_cannot(): void
    {
        $this->fakePaypal();
        $payload = [...$this->customer(), 'manual_merch_quote_id' => $this->quote()->json('quote_id')];
        $this->postJson('/checkout/paypal/orders', $payload)->assertOk();
        $this->get(route('admin.manual-merch.orders'))->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('admin.manual-merch.orders'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->withSession(['admin_authenticated_at' => now()->timestamp])
            ->get(route('admin.manual-merch.orders'))->assertOk()
            ->assertSee('Test Street 123')->assertSee('No despachar')->assertSee('Pendiente de cotizar');
    }

    private function address(): array
    {
        return ['variant_id' => 'M', 'quantity' => 1, 'shipping_acknowledged' => true, 'address' => [
            'firstName' => 'Test', 'lastName' => 'Buyer', 'email' => 'buyer@example.test', 'phone' => '+50760000000',
            'country' => 'PA', 'province' => 'Panama', 'city' => 'Panama', 'address1' => 'Test Street 123', 'zip' => '0801',
        ]];
    }

    private function customer(): array
    {
        return ['identifier' => 'buyer@example.test', 'customer_name' => 'Test Buyer', 'customer_email' => 'buyer@example.test',
            'customer_phone' => '+50760000000', 'customer_country' => 'PA', 'product_keys' => ['merch-V3-T07'], 'currency' => 'USD'];
    }

    private function quote(array $overrides = [])
    {
        return $this->postJson('/checkout/merch/V3-T07/quote', [...$this->address(), ...$overrides])->assertOk();
    }

    private function fakePaypal(string $amount = '40.00', bool $timeout = false): void
    {
        Http::fake(function ($request) use ($amount, $timeout) {
            if (str_ends_with($request->url(), '/token')) {
                return Http::response(['access_token' => 'test-token']);
            }
            if (str_ends_with($request->url(), '/capture') && $timeout) {
                return Http::response([], 504);
            }
            if (str_ends_with($request->url(), '/capture') || $request->method() === 'GET') {
                return Http::response(['id' => 'PAYPAL-MANUAL', 'status' => 'COMPLETED', 'purchase_units' => [['payments' => ['captures' => [[
                    'id' => 'CAPTURE-MANUAL', 'status' => 'COMPLETED', 'amount' => ['value' => $amount, 'currency_code' => 'USD'],
                ]]]]]]);
            }

            return Http::response(['id' => 'PAYPAL-MANUAL']);
        });
    }
}

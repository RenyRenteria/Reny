<?php

namespace Tests\Feature;

use App\Models\ManualMerchCheckout;
use App\Models\Order;
use App\Models\PaypalRefundReview;
use App\Models\User;
use App\Models\YoycolProduct;
use App\Services\Commerce\MerchCatalog;
use App\Services\Commerce\OfficialMerch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function test_all_pieces_open_checkout_without_supplier_credentials_or_catalog(): void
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
                ->assertSee(str_replace('Hoodie ', 'Sudadera ', $piece['name']))
                ->assertSee('Confirmar total')->assertSee('El envío se cotiza y cobra por separado');
            $this->assertFileExists(public_path(parse_url($product['image_url'], PHP_URL_PATH)));
        }
        $this->get('/store/checkout/merch-DRAGON-WING')->assertSee('US3')->assertSee('US13');
        $this->assertDatabaseCount('yoycol_products', 0);
        Http::assertNothingSent();
    }

    public function test_retired_ceniza_jacket_cannot_be_ordered_from_saved_links(): void
    {
        config(['manual_merch.shipping_mode' => 'yoycol_standard']);
        $this->get('/store/checkout/merch-V3-J09')->assertNotFound();
        $this->postJson('/checkout/merch/V3-J09/quote', $this->address())->assertNotFound();
        $this->postJson('/checkout/paypal/orders', [...$this->customer(), 'product_keys' => ['merch-V3-J09']])
            ->assertUnprocessable();
        $this->assertDatabaseCount('manual_merch_checkouts', 0);
        $this->assertDatabaseCount('orders', 0);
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

    public function test_standard_storefront_offers_the_same_checkouts_on_every_page(): void
    {
        config(['manual_merch.shipping_mode' => 'yoycol_standard']);
        foreach (['/', '/newlanding', '/store', '/merch'] as $path) {
            $response = $this->get($path)->assertOk()->assertDontSee('todavía no se pueden comprar')
                ->assertDontSee('V3-J09')->assertDontSee('Chaqueta Ceniza')
                ->assertDontSee('Consultar Dragon Wing')->assertDontSee('Consultar envío')
                ->assertDontSee('store-collection-note', false)
                ->assertDontSee('El envío estándar de Yoycol se suma antes de pagar, excepto en Dragon Wing.')
                ->assertDontSee('El envío de las zapatillas se cotiza y cobra aparte')
                ->assertDontSee('Impuestos de importación aparte, si aplican.');
            foreach (app(OfficialMerch::class)->pieces() as $piece) {
                $name = str_replace('Hoodie ', 'Sudadera ', $piece['name']);
                $response->assertSee('aria-label="Comprar '.$name.'"', false)
                    ->assertSee(route('store.checkout', 'merch-'.$piece['code']));
            }
        }
        Http::assertNothingSent();
    }

    public function test_missing_paypal_settings_close_the_catalog_direct_links_and_quotes(): void
    {
        foreach (['client_id', 'client_secret'] as $field) {
            config(["services.paypal.{$field}" => '']);
            $this->get('/merch')->assertOk()->assertDontSee('/store/checkout/merch-')->assertSee('Consultar Camiseta Marfil vivo');
            $this->get('/store/checkout/merch-V3-T07')->assertNotFound();
            $this->get('/store/checkout/merch-DRAGON-WING')->assertNotFound();
            $this->postJson('/checkout/merch/DRAGON-WING/quote', [...$this->address(), 'variant_id' => 'US3'])->assertNotFound();
            $this->postJson('/checkout/merch/V3-T07/quote', $this->address())->assertNotFound();
            config(["services.paypal.{$field}" => 'test']);
        }
        $this->assertDatabaseCount('manual_merch_checkouts', 0);
        Http::assertNothingSent();
    }

    public function test_standard_shipping_uses_only_verified_bases_and_destinations(): void
    {
        config(['manual_merch.shipping_mode' => 'yoycol_standard']);
        $links = app(OfficialMerch::class)->checkoutLinks();
        $this->assertCount(8, $links);
        $this->get('/merch')->assertDontSee('El envío estándar de Yoycol')
            ->assertSee('/store/checkout/merch-T02')->assertSee('/store/checkout/merch-DRAGON-WING');
        $this->get('/store/checkout/merch-T02')->assertOk()->assertSee('Envío estándar')
            ->assertSee('El envío estándar de Yoycol se suma antes de pagar según la pieza, el destino y la cantidad.')
            ->assertSee('No incluye posibles impuestos de importación.')
            ->assertSee('data-first="1192" data-additional="595"', false)->assertDontSee('value="CN"', false);

        $request = $this->address();
        foreach (['CN', 'ZZ'] as $country) {
            $request['address']['country'] = $country;
            $this->postJson('/checkout/merch/T02/quote', $request)->assertUnprocessable()->assertJsonValidationErrors('address.country');
        }
        config(['yoycol_standard.3MTXZB23.A area' => [1192, null]]);
        $this->postJson('/checkout/merch/T02/quote', $this->address())->assertUnprocessable();
        config(['yoycol_standard.3MTXZB23' => []]);
        $this->assertCount(5, app(OfficialMerch::class)->checkoutLinks());
        $this->get('/store/checkout/merch-T02')->assertNotFound();
        $this->assertDatabaseCount('manual_merch_checkouts', 0);
        Http::assertNothingSent();
    }

    public function test_dragon_wing_charges_only_the_pairs_and_records_separate_shipping(): void
    {
        config(['manual_merch.shipping_mode' => 'yoycol_standard']);
        $this->fakePaypal('358.00');
        $this->get('/store/checkout/merch-DRAGON-WING?size=US13')->assertOk()
            ->assertSee('data-shipping-mode="separate"', false)->assertSee('Total sin envío')
            ->assertSee('value="US13" checked', false)->assertSee('El envío se cotiza y cobra por separado')
            ->assertDontSee('El envío estándar')->assertDontSee('data-first=');
        $this->get('/store/checkout/merch-DRAGON-WING?size=US14')->assertDontSee('checked', false);
        $url = '/checkout/merch/DRAGON-WING/quote';
        $request = [...$this->address(), 'variant_id' => 'US13', 'quantity' => 2];
        foreach ([['variant_id' => 'US14'], ['variant_id' => 'M'], ['shipping_acknowledged' => false]] as $invalid) {
            $this->postJson($url, [...$request, ...$invalid])->assertUnprocessable();
        }
        $quote = $this->postJson($url, [...$request, 'amount_cents' => 1, 'shipping_level' => 'included'])->assertOk()
            ->assertJsonPath('shipping_level', 'separate')->assertJsonPath('shipping_cents', 0)
            ->assertJsonPath('amount_cents', 35800)->assertJsonPath('shipping_label', 'Quoted and paid separately');
        $payload = [...$this->customer(), 'product_keys' => ['merch-DRAGON-WING'], 'manual_merch_quote_id' => $quote->json('quote_id')];
        config(['manual_merch.shipping_mode' => 'included']);
        $this->postJson('/checkout/paypal/orders', $payload)->assertUnprocessable();
        Http::assertNothingSent();
        config(['manual_merch.shipping_mode' => 'yoycol_standard']);
        $this->postJson('/checkout/paypal/orders', $payload)->assertOk();
        Http::assertSent(fn ($r) => $r->url() === 'https://paypal.test/v2/checkout/orders'
            && $r['purchase_units'][0]['amount']['value'] === '358.00'
            && $r['purchase_units'][0]['items'][0]['name'] === 'Dragon Wing Sneaker · US13'
            && $r['purchase_units'][0]['items'][0]['quantity'] === '2');
        $this->postJson('/checkout/paypal', [...$payload, 'paypal_order_id' => 'PAYPAL-MANUAL'])->assertOk()
            ->assertJsonPath('status', 'completed');
        $this->assertSame('separate', Order::sole()->metadata['merch']['shipping_mode']);
        $this->assertDatabaseCount('yoycol_fulfillments', 0);
    }

    public function test_standard_rates_use_the_base_destination_and_quantity_in_cents(): void
    {
        config(['manual_merch.shipping_mode' => 'yoycol_standard']);
        foreach ([
            ['V3-T07', 'PA', 1, 1192], ['T02', 'US', 3, 1099 + 2 * 606],
            ['V3-T02', 'GB', 2, 857 + 364], ['V3-H07', 'MX', 2, 2299 + 1723],
            ['HOODIE-DRAGON-SOMBRA', 'PA', 2, 2211 + 1614],
            ['H07', 'AU', 1, 2008], ['V3-H07', 'CO', 10, 3928 + 9 * 2811],
            ['GORRA-DRAGON-GRIS', 'CA', 2, 804 + 202],
        ] as [$code, $country, $quantity, $shipping]) {
            $request = $this->address();
            $request['address']['country'] = $country;
            $request['quantity'] = $quantity;
            $this->postJson("/checkout/merch/{$code}/quote", $request)->assertOk()
                ->assertJsonPath('shipping_cents', $shipping)->assertJsonPath('shipping_level', 'yoycol_standard');
        }
        Http::assertNothingSent();
    }

    public function test_dragon_sombra_hoodie_has_its_own_quote_and_paypal_item(): void
    {
        config(['manual_merch.shipping_mode' => 'yoycol_standard']);
        $this->fakePaypal('92.11');
        $quote = $this->postJson('/checkout/merch/HOODIE-DRAGON-SOMBRA/quote', [...$this->address(), 'variant_id' => '6XL'])
            ->assertOk()->assertJsonPath('subtotal_cents', 7000)->assertJsonPath('amount_cents', 9211);
        $payload = [...$this->customer(), 'manual_merch_quote_id' => $quote->json('quote_id')];

        $this->postJson('/checkout/paypal/orders', [...$payload, 'product_keys' => ['merch-V3-T02']])->assertUnprocessable();
        Http::assertNothingSent();
        $this->postJson('/checkout/paypal/orders', [...$payload, 'product_keys' => ['merch-HOODIE-DRAGON-SOMBRA']])->assertOk();
        Http::assertSent(fn ($r) => $r->url() === 'https://paypal.test/v2/checkout/orders'
            && $r['purchase_units'][0]['items'][0]['name'] === 'Hoodie Dragón sombra · 6XL'
            && $r['purchase_units'][0]['amount']['value'] === '92.11');
    }

    public function test_standard_shipping_is_rechecked_before_sending_the_total_to_paypal(): void
    {
        config(['manual_merch.shipping_mode' => 'yoycol_standard']);
        $id = $this->quote(['quantity' => 2, 'shipping_cents' => 1, 'amount_cents' => 1])
            ->assertJsonPath('shipping_cents', 1787)->assertJsonPath('amount_cents', 9787)->json('quote_id');
        $payload = [...$this->customer(), 'manual_merch_quote_id' => $id];
        config(['yoycol_standard.3MTXZB23.A area' => [1192, 600]]);
        $this->postJson('/checkout/paypal/orders', $payload)->assertUnprocessable()->assertJsonValidationErrors('shipping');
        config(['yoycol_standard.3MTXZB23.A area' => null]);
        $this->postJson('/checkout/paypal/orders', $payload)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        Http::assertNothingSent();

        config(['yoycol_standard.3MTXZB23.A area' => [1192, 595]]);
        $this->fakePaypal('97.87');
        $this->postJson('/checkout/paypal/orders', $payload)->assertOk();
        Http::assertSent(fn ($r) => $r->url() === 'https://paypal.test/v2/checkout/orders'
            && $r['purchase_units'][0]['amount']['value'] === '97.87'
            && $r['purchase_units'][0]['amount']['breakdown']['item_total']['value'] === '80.00'
            && $r['purchase_units'][0]['amount']['breakdown']['shipping']['value'] === '17.87'
            && $r['purchase_units'][0]['shipping']['address']['country_code'] === 'PA');
        $this->postJson('/checkout/paypal', [...$payload, 'paypal_order_id' => 'PAYPAL-MANUAL'])->assertOk();
        $this->assertSame(1787, Order::sole()->metadata['merch']['shipping_cents']);
        $this->assertDatabaseCount('yoycol_fulfillments', 0);
        Http::assertNotSent(fn ($r) => ! str_starts_with($r->url(), 'https://paypal.test/'));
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
        $actor = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $original = MerchCatalog::published();
        MerchCatalog::change($actor, MerchCatalog::collection()->head_id, function ($catalog) {
            $catalog['items'][0]['price_cents'] = 4100;

            return $catalog;
        }, publish: true);
        $this->postJson('/checkout/paypal/orders', $payload)->assertUnprocessable();
        MerchCatalog::change($actor, MerchCatalog::collection()->head_id, fn () => $original, publish: true);
        config(['manual_merch.shipping_mode' => 'included']);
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

    public static function edits(): array
    {
        return [
            'quantity' => ['PA', 2, 1787, 9787],
            'country' => ['US', 1, 1099, 5099],
            'both' => ['US', 2, 1705, 9705],
        ];
    }

    #[DataProvider('edits')]
    public function test_only_the_latest_quote_can_start_payment(string $country, int $quantity, int $shipping, int $total): void
    {
        config(['manual_merch.shipping_mode' => 'yoycol_standard']);
        $this->fakePaypal();
        $first = $this->quote()->assertJsonPath('amount_cents', 5192)->json('quote_id');
        $latest = $this->quote([
            'address' => [...$this->address()['address'], 'country' => $country],
            'quantity' => $quantity,
        ])->assertJsonPath('amount_cents', $total)->assertJsonPath('shipping_cents', $shipping)->json('quote_id');

        $this->postJson('/checkout/paypal/orders', [...$this->customer(), 'manual_merch_quote_id' => $first])
            ->assertUnprocessable()->assertJsonValidationErrors('shipping');
        $this->assertDatabaseCount('orders', 0);
        Http::assertNothingSent();

        $payment = [...$this->customer(), 'customer_country' => $country, 'manual_merch_quote_id' => $latest];
        $this->postJson('/checkout/paypal/orders', $payment)
            ->assertOk()->assertJsonPath('paypal_order_id', 'PAYPAL-MANUAL');
        $this->postJson('/checkout/paypal/orders', $payment)
            ->assertUnprocessable()->assertJsonValidationErrors('shipping');
        $this->assertDatabaseCount('orders', 1);
        Http::assertSentCount(2); // One token request and one PayPal order, even on retry.
        Http::assertSent(fn ($r) => $r->url() === 'https://paypal.test/v2/checkout/orders'
            && $r['purchase_units'][0]['shipping']['address']['country_code'] === $country
            && $r['purchase_units'][0]['items'][0]['quantity'] === (string) $quantity
            && $r['purchase_units'][0]['amount']['currency_code'] === 'USD'
            && $r['purchase_units'][0]['amount']['breakdown']['item_total']['value'] === number_format($quantity * 40, 2, '.', '')
            && $r['purchase_units'][0]['amount']['breakdown']['shipping']['value'] === number_format($shipping / 100, 2, '.', '')
            && $r['purchase_units'][0]['amount']['value'] === number_format($total / 100, 2, '.', ''));
    }

    public function test_edit_rejects_old_and_late_quotes_but_does_not_cancel_another_tab(): void
    {
        $this->fakePaypal();
        $flow = (string) Str::uuid();
        $other = (string) Str::uuid();
        $first = $this->quote(['flow_id' => $flow, 'revision' => 1])->json('quote_id');
        $second = $this->quote(['flow_id' => $other, 'revision' => 1])->json('quote_id');
        $this->postJson('/checkout/merch/V3-T07/invalidate', ['flow_id' => $flow, 'revision' => 3])->assertOk();
        $this->postJson('/checkout/merch/V3-T07/quote', [...$this->address(), 'flow_id' => $flow, 'revision' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('shipping');
        $this->postJson('/checkout/paypal/orders', [...$this->customer(), 'manual_merch_quote_id' => $first])
            ->assertUnprocessable()->assertJsonValidationErrors('shipping');
        Http::assertNothingSent();
        $this->postJson('/checkout/paypal/orders', [...$this->customer(), 'manual_merch_quote_id' => $second])->assertOk();
    }

    public function test_approved_sizes_and_guide_are_rendered_on_the_real_checkout(): void
    {
        config(['manual_merch.shipping_mode' => 'yoycol_standard']);
        foreach (config('official_merch.products') as $piece) {
            $base = config('official_merch.yoycol_bases.'.$piece['yoycol_base_code']);
            $html = $this->get('/store/checkout/merch-'.$piece['code'])->assertOk()
                ->assertSeeInOrder(['data-estimate-total', 'Ingresar mi dirección', 'id="address" hidden', 'name="firstName"'], false)
                ->assertDontSee('Vista de prueba')->getContent();
            $dom = new \DOMDocument;
            @$dom->loadHTML($html);
            $xpath = new \DOMXPath($dom);
            $this->assertSame(count($base['sizes']), $xpath->query('//input[@name="variant_id"]')->length);
            $checked = $xpath->query('//input[@name="variant_id" and @checked]');
            if ($piece['code'] === 'GORRA-DRAGON-GRIS') {
                $this->assertSame('M', $checked->item(0)->getAttribute('value'));
                $this->assertSame(0, $xpath->query('//dialog[@id="size-guide"]')->length);
            } else {
                $this->assertSame(0, $checked->length);
                $this->assertSame($base['sizes'], array_keys($base['measurements']));
                $this->assertSame(count($base['sizes']), $xpath->query('//tr[@data-size]')->length);
            }
        }
        $this->get('/merch/dragon-wing')->assertOk()->assertDontSee('Consultar envío')
            ->assertSee('/store/checkout/merch-DRAGON-WING')->assertSee('Comprar');
        Http::assertNothingSent();
    }

    public function test_dispatch_uses_original_purchase_and_requires_separate_shipping_receipt_and_tracking(): void
    {
        config(['manual_merch.shipping_mode' => 'yoycol_standard']);
        $this->fakePaypal('179.00');
        $id = $this->postJson('/checkout/merch/DRAGON-WING/quote', [...$this->address(), 'variant_id' => 'US8'])->assertOk()
            ->assertJsonPath('amount_cents', 17900)->json('quote_id');
        $payload = [...$this->customer(), 'product_keys' => ['merch-DRAGON-WING'], 'manual_merch_quote_id' => $id];
        $this->postJson('/checkout/paypal/orders', $payload)->assertOk();
        $actor = User::factory()->create(['role' => User::ROLE_ADMIN]);
        MerchCatalog::change($actor, MerchCatalog::collection()->head_id, function ($catalog) {
            $catalog['items'] = array_filter($catalog['items'], fn ($item) => $item['code'] !== 'DRAGON-WING');

            return $catalog;
        }, publish: true);
        $this->postJson('/checkout/paypal', [...$payload, 'paypal_order_id' => 'PAYPAL-MANUAL'])->assertOk();
        $this->actingAs($actor)->withSession(['admin_authenticated_at' => now()->timestamp]);
        $order = Order::sole();
        $url = route('admin.merch.advance', $order);
        $requests = Http::recorded()->count();
        $this->get(route('admin.manual-merch.orders', ['q' => 'MANUAL', 'stage' => 'shipping']))
            ->assertSee('US8')->assertSee('Dragon Wing Sneaker')->assertSee('179.00');
        $this->get(route('admin.manual-merch.orders', ['stage' => 'ready']))->assertDontSee('Dragon Wing Sneaker');
        $this->postJson($url, ['from' => 'ready'])->assertUnprocessable();
        $this->postJson($url, ['from' => 'shipping', 'amount' => '0'])->assertUnprocessable();
        $this->postJson($url, ['from' => 'shipping', 'amount' => '15.25'])->assertRedirect();
        $this->postJson($url, ['from' => 'verify', 'reference' => 'S-888'])->assertUnprocessable();
        $this->postJson($url, ['from' => 'verify', 'reference' => 'S-888', 'verified' => true])->assertRedirect();
        $this->postJson($url, ['from' => 'ready'])->assertRedirect();
        $this->postJson($url, ['from' => 'ready'])->assertUnprocessable();
        $this->postJson($url, ['from' => 'preparing'])->assertUnprocessable();
        $this->postJson($url, ['from' => 'preparing', 'reference' => 'PA-123'])->assertRedirect();
        $this->postJson($url, ['from' => 'sent'])->assertRedirect();
        $this->get(route('admin.manual-merch.orders'))->assertSee('PA-123')->assertSee('S-888')->assertSee('15.25');
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame(17900, $order->fresh()->amount_cents);
        $this->assertSame(5, $order->dispatchEvents()->count());
        $this->assertSame([$actor->id], $order->dispatchEvents->pluck('operator_id')->unique()->values()->all());
        $this->assertDatabaseCount('yoycol_fulfillments', 0);
        Http::assertSentCount($requests);
    }

    public function test_payment_problems_block_dispatch_even_after_preparation_or_shipping(): void
    {
        config(['manual_merch.shipping_mode' => 'included']);
        $this->fakePaypal();
        $payload = [...$this->customer(), 'manual_merch_quote_id' => $this->quote()->json('quote_id')];
        $this->postJson('/checkout/paypal/orders', $payload)->assertOk();
        $this->postJson('/checkout/paypal', [...$payload, 'paypal_order_id' => 'PAYPAL-MANUAL'])->assertOk();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))->withSession(['admin_authenticated_at' => now()->timestamp]);
        $order = Order::sole();
        $url = route('admin.merch.advance', $order);
        foreach (['pending', 'payment_review', 'refunded'] as $status) {
            $order->update(['status' => $status]);
            $this->postJson($url, ['from' => 'ready'])->assertUnprocessable();
        }
        $order->update(['status' => 'completed']);
        $this->postJson($url, ['from' => 'ready'])->assertRedirect();
        $review = PaypalRefundReview::create([
            'provider_capture_id' => $order->provider_capture_id, 'provider_refund_id' => 'R-1',
            'amount_cents' => 1500, 'currency' => 'USD', 'refunded_at' => now(),
        ]);
        $ship = ['from' => 'preparing', 'reference' => 'PA-123'];
        $this->postJson($url, $ship)->assertUnprocessable();
        $review->update(['assigned_at' => now()]);
        $this->postJson($url, $ship)->assertRedirect();
        $order->update(['refund_amount_cents' => 10]);
        $this->postJson($url, ['from' => 'sent'])->assertUnprocessable();
        $this->get(route('admin.manual-merch.orders', ['stage' => 'blocked']))->assertSee('No despachar')->assertSee('PA-123');
        $this->assertDatabaseCount('merch_dispatch_events', 2);
    }

    public function test_published_prices_are_paid_in_cents_and_removed_size_invalidates_existing_quote(): void
    {
        $actor = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $id = $this->quote()->json('quote_id');
        MerchCatalog::change($actor, MerchCatalog::collection()->head_id, function ($catalog) {
            $catalog['items'][0]['sizes'] = ['S'];

            return $catalog;
        }, publish: true);
        $this->postJson('/checkout/paypal/orders', [...$this->customer(), 'manual_merch_quote_id' => $id])->assertUnprocessable();
        $this->postJson('/checkout/merch/V3-T07/quote', $this->address())->assertUnprocessable();
        Http::assertNothingSent();
        MerchCatalog::change($actor, MerchCatalog::collection()->head_id, function ($catalog) {
            $catalog['items'][0]['price_cents'] = 4015;

            return $catalog;
        }, publish: true);
        $this->fakePaypal('80.30');
        $quote = $this->quote(['variant_id' => 'S', 'quantity' => 2])->assertJsonPath('amount_cents', 8030);
        $this->postJson('/checkout/paypal/orders', [...$this->customer(), 'manual_merch_quote_id' => $quote->json('quote_id')])->assertOk();
        Http::assertSent(fn ($r) => $r->url() === 'https://paypal.test/v2/checkout/orders'
            && $r['purchase_units'][0]['items'][0]['unit_amount']['value'] === '40.15'
            && $r['purchase_units'][0]['amount']['value'] === '80.30');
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

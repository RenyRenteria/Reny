<?php

namespace Tests\Feature;

use App\Models\MediaAsset;
use App\Models\User;
use App\Services\Commerce\MerchCatalog;
use App\Services\Commerce\OfficialMerch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MerchManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['admin.cms_enabled' => true, 'manual_merch.enabled' => true, 'manual_merch.shipping_mode' => 'yoycol_standard',
            'services.paypal.client_id' => 'fake', 'services.paypal.client_secret' => 'fake']);
    }

    private function login(string $role = User::ROLE_ARTIST_ADMIN): void
    {
        $this->actingAs(User::factory()->create(compact('role')))->withSession(['admin_authenticated_at' => now()->timestamp]);
    }

    private function version(): int
    {
        return MerchCatalog::collection()->head_id;
    }

    private function shirt(): array
    {
        return ['code' => 'V3-T07', 'base' => '3MTXZB23', 'version' => $this->version(),
            'price' => '41.10', 'sizes' => ['M', 'L'], 'state' => 'sale',
            'design' => 'Arena', 'alt' => 'Camiseta color arena'];
    }

    private function publish(): void
    {
        $this->postJson(route('admin.merch.publish'), ['version' => $this->version(), 'confirm' => true])->assertOk();
    }

    public function test_all_editor_routes_are_private_including_preview_images_and_dispatch(): void
    {
        $this->get(route('admin.merch.index'))->assertRedirect(route('admin.login'));
        $this->login(User::ROLE_EDITOR);
        foreach (['index', 'preview'] as $route) {
            $this->get(route('admin.merch.'.$route))->assertForbidden();
        }
        $this->get(route('admin.merch.photo', Str::uuid()->toString()))->assertForbidden();
        $this->get(route('admin.manual-merch.orders'))->assertForbidden();
        $this->post(route('admin.merch.advance', 1))->assertForbidden();
        foreach (['product', 'cover', 'reorder', 'restore', 'publish'] as $route) {
            $this->postJson(route('admin.merch.'.$route))->assertForbidden();
        }
        $this->login(User::ROLE_ADMIN);
        foreach (['home', 'store'] as $page) {
            $this->get(route('admin.site-editor.show', $page))->assertOk()->assertSee(route('admin.merch.index'));
        }
        config(['admin.cms_enabled' => false]);
        $this->get(route('admin.merch.index'))->assertDontSee('Gestor de merch');
        $this->post(route('admin.merch.product', 'V3-T07'), $this->shirt());
        $this->assertDatabaseCount('merch_revisions', 1);
    }

    public function test_import_matches_active_catalog_and_private_changes_publish_atomically_and_restore(): void
    {
        $this->login();
        $initial = $this->version();
        $items = app(OfficialMerch::class)->pieces();
        $source = [...config('official_merch.products'), config('official_merch.dragon_wing')];
        $this->assertSame(array_column($source, 'code'), $items->keys()->all());
        foreach ($source as $piece) {
            $this->assertSame($piece['price'] * 100, $items[$piece['code']]['price_cents']);
            $this->assertSame($piece['name'], $items[$piece['code']]['name']);
        }
        $this->get(route('admin.merch.index'))->assertOk()->assertSee('Gestor de merch')->assertDontSee('Ceniza');
        $this->postJson(route('admin.merch.product', 'V3-T07'), $this->shirt())->assertOk();
        MerchCatalog::import();
        $this->assertDatabaseCount('merch_products', 8);
        $this->assertDatabaseCount('merch_revisions', 2);
        $this->postJson(route('admin.merch.product', 'V3-T07'), [...$this->shirt(), 'version' => $initial])->assertConflict();
        $this->postJson(route('admin.merch.publish'), ['version' => $initial, 'confirm' => 1])->assertConflict();
        $this->postJson(route('admin.merch.publish'), ['version' => $this->version()])->assertUnprocessable();
        $this->get(route('admin.merch.preview'))->assertSee('Camiseta Arena')->assertSee('US$41.10')->assertDontSee('/store/checkout/');
        $this->get(route('admin.merch.preview', ['live' => 1]))->assertDontSee('US$41.10');
        $this->get('/store')->assertDontSee('US$41.10');
        $this->get('/store/checkout/merch-V3-T07')->assertSee('data-unit-cents="4000"', false);
        $this->publish();
        foreach (['/', '/newlanding', '/merch', '/store'] as $path) {
            $this->get($path)->assertOk()->assertSee('US$41.10')->assertSee('Camiseta Arena')
                ->assertSee('Sudadera Marfil vivo')->assertSee('Tallas: M · L');
        }
        $this->get('/store/checkout/merch-V3-T07')->assertSee('data-unit-cents="4110"', false)
            ->assertSee('data-size="L"', false)->assertDontSee('data-size="XL"', false);
        $this->postJson(route('admin.merch.restore'), ['version' => $this->version(), 'revision' => $initial])->assertOk();
        $this->get('/store')->assertSee('US$41.10');
        $this->publish();
        $this->assertSame($items->all(), app(OfficialMerch::class)->pieces()->all());
        Http::assertNothingSent();
    }

    public function test_reserved_codes_types_invalid_sizes_prices_and_order_cannot_be_saved(): void
    {
        $this->login();
        $edit = route('admin.merch.product', 'V3-T07');
        foreach ([['price' => '0'], ['price' => '1.001'], ['price' => '1e2'], ['code' => 'H07'],
            ['base' => 'shoe'], ['sizes' => []], ['sizes' => ['M', 'M']], ['sizes' => ['XS']], ['alt' => '']] as $bad) {
            $this->postJson($edit, [...$this->shirt(), ...$bad])->assertUnprocessable();
        }
        $this->postJson(route('admin.merch.product'), [...$this->shirt(), 'code' => 'NEW'])->assertJsonValidationErrors('photo');
        $image = UploadedFile::fake()->createWithContent('catalog.webp', file_get_contents(public_path('newlanding-assets/merch/official/camiseta-marfil-vivo-768.webp')));
        foreach ([['code' => 'V3-J09'], ['code' => 'NEW', 'base' => 'shoe', 'sizes' => ['US4']], ['code' => 'H07']] as $bad) {
            $this->postJson(route('admin.merch.product'), [...$this->shirt(), ...$bad, 'photo' => $image])->assertJsonValidationErrors('code');
        }
        $this->postJson($edit, [...$this->shirt(), 'photo' => UploadedFile::fake()->createWithContent('x.png', 'not a png')])->assertUnprocessable();
        $this->postJson(route('admin.merch.reorder'), ['version' => $this->version(), 'codes' => ['T02', 'T02']])->assertUnprocessable();
        $this->assertDatabaseCount('merch_revisions', 1);
    }

    public function test_upload_is_private_immutable_and_must_exist_at_publication(): void
    {
        Storage::fake('local');
        $this->login();
        $image = UploadedFile::fake()->createWithContent('catalog.webp', file_get_contents(public_path('newlanding-assets/merch/official/camiseta-marfil-vivo-768.webp')));
        $this->postJson(route('admin.merch.product'), [...$this->shirt(), 'code' => 'NEW', 'photo' => $image])->assertOk();
        $asset = MerchCatalog::assets()->sole();
        $this->assertFalse($asset->is_public);
        $this->assertNull(MediaAsset::find($asset->id));
        $this->get(route('admin.merch.photo', $asset->uuid))->assertOk();
        $this->get(route('merch.photo', $asset->uuid))->assertNotFound();
        $this->get('/store/checkout/merch-NEW')->assertNotFound();
        $content = Storage::disk('local')->get($asset->path);
        Storage::disk('local')->delete($asset->path);
        $this->postJson(route('admin.merch.publish'), ['version' => $this->version(), 'confirm' => true])->assertUnprocessable();
        $this->get('/store')->assertDontSee('Camiseta Arena');
        Storage::disk('local')->put($asset->path, $content);
        $this->publish();
        $this->get(route('merch.photo', $asset->uuid))->assertOk();
        $this->get('/store/checkout/merch-NEW')->assertOk()->assertSee(route('merch.photo', $asset->uuid));
    }

    public function test_shoe_accepts_a_new_primary_photo_and_subset_of_us_sizes_without_losing_its_gallery(): void
    {
        Storage::fake('local');
        $this->login();
        $photo = UploadedFile::fake()->createWithContent('shoe.webp', file_get_contents(public_path('newlanding-assets/merch/dragon-wing/pair-front-600.webp')));
        $this->postJson(route('admin.merch.product', 'DRAGON-WING'), [
            ...$this->shirt(), 'code' => 'DRAGON-WING', 'base' => 'shoe', 'design' => 'Ala',
            'photo' => $photo, 'alt' => 'Foto del par', 'sizes' => ['US8'], 'price' => '179.00',
        ])->assertOk();
        $this->publish();
        $url = route('merch.photo', MerchCatalog::assets()->sole()->uuid, false);
        foreach (['/', '/merch/dragon-wing', '/store/checkout/merch-DRAGON-WING'] as $path) {
            $this->get($path)->assertOk()->assertSee('Foto del par')->assertSee($url)->assertSee('US8')
                ->assertDontSee('US13')->assertSee('pair-alternate-160.webp')->assertSee('Ala');
        }
    }

    public function test_cover_visibility_empty_collection_and_direct_urls(): void
    {
        $this->login();
        $cover = ['version' => $this->version(), 'left' => 'DRAGON-WING', 'right' => 'V3-T07',
            'title' => 'Fuego', 'line' => 'Nueva colección', 'alt' => 'En la playa'];
        $this->postJson(route('admin.merch.cover'), [...$cover, 'right' => $cover['left']])->assertUnprocessable();
        $this->postJson(route('admin.merch.cover'), $cover)->assertOk();
        $codes = app(OfficialMerch::class)->pieces()->keys()->reverse()->values()->all();
        $this->postJson(route('admin.merch.reorder'), ['version' => $this->version(), 'codes' => $codes])->assertOk();
        $this->postJson(route('admin.merch.product', 'V3-T07'), [...$this->shirt(), 'state' => 'paused'])->assertOk();
        $this->publish();
        $this->get('/')->assertSee('Fuego')->assertSee('details-DRAGON-WING')->assertSee('Consultar Camiseta Arena')
            ->assertDontSee('checkout/merch-V3-T07')->assertSeeInOrder(['data-official-product="DRAGON-WING"', 'data-official-product="H07"'], false);
        $this->get('/store/checkout/merch-V3-T07')->assertNotFound();
        foreach (app(OfficialMerch::class)->pieces() as $piece) {
            $this->postJson(route('admin.merch.product', $piece['code']), [
                ...$this->shirt(), 'code' => $piece['code'], 'base' => $piece['base'], 'sizes' => $piece['sizes'], 'state' => 'hidden',
            ])->assertOk();
        }
        $this->publish();
        $this->get('/')->assertOk()->assertDontSee('data-piece-dialog')->assertDontSee('dragon-dialog')->assertDontSee('data-product-code');
        $this->get('/merch')->assertSee('no hay piezas');
        $this->get('/merch/dragon-wing')->assertNotFound();
        $this->get('/store/checkout/merch-DRAGON-WING')->assertNotFound();
        $this->postJson('/checkout/merch/DRAGON-WING/quote')->assertNotFound();
        $this->assertNull(MerchCatalog::published()['cover']['left']);
    }
}

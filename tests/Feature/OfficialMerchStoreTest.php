<?php

namespace Tests\Feature;

use App\Enums\ContentType;
use App\Enums\VisibilityAudience;
use App\Models\EditorialContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialMerchStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_and_merch_show_approved_collection_instead_of_generic_merch(): void
    {
        foreach (['/store', '/merch'] as $path) {
            $response = $this->get($path)->assertOk()
                ->assertDontSee('data-buy="merch"', false)
                ->assertDontSee('Signature Merch')
                ->assertDontSee('Nuevas colecciones en camino')
                ->assertSee('Envío según tarifa de Yoycol para tu destino, calculado antes de pagar.');

            $html = $response->getContent();
            $this->assertSame(9, substr_count($html, 'data-official-product='));
            foreach ([
                ['V3-T07', 'Camiseta Marfil vivo', 40],
                ['V3-T02', 'Camiseta Dragón sombra', 40],
                ['T02', 'Camiseta Luna roja', 40],
                ['V3-H07', 'Sudadera Marfil vivo', 70],
                ['HOODIE-DRAGON-SOMBRA', 'Sudadera Dragón sombra', 70],
                ['H07', 'Sudadera Reliquia', 70],
                ['V3-J09', 'Chaqueta Ceniza', 70],
                ['GORRA-DRAGON-GRIS', 'Gorra Dragón gris', 20],
                ['DRAGON-WING', 'Dragon Wing Sneaker', 179],
            ] as [$code, $name, $price]) {
                preg_match('/<article data-official-product="'.preg_quote($code, '/').'">(.*?)<\/article>/s', $html, $matches);
                $this->assertNotEmpty($matches);
                $this->assertStringContainsString($name, $matches[1]);
                $this->assertStringContainsString('<strong id="price-'.$code.'">US$'.$price.'</strong>', $matches[1]);
                $this->assertStringNotContainsString('data-buy=', $matches[1]);
                preg_match('/src="([^"]+-768.webp)"/', $matches[1], $image);
                $this->assertFileExists(public_path($image[1]));
            }
        }
    }

    public function test_shows_does_not_include_the_merch_collection(): void
    {
        $this->get('/shows')->assertOk()->assertDontSee('data-official-product=', false);
    }

    public function test_legacy_cms_merch_does_not_restore_the_generic_buy_button(): void
    {
        EditorialContent::factory()->published()->create([
            'type' => ContentType::Product,
            'visibility' => VisibilityAudience::Open,
            'title' => 'Legacy Signature Merch',
            'purchase_key' => 'merch',
            'metadata' => ['product_kind' => 'physical', 'price_cents' => 4800],
        ]);

        foreach (['/store', '/merch'] as $path) {
            $this->get($path)->assertOk()
                ->assertDontSee('Legacy Signature Merch')
                ->assertDontSee('data-buy="merch"', false)
                ->assertSee('data-official-product="DRAGON-WING"', false);
        }
    }

    public function test_displayed_design_codes_do_not_open_an_unconfigured_checkout(): void
    {
        foreach (['V3-T07', 'V3-T02', 'T02', 'V3-H07', 'HOODIE-DRAGON-SOMBRA', 'H07', 'V3-J09', 'GORRA-DRAGON-GRIS', 'DRAGON-WING'] as $code) {
            $this->get('/store/checkout/'.$code)->assertNotFound();
        }
    }
}

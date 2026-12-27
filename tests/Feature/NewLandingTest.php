<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NewLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_collection_shows_all_selected_designs_at_approved_prices(): void
    {
        Http::preventStrayRequests();
        $response = $this->get('/newlanding')->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent());
        $xpath = new \DOMXPath($document);
        $pieces = $xpath->query('//article[@data-product-code and @data-product-code!="DRAGON-WING"]');
        $this->assertSame(7, $pieces->length);
        $expected = [
            'V3-T07' => ['Camiseta Marfil vivo', 'US$40'],
            'V3-T02' => ['Camiseta Dragón sombra', 'US$40'],
            'T02' => ['Camiseta Luna roja', 'US$40'],
            'V3-H07' => ['Sudadera Marfil vivo', 'US$70'],
            'HOODIE-DRAGON-SOMBRA' => ['Sudadera Dragón sombra', 'US$70'],
            'H07' => ['Sudadera Reliquia', 'US$70'],
            'GORRA-DRAGON-GRIS' => ['Gorra Dragón gris', 'US$20'],
        ];
        foreach ($pieces as $piece) {
            $code = $piece->getAttribute('data-product-code');
            $this->assertArrayHasKey($code, $expected);
            [$name, $price] = $expected[$code];
            $this->assertSame($name, $piece->getAttribute('aria-label'));
            $this->assertSame($price, $xpath->query('.//strong', $piece)->item(0)->textContent);
            unset($expected[$code]);
            $this->assertStringNotContainsString('Próximamente', $piece->textContent);
            $this->assertSame(route('contacto'), $xpath->query('.//a[contains(., "Consultar")]', $piece)->item(0)->getAttribute('href'));
            $links = $xpath->query('.//a[@data-merch-enlarge]', $piece);
            $this->assertSame(1, $links->length);
            $link = $links->item(0);
            $this->assertTrue($link->hasAttribute('data-merch-enlarge'));
            $this->assertStringEndsWith('-1536.webp', $link->getAttribute('href'));
            $this->assertSame([1536, 1024], array_slice(getimagesize(public_path($link->getAttribute('href'))), 0, 2));
            $image = $xpath->query('.//img', $piece)->item(0);
            $this->assertSame([768, 512], array_slice(getimagesize(public_path($image->getAttribute('src'))), 0, 2));
            $this->assertNotEmpty($image->getAttribute('alt'));
        }
        $this->assertSame([], $expected);
        $this->assertSame(8, $xpath->query('//a[@data-merch-enlarge]')->length);
        Http::assertNothingSent();
    }

    public function test_dragon_wing_presentation_is_public_and_does_not_open_checkout(): void
    {
        Http::preventStrayRequests();

        $response = $this->get('/newlanding')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Dragon Wing Sneaker')
            ->assertSee('US$179')
            ->assertSee('US3–US13')
            ->assertSee('Envío según tarifa de Yoycol para tu destino, calculado antes de pagar.')
            ->assertSee('La compra no está disponible en este momento.')
            ->assertDontSee('todavía no se pueden comprar')
            ->assertDontSee('Nueve piezas')
            ->assertDontSee('nueve piezas')
            ->assertDontSee('Fotografía, piezas y nombres provisionales')
            ->assertDontSee('data-buy=', false)
            ->assertDontSee('/store/checkout/merch', false)
            ->assertSee(route('shows'), false)
            ->assertSee(route('royals'), false);

        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent());
        $xpath = new \DOMXPath($document);
        foreach (['V3-H07' => 'US$70', 'V3-T02' => 'US$40'] as $code => $price) {
            $dialog = $xpath->query('//dialog[@id="details-'.$code.'" and not(@open)]')->item(0);
            $this->assertNotNull($dialog);
            $this->assertSame($price, $xpath->evaluate('string(.//strong)', $dialog));
            $this->assertSame(route('contacto'), $xpath->evaluate('string(.//a[normalize-space(.)="Consultar"]/@href)', $dialog));
            $this->assertSame('#piece-'.$code, $xpath->evaluate('string(//a[@data-piece-dialog="details-'.$code.'"]/@href)'));
        }
        $this->assertSame(8, $xpath->query('//section[@id="coleccion"]//ol/li/article[@data-product-code]')->length);
        $this->assertSame(0, $xpath->query('//section[@id="coleccion"]//input[@name="dragon-size"]')->length);
        $this->assertSame(1, $xpath->query('//dialog[@id="dragon-dialog" and not(@open)]')->length);
        $this->assertSame(1, $xpath->query('//section[@id="coleccion"]//a[@data-dragon-details]')->length);
        $sizes = $xpath->query('//input[@name="dragon-size"]');
        $this->assertSame(array_map(fn ($size) => 'US'.$size, range(3, 13)), array_map(
            fn ($input) => $input->getAttribute('value'), iterator_to_array($sizes)
        ));
        $this->assertSame(route('contacto'), $xpath->query('//a[contains(@class, "dragon-buy")]')->item(0)->getAttribute('href'));
        $photos = $xpath->query('//a[@data-dragon-photo]');
        $this->assertSame(5, $photos->length);
        foreach ($photos as $photo) {
            $this->assertFileExists(public_path($photo->getAttribute('href')));
            $this->assertFileExists(public_path($photo->getAttribute('data-src')));
        }
        Http::assertNothingSent();
    }
}

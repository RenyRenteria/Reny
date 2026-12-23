<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OfficialMerchSizesTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_design_shows_its_approved_base_sizes_on_all_catalog_pages(): void
    {
        Http::preventStrayRequests();
        $shirts = 'Tallas: S · M · L · XL · 2XL · 3XL · 4XL · 5XL';
        $hoodies = 'Tallas: XS · S · M · L · XL · 2XL · 3XL · 4XL · 5XL · 6XL';
        $jacket = 'Tallas: XS · S · M · L · XL · 2XL · 3XL · 4XL · 5XL';
        $expected = [
            'V3-T07' => ['3MTXZB23', $shirts],
            'V3-T02' => ['3MTXZB23', $shirts],
            'T02' => ['3MTXZB23', $shirts],
            'V3-H07' => ['3MHZDM16', $hoodies],
            'HOODIE-DRAGON-SOMBRA' => ['3MHZDM16', $hoodies],
            'H07' => ['3MHZDM16', $hoodies],
            'V3-J09' => ['3MJKJM03', $jacket],
            'GORRA-DRAGON-GRIS' => ['3AMSYS15', 'Talla: M'],
        ];
        $products = collect(config('official_merch.products'))->keyBy('code');

        foreach (['/store', '/merch', '/newlanding'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $document = new \DOMDocument;
            @$document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
            $xpath = new \DOMXPath($document);
            $this->assertSame(count($expected), $xpath->query('//article[@data-official-product]//*[@data-merch-sizes]')->length);
            $this->assertSame(1, $xpath->query('//*[@data-merch-product-note]')->length);

            foreach ($expected as $code => [$base, $sizes]) {
                $this->assertSame($base, $products[$code]['yoycol_base_code']);
                $card = $xpath->query('//article[@data-official-product="'.$code.'" or @data-product-code="'.$code.'"]')->item(0);
                $this->assertNotNull($card);
                $sizeText = $xpath->query('.//*[@data-merch-sizes]', $card)->item(0);
                $this->assertSame($sizes, trim($sizeText->textContent));
                $this->assertStringNotContainsString('Próximamente', $card->textContent);
                $this->assertStringContainsString('Consultar', $card->textContent);
                $this->assertSame(0, $xpath->query('.//*[@data-buy or @data-buy-url]', $card)->length);
                if ($code === 'V3-J09') {
                    $this->assertStringContainsString('Forro interior naranja', $card->textContent);
                }
            }
        }
        Http::assertNothingSent();
    }
}

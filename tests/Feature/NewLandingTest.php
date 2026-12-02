<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NewLandingTest extends TestCase
{
    public function test_dragon_wing_presentation_is_public_and_does_not_open_checkout(): void
    {
        Http::preventStrayRequests();

        $response = $this->get('/newlanding')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Dragon Wing Sneaker')
            ->assertSee('US$179')
            ->assertSee('US3–US13')
            ->assertSee('Envío e impuestos por confirmar.')
            ->assertSee('Compra aún no disponible.')
            ->assertDontSee('Nueve piezas')
            ->assertDontSee('nueve piezas')
            ->assertDontSee('Fotografía, piezas y nombres provisionales')
            ->assertDontSee('data-buy=', false)
            ->assertDontSee('/store/checkout/merch', false)
            ->assertSee(route('store.checkout', ['product' => 'reny-renteria-takeover-2027']), false)
            ->assertSee(route('store.checkout', ['product' => 'royal']), false);

        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent());
        $xpath = new \DOMXPath($document);
        $sizes = $xpath->query('//input[@name="dragon-size"]');
        $this->assertSame(array_map(fn ($size) => 'US'.$size, range(3, 13)), array_map(
            fn ($input) => $input->getAttribute('value'), iterator_to_array($sizes)
        ));
        $this->assertSame(1, $xpath->query('//button[@disabled and contains(@class, "dragon-buy")]')->length);
        $photos = $xpath->query('//a[@data-dragon-photo]');
        $this->assertSame(5, $photos->length);
        foreach ($photos as $photo) {
            $this->assertFileExists(public_path($photo->getAttribute('href')));
            $this->assertFileExists(public_path($photo->getAttribute('data-src')));
        }
        Http::assertNothingSent();
    }
}

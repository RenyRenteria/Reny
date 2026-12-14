<?php

namespace App\Services\Commerce;

use App\Models\YoycolProduct;
use Illuminate\Support\Collection;

class OfficialMerch
{
    public function pieces(): Collection
    {
        return collect(config('official_merch.products'))
            ->push(config('official_merch.dragon_wing'))->keyBy('code');
    }

    public function checkoutLinks(): Collection
    {
        if (config('manual_merch.enabled')) {
            $checkout = app(ManualMerchCheckout::class);

            return $this->pieces()->filter(fn (array $piece): bool => $checkout->available($piece))
                ->mapWithKeys(fn (array $piece): array => [
                    $piece['code'] => route('store.checkout', 'merch-'.$piece['code']),
                ]);
        }

        if (! config('yoycol.enabled')) {
            return collect();
        }

        return YoycolProduct::whereNotNull('official_code')->get()
            ->filter(fn (YoycolProduct $product): bool => $product->purchasable())
            ->mapWithKeys(fn (YoycolProduct $product): array => [
                $product->official_code => route('store.checkout', $product->productKey()),
            ]);
    }

    public function manualProduct(string $code): ?array
    {
        $piece = $this->pieces()->get($code);
        if (! $piece || ! app(ManualMerchCheckout::class)->available($piece)) {
            return null;
        }

        return [
            'key' => 'merch-'.$code,
            'title' => $piece['name'],
            'amount_cents' => $piece['price'] * 100,
            'currency' => 'USD',
            'kind' => 'physical',
            'unlock_type' => null,
            'source_type' => 'manual_merch',
            'source_id' => $code,
            'yoycol_base_code' => $piece['yoycol_base_code'] ?? null,
            'image_url' => asset('newlanding-assets/merch/'.($code === 'DRAGON-WING' ? '' : 'official/').$piece['image'].'-768.webp'),
            'sizes' => $code === 'DRAGON-WING'
                ? array_map(fn (int $size): string => 'US'.$size, range(3, 13))
                : config('official_merch.yoycol_bases.'.$piece['yoycol_base_code'].'.sizes'),
        ];
    }

    public function shippingNote(?array $piece = null): string
    {
        $checkout = app(ManualMerchCheckout::class);
        if (! $checkout->available()) {
            return 'Envío según tarifa de Yoycol para tu destino, calculado antes de pagar.';
        }

        return match ($checkout->shipping($piece)['code']) {
            'yoycol_standard' => $piece === null
                ? 'El envío estándar de Yoycol se suma antes de pagar, excepto en Dragon Wing. El envío de las zapatillas se cotiza y cobra aparte antes del despacho.'
                : 'El envío estándar de Yoycol se suma antes de pagar según la pieza, el destino y la cantidad.',
            'separate' => 'Pagas el producto ahora. El envío se cotiza y cobra por separado antes del despacho; no está incluido.',
            'included' => 'Envío incluido en el precio del producto.',
            default => 'Envío de US$'.number_format(config('manual_merch.shipping_cents') / 100, 2).' por pedido, sumado antes de pagar.',
        };
    }
}

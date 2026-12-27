<?php

namespace App\Services\Commerce;

use App\Models\YoycolProduct;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class OfficialMerch
{
    public function __construct(private ?array $snapshot = null, private bool $preview = false) {}

    private function snapshot(): array
    {
        return $this->snapshot ??= MerchCatalog::published();
    }

    private function photos(array $entry): array
    {
        if (isset($entry['asset'])) {
            $url = route($this->preview ? 'admin.merch.photo' : 'merch.photo', $entry['asset'], false);

            return ['photo' => $url, 'large' => $url];
        }

        $path = '/newlanding-assets/merch/'.$entry['image'];

        return ['photo' => $path.'-768.webp', 'large' => $path.(isset($entry['code']) ? '-1536.webp' : '.webp')];
    }

    public function cover(): array
    {
        $cover = $this->snapshot()['cover'];

        return [...$cover, ...$this->photos($cover)];
    }

    public function pieces(bool $includeHidden = false): Collection
    {
        return collect($this->snapshot()['items'])->keyBy('code')
            ->filter(fn ($piece) => $includeHidden || $piece['state'] !== 'hidden')
            ->map(function ($piece) {
                $type = MerchCatalog::TYPES[$piece['base']];
                $name = Str::replaceStart('Hoodie ', 'Sudadera ', $piece['name']);
                $design = Str::replaceStart($type.' ', '', $name);
                if ($piece['base'] === 'shoe' && $design === 'Dragon Wing Sneaker') {
                    $design = 'Dragon Wing';
                }

                return [
                    ...$piece, ...$this->photos($piece), 'display_name' => $name, 'design' => $design, 'type' => $type,
                    'price' => number_format($piece['price_cents'] / 100, $piece['price_cents'] % 100 ? 2 : 0, '.', ''),
                    'yoycol_base_code' => $piece['base'] === 'shoe' ? null : $piece['base'],
                ];
            });
    }

    public function checkoutLinks(): Collection
    {
        if ($this->preview) {
            return collect();
        }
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
            ->filter(fn (YoycolProduct $product): bool => $product->purchasable($this))
            ->mapWithKeys(fn (YoycolProduct $product): array => [
                $product->official_code => route('store.checkout', $product->productKey()),
            ]);
    }

    public function manualProduct(string $code): ?array
    {
        $piece = $this->pieces()->get($code);
        if ($this->preview || ! $piece || ! app(ManualMerchCheckout::class)->available($piece)) {
            return null;
        }

        return [
            'key' => 'merch-'.$code,
            'title' => $piece['name'],
            'amount_cents' => $piece['price_cents'],
            'currency' => 'USD',
            'kind' => 'physical',
            'unlock_type' => null,
            'source_type' => 'manual_merch',
            'source_id' => $code,
            'yoycol_base_code' => $piece['yoycol_base_code'] ?? null,
            'image_url' => url($piece['photo']), 'large_url' => url($piece['large']), 'image_alt' => $piece['alt'],
            'display_price' => $piece['price'], 'sizes' => $piece['sizes'],
        ];
    }

    public function shippingNote(?array $piece = null): string
    {
        $checkout = app(ManualMerchCheckout::class);
        if (! $checkout->available()) {
            return 'Envío según tarifa de Yoycol para tu destino, calculado antes de pagar.';
        }

        $shoe = $piece === null ? $this->pieces()->get('DRAGON-WING') : null;

        return match ($checkout->shipping($piece)['code']) {
            'yoycol_standard' => $shoe
                ? 'El envío estándar de Yoycol se suma antes de pagar, excepto en '.$shoe['design'].'. El envío de las zapatillas se cotiza y cobra aparte antes del despacho.'
                : 'El envío estándar de Yoycol se suma antes de pagar según la pieza, el destino y la cantidad.',
            'separate' => 'Pagas el producto ahora. El envío se cotiza y cobra por separado antes del despacho; no está incluido.',
            'included' => 'Envío incluido en el precio del producto.',
            default => 'Envío de US$'.number_format(config('manual_merch.shipping_cents') / 100, 2).' por pedido, sumado antes de pagar.',
        };
    }
}

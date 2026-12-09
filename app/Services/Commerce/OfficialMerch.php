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
        if (! config('yoycol.enabled')) {
            return collect();
        }

        return YoycolProduct::whereNotNull('official_code')->get()
            ->filter(fn (YoycolProduct $product): bool => $product->purchasable())
            ->mapWithKeys(fn (YoycolProduct $product): array => [
                $product->official_code => route('store.checkout', $product->productKey()),
            ]);
    }
}

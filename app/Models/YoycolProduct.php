<?php

namespace App\Models;

use App\Services\Commerce\MerchCatalog;
use App\Services\Commerce\OfficialMerch;
use Illuminate\Database\Eloquent\Model;

class YoycolProduct extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['variants' => 'array', 'published' => 'boolean', 'price_cents' => 'integer', 'synced_at' => 'datetime'];
    }

    public function productKey(): string
    {
        return 'yoycol-'.$this->id;
    }

    public function purchasable(?OfficialMerch $catalog = null): bool
    {
        if (config('manual_merch.enabled')) {
            return false;
        }

        if (filled($this->official_code)) {
            $catalog ??= app(OfficialMerch::class);
            $piece = $catalog->pieces()->get($this->official_code);
            if (! $piece || $piece['state'] !== 'sale' || $this->price_cents !== $piece['price_cents'] || ! $this->availableVariants($catalog)) {
                return false;
            }
        }

        return config('yoycol.enabled') && $this->published && $this->price_cents > 0
            && filled($this->design_code) && count($this->variants ?? []) > 0
            && $this->synced_at?->gt(now()->subDay());
    }

    public function availableVariants(?OfficialMerch $catalog = null): array
    {
        if (blank($this->official_code)) {
            return $this->variants ?? [];
        }
        $piece = ($catalog ?? app(OfficialMerch::class))->pieces()->get($this->official_code);
        if (! $piece) {
            return [];
        }
        // A restricted size selection also applies to supplier labels such as White / US7(EUR40).
        if ($piece['sizes'] === MerchCatalog::sizes($piece['base'])) {
            return $this->variants ?? [];
        }

        return array_filter($this->variants ?? [], function ($variant) use ($piece) {
            $values = array_map(fn ($value) => trim(explode('(', $value)[0]), explode('/', $variant['label']));

            return (bool) array_intersect($piece['sizes'], $values);
        });
    }

    public function catalogProduct(?OfficialMerch $catalog = null): array
    {
        $piece = filled($this->official_code) ? ($catalog ?? app(OfficialMerch::class))->pieces()->get($this->official_code) : null;

        return [
            'key' => $this->productKey(), 'title' => $piece['name'] ?? $this->title, 'summary' => $this->description,
            'amount_cents' => $this->price_cents, 'currency' => 'USD', 'kind' => 'physical',
            'source_type' => 'yoycol_product', 'source_id' => (string) $this->id,
            'image_url' => $piece ? url($piece['photo']) : $this->image_url, 'image_alt' => $piece['alt'] ?? $this->title,
            'unlock_type' => null, 'event' => null, 'inventory_tracked' => false,
        ];
    }
}

<?php

namespace App\Services\Commerce;

use App\Models\MediaAsset;
use App\Models\User;
use App\Services\PublicCmsContentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MerchCatalog
{
    public const TYPES = ['3MTXZB23' => 'Camiseta', '3MHZDM16' => 'Sudadera', '3AMSYS15' => 'Gorra', 'shoe' => 'Zapatillas'];

    public const STATES = ['sale' => 'En venta', 'paused' => 'En pausa', 'hidden' => 'Oculto'];

    private const SLUG = 'official';

    public static function sizes(string $base): array
    {
        return $base === 'shoe' ? array_map(fn ($size) => 'US'.$size, range(3, 13))
            : config("official_merch.yoycol_bases.$base.sizes", []);
    }

    public static function import(): void
    {
        DB::transaction(function () {
            if (DB::table('merch_collections')->where('slug', self::SLUG)->exists()) {
                return;
            }

            $items = [];
            foreach ([...config('official_merch.products'), config('official_merch.dragon_wing')] as $piece) {
                // A deploy may still have a cached configuration from before the jacket was retired.
                if ($piece['code'] === 'V3-J09') {
                    continue;
                }
                $base = $piece['yoycol_base_code'] ?? 'shoe';
                $code = $piece['code'];
                DB::table('merch_products')->insert(compact('base', 'code'));
                $items[] = [
                    'code' => $code, 'base' => $base, 'name' => $piece['name'],
                    'alt' => Str::replaceStart('Hoodie ', 'Sudadera ', $piece['name']),
                    'image' => ($base === 'shoe' ? '' : 'official/').$piece['image'],
                    'price_cents' => $piece['price'] * 100, 'sizes' => self::sizes($base), 'state' => 'sale',
                ];
            }
            $cover = [
                'title' => 'Son of the Dragon', 'line' => 'Un poco de Reny. Mucho de ti.',
                'image' => 'son-of-the-dragon',
                'alt' => 'Reny Rentería con la camiseta negra Dragón sombra junto a una modelo que muestra el dragón en la espalda de la sudadera beige Marfil vivo',
                'left' => 'V3-H07', 'right' => 'V3-T02',
            ];
            $id = DB::table('merch_revisions')->insertGetId([
                'published' => true, 'created_at' => now(),
                'payload' => json_encode(compact('items', 'cover'), JSON_THROW_ON_ERROR),
            ]);
            DB::table('merch_collections')->insert(['slug' => self::SLUG, 'head_id' => $id, 'published_id' => $id]);
        });
    }

    public static function published(bool $lock = false): array
    {
        // A locking read during order creation serializes the purchase with publication.
        $row = DB::table('merch_collections as c')->join('merch_revisions as r', 'r.id', 'c.published_id')
            ->where('c.slug', self::SLUG)->when($lock, fn ($query) => $query->sharedLock())->firstOrFail(['r.payload']);

        return json_decode($row->payload, true, flags: JSON_THROW_ON_ERROR);
    }

    public static function revision(int $id, bool $publishedOnly = false): array
    {
        $row = DB::table('merch_revisions')->where('id', $id)
            ->when($publishedOnly, fn ($query) => $query->where('published', true))->firstOrFail();

        return json_decode($row->payload, true, flags: JSON_THROW_ON_ERROR);
    }

    public static function collection(bool $lock = false): object
    {
        return DB::table('merch_collections')->where('slug', self::SLUG)
            ->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
    }

    public static function change(User $author, int $version, callable $edit, bool $publish = false, ?int $restore = null): void
    {
        DB::transaction(function () use ($author, $version, $edit, $publish, $restore) {
            $collection = self::collection(true);
            abort_if($version !== (int) $collection->head_id, 409, 'Ya hay otra versión. Recarga la página antes de continuar.');
            $payload = $edit(self::revision($version));
            if ($publish) {
                self::validatePublication($payload);
            }
            $id = DB::table('merch_revisions')->insertGetId([
                'previous_id' => $version, 'restored_from' => $restore, 'author_id' => $author->id,
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
                'published' => $publish, 'created_at' => now(),
            ]);
            DB::table('merch_collections')->where('slug', self::SLUG)
                ->update($publish ? ['head_id' => $id, 'published_id' => $id] : ['head_id' => $id]);
            if ($publish) {
                DB::afterCommit(fn () => PublicCmsContentService::bumpCacheVersion());
            }
        });
    }

    public static function assets(): Builder
    {
        return MediaAsset::withoutGlobalScope('merch')->where('metadata->merch', true)->ready();
    }

    private static function validatePublication(array $payload): void
    {
        $bases = DB::table('merch_products')->pluck('base', 'code');
        $visible = [];
        foreach ($payload['items'] as $piece) {
            if ($bases->get($piece['code']) !== $piece['base'] || $piece['price_cents'] < 1 ||
                ! $piece['sizes'] || array_diff($piece['sizes'], self::sizes($piece['base'])) ||
                ! isset(self::STATES[$piece['state']])) {
                throw ValidationException::withMessages(['items' => 'Revisa la base, el precio y las tallas de '.$piece['code'].'.']);
            }
            if ($piece['state'] !== 'hidden') {
                $visible[] = $piece['code'];
            }
        }
        $cover = $payload['cover'];
        $pins = array_filter([$cover['left'], $cover['right']], fn ($pin) => $pin !== null);
        if (array_diff($pins, $visible) || count($pins) !== count(array_unique($pins))) {
            throw ValidationException::withMessages(['cover' => 'Revisa los marcadores de la portada.']);
        }
        $photos = [...$payload['items'], $cover];
        $assets = self::assets()->whereIn('uuid', array_column($photos, 'asset'))->get()->keyBy('uuid');
        foreach ($photos as $photo) {
            if (isset($photo['asset'])) {
                $asset = $assets->get($photo['asset']);
                $exists = $asset && Storage::disk($asset->disk)->exists($asset->path);
            } else {
                $path = public_path('newlanding-assets/merch/'.$photo['image']);
                $exists = is_file($path.'-768.webp') && is_file($path.(isset($photo['code']) ? '-1536.webp' : '.webp'));
            }
            if (! $exists || blank($photo['alt'])) {
                throw ValidationException::withMessages(['photo' => 'Revisa la foto de '.($photo['name'] ?? 'portada').'.']);
            }
        }
    }
}

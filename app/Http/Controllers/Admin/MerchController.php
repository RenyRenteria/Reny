<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Commerce\ManualMerchCheckout;
use App\Services\Commerce\MerchCatalog;
use App\Services\Commerce\MerchDispatch;
use App\Services\Commerce\OfficialMerch;
use App\Services\Commerce\PaypalRefundService;
use App\Services\Media\MediaLibraryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MerchController extends Controller
{
    private const PHOTO = ['image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120',
        'dimensions:min_width=320,min_height=240,max_width=6000,max_height=6000'];

    public function index(ManualMerchCheckout $checkout): Response
    {
        $collection = MerchCatalog::collection();
        $draft = new OfficialMerch(MerchCatalog::revision($collection->head_id), true);
        $live = new OfficialMerch(MerchCatalog::revision($collection->published_id), true);
        $pieces = $draft->pieces(true);
        $history = DB::table('merch_revisions as r')->leftJoin('users', 'users.id', 'r.author_id')
            ->where('published', true)->orderByDesc('r.id')->get(['r.id', 'users.name', 'r.created_at']);
        $pending = MerchDispatch::orders()->whereIn('stage', ['shipping', 'verify', 'ready', 'preparing']);

        return response()->view('admin.merch.index', [
            'version' => $collection->head_id, 'pieces' => $pieces, 'cover' => $draft->cover(),
            'published' => $live->pieces(true), 'liveCover' => $live->cover(), 'history' => $history,
            'types' => MerchCatalog::TYPES, 'states' => MerchCatalog::STATES,
            'sizes' => collect(MerchCatalog::TYPES)->map(fn ($type, $base) => MerchCatalog::sizes($base)),
            'pendingCount' => $pending->count(), 'pending' => $pending->latest()->limit(3)->get(),
            'checkout' => $checkout,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request): Response
    {
        $collection = MerchCatalog::collection();
        $live = $request->boolean('live');
        $snapshot = MerchCatalog::revision($live ? $collection->published_id : $collection->head_id);

        return response()->view('newlanding', [
            'merch' => new OfficialMerch($snapshot, true),
            'previewAudience' => $live ? 'Publicada' : 'Borrador',
        ])->header('Cache-Control', 'private, no-store');
    }

    public function photo(Request $request, string $uuid, OfficialMerch $merch): StreamedResponse
    {
        if (! $request->routeIs('admin.merch.photo')) {
            abort_unless(($merch->cover()['asset'] ?? null) === $uuid || $merch->pieces()->containsStrict('asset', $uuid), 404);
        }
        $asset = MerchCatalog::assets()->where('uuid', $uuid)->firstOrFail();

        return Storage::disk($asset->disk)->response($asset->path, $uuid.'.'.$asset->extension, [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function product(Request $request, ?string $original = null): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^(?=.*[A-Z])[A-Z0-9][A-Z0-9_-]{0,39}$/D', 'not_in:V3-J09'],
            'base' => ['required', 'string', Rule::in(array_keys(MerchCatalog::TYPES))],
            'design' => ['required', 'string', 'max:48'],
            'alt' => ['required', 'string', 'max:220'],
            'price' => ['required', 'regex:/^\d{1,5}(\.\d{1,2})?$/D', 'numeric', 'min:0.01', 'max:10000'],
            'sizes' => ['required', 'array', 'list', 'min:1'],
            'sizes.*' => ['required', 'string', 'distinct'],
            'state' => ['required', 'string', Rule::in(array_keys(MerchCatalog::STATES))],
            'photo' => [$original === null ? 'required' : 'nullable', ...self::PHOTO],
        ], [
            'code.*' => 'Usa un código disponible con al menos una letra mayúscula, sin espacios.',
            'price.*' => 'El precio debe estar entre US$0.01 y US$10,000 con hasta dos decimales.',
            'sizes.*' => 'Selecciona al menos una talla válida.',
            'photo.*' => 'Sube una foto JPG, PNG o WebP de 320 × 240 a 6000 × 6000 px y hasta 5 MB.',
        ]);

        MerchCatalog::change($request->user(), $this->version($request), function ($snapshot) use ($request, $data, $original) {
            $code = $data['code'];
            $base = $data['base'];
            $allowed = MerchCatalog::sizes($base);
            if (array_diff($data['sizes'], $allowed)) {
                throw ValidationException::withMessages(['sizes' => 'La talla no corresponde a esta categoría.']);
            }
            $items = collect($snapshot['items'])->keyBy('code');
            $old = $items->get($code);
            if ($original === null) {
                if ($base === 'shoe' || DB::table('merch_products')->where('code', $code)->exists()) {
                    throw ValidationException::withMessages(['code' => 'El código o la categoría están reservados.']);
                }
                DB::table('merch_products')->insert(compact('code', 'base'));
            } elseif ($original !== $code || ! $old || $old['base'] !== $base) {
                throw ValidationException::withMessages(['code' => 'El código y la categoría no se pueden cambiar.']);
            }

            $name = match ($base) {
                'shoe' => $data['design'],
                '3MHZDM16' => 'Hoodie '.$data['design'],
                default => MerchCatalog::TYPES[$base].' '.$data['design'],
            };
            $items->put($code, $this->withPhoto($request, [
                ...($old ?? []), 'code' => $code, 'base' => $base, 'name' => $name, 'alt' => $data['alt'],
                'price_cents' => PaypalRefundService::cents($data['price']),
                'sizes' => array_values(array_intersect($allowed, $data['sizes'])), 'state' => $data['state'],
            ]));
            $snapshot['items'] = $items->values()->all();
            foreach (['left', 'right'] as $pin) {
                if ($data['state'] === 'hidden' && $snapshot['cover'][$pin] === $code) {
                    $snapshot['cover'][$pin] = null;
                }
            }

            return $snapshot;
        });

        return $this->saved();
    }

    public function cover(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:36'], 'line' => ['required', 'string', 'max:80'],
            'alt' => ['required', 'string', 'max:220'], 'photo' => ['nullable', ...self::PHOTO],
            'left' => ['present', 'nullable', 'string'], 'right' => ['present', 'nullable', 'string'],
        ]);
        MerchCatalog::change($request->user(), $this->version($request), function ($snapshot) use ($request, $data) {
            $codes = collect($snapshot['items'])->where('state', '!=', 'hidden')->pluck('code')->all();
            $pins = array_filter([$data['left'], $data['right']], fn ($pin) => $pin !== null);
            if (array_diff($pins, $codes) || count($pins) !== count(array_unique($pins))) {
                throw ValidationException::withMessages(['left' => 'Elige piezas visibles distintas o quita un marcador.']);
            }
            unset($data['photo']);
            $snapshot['cover'] = $this->withPhoto($request, [...$snapshot['cover'], ...$data]);

            return $snapshot;
        });

        return $this->saved();
    }

    public function reorder(Request $request): RedirectResponse|JsonResponse
    {
        $codes = $request->validate(['codes' => ['required', 'array', 'list'], 'codes.*' => ['string', 'distinct:strict']])['codes'];
        MerchCatalog::change($request->user(), $this->version($request), function ($snapshot) use ($codes) {
            $items = collect($snapshot['items'])->keyBy('code');
            if (count($codes) !== $items->count() || array_diff($codes, $items->keys()->all())) {
                throw ValidationException::withMessages(['codes' => 'Incluye todas las piezas una sola vez.']);
            }
            $snapshot['items'] = array_map(fn ($code) => $items->get($code), $codes);

            return $snapshot;
        });

        return $this->saved();
    }

    public function restore(Request $request): RedirectResponse|JsonResponse
    {
        $id = $request->validate(['revision' => ['required', 'integer', 'min:1']])['revision'];
        MerchCatalog::change($request->user(), $this->version($request),
            fn () => MerchCatalog::revision($id, publishedOnly: true), restore: $id);

        return $this->saved();
    }

    public function publish(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate(['confirm' => 'accepted']);
        MerchCatalog::change($request->user(), $this->version($request), fn ($snapshot) => $snapshot, publish: true);

        return $this->saved('Colección publicada.');
    }

    private function version(Request $request): int
    {
        return $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];
    }

    private function withPhoto(Request $request, array $entry): array
    {
        if ($request->hasFile('photo')) {
            abort_if(config('media.private_disk') === config('media.public_disk'), 503);
            $asset = app(MediaLibraryService::class)->storeUploads($request->user(), [
                'type' => 'product_asset', 'title' => 'Merch', 'alt_text' => $entry['alt'],
                'metadata' => ['merch' => true],
            ], [$request->file('photo')])->sole();
            $entry['asset'] = $asset->uuid;
            unset($entry['image']);
        }

        return $entry;
    }

    private function saved(string $message = 'Borrador guardado. La tienda sigue igual.'): RedirectResponse|JsonResponse
    {
        session()->flash('status', $message);

        return request()->expectsJson() ? response()->json(['url' => route('admin.merch.index')])
            : redirect()->route('admin.merch.index');
    }
}

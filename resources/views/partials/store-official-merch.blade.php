@php
    $checkoutLinks = app(\App\Services\Commerce\OfficialMerch::class)->checkoutLinks();
    $officialPieces = collect(config('official_merch.products'))->map(fn (array $piece): array => [
        ...$piece,
        'path' => '/newlanding-assets/merch/official/'.$piece['image'],
    ])->push([
        ...config('official_merch.dragon_wing'),
        'path' => '/newlanding-assets/merch/dragon-wing/catalog',
    ]);
@endphp

<section class="store-collection" aria-labelledby="store-collection-title" id="coleccion">
    <header class="store-collection-heading">
        <div>
            <p>SON OF THE DRAGON</p>
            <h2 id="store-collection-title">Vístelo a tu manera.</h2>
        </div>
        <span>{{ sprintf('%02d', $officialPieces->count()) }} PIEZAS</span>
    </header>
    <ol class="store-collection-grid" aria-label="Colección oficial de Reny">
        @foreach ($officialPieces as $piece)
            <li>
                <article data-official-product="{{ $piece['code'] }}">
                    <a class="store-collection-image" href="{{ $piece['path'] }}-1536.webp"
                       data-store-merch-image data-product-name="{{ $piece['name'] }}"
                       aria-label="Ampliar imagen de {{ $piece['name'] }}">
                        <img src="{{ $piece['path'] }}-768.webp"
                             srcset="{{ $piece['path'] }}-768.webp 768w, {{ $piece['path'] }}-1536.webp 1536w"
                             sizes="(max-width: 700px) 43vw, 270px"
                             alt="{{ $piece['name'] }}: diseño oficial" width="1536" height="1024"
                             loading="lazy" decoding="async">
                        <span aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                    </a>
                    <h3>{{ $piece['name'] }}</h3>
                    <p class="store-collection-price">US${{ $piece['price'] }} <span>USD</span></p>
                    @include('partials.official-merch-sizes', ['piece' => $piece, 'detailClass' => 'store-collection-sizes'])
                    @if ($checkoutLinks->has($piece['code']))
                        <a class="store-collection-buy" href="{{ $checkoutLinks[$piece['code']] }}" aria-label="Comprar {{ $piece['name'] }}">Comprar <span aria-hidden="true">↗</span></a>
                    @else
                        <p class="store-collection-availability">Próximamente</p>
                    @endif
                </article>
            </li>
        @endforeach
    </ol>
    <p class="store-collection-note">Envío según tarifa de Yoycol para tu destino, calculado antes de pagar. Impuestos de importación aparte, si aplican.</p>
</section>

<dialog class="store-merch-dialog" aria-labelledby="store-merch-dialog-title">
    <button type="button" data-close-store-merch aria-label="Cerrar foto" autofocus>×</button>
    <h2 id="store-merch-dialog-title"></h2>
    <img alt="" width="1536" height="1024">
</dialog>

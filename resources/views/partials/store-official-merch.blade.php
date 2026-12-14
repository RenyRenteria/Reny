@php
    $merch = app(\App\Services\Commerce\OfficialMerch::class);
    $checkoutLinks = $merch->checkoutLinks();
    $officialPieces = $merch->pieces();
@endphp
<section class="store-collection" aria-labelledby="store-collection-title" id="coleccion">
    <h1 id="store-collection-title">Tienda oficial</h1>
    <nav class="collection-categories" aria-label="Categorías">
        <a href="#coleccion" aria-current="page">Colección</a>
        <a href="{{ route('shows') }}">Entradas</a>
        <a href="{{ route('music') }}">Música</a>
    </nav>
    <div class="piece-line">
        <h2 lang="en">Son of the Dragon</h2>
        <span>{{ $officialPieces->count() }} piezas</span>
    </div>
    <ol class="store-collection-grid" aria-label="Colección oficial de Reny">
        @foreach ($officialPieces as $piece)
            @php
                $code = $piece['code'];
                $shoe = $code === 'DRAGON-WING';
                $photo = '/newlanding-assets/merch/'.($shoe ? '' : 'official/').$piece['image'];
                $checkout = $checkoutLinks->get($code);
                $url = $checkout ?? route($shoe ? 'merch.dragon-wing' : 'contacto');
                $action = $checkout ? 'Comprar' : 'Consultar';
                $name = str_replace('Hoodie ', 'Sudadera ', $piece['name']);
                [$type, $design] = $shoe ? ['Zapatillas', 'Dragon Wing'] : explode(' ', $name, 2);
            @endphp
            <li>
                <article data-official-product="{{ $code }}">
                    <a href="{{ $url }}" class="collection-card" id="piece-{{ $code }}" aria-label="{{ $action }} {{ $name }}" aria-describedby="price-{{ $code }}">
                        <img src="{{ $photo }}-768.webp"
                             srcset="{{ $photo }}-768.webp 768w, {{ $photo }}-1536.webp 1536w"
                             sizes="(max-width: 700px) 43vw, (max-width: 960px) 29vw, 302px"
                             alt="{{ $name }}" width="1536" height="1024" loading="lazy" decoding="async">
                        <span>{{ $type }}</span>
                        <h3>{{ $design }}</h3>
                        <strong id="price-{{ $code }}">US${{ $piece['price'] }}</strong>
                        <span class="piece-button">{{ $action }} <x-merch-arrow /></span>
                    </a>
                    @include('partials.official-merch-sizes', ['piece' => $piece, 'detailClass' => 'sr-only'])
                </article>
            </li>
        @endforeach
    </ol>
    <p class="store-collection-note">{{ $merch->shippingNote() }} Impuestos de importación aparte, si aplican.</p>
</section>

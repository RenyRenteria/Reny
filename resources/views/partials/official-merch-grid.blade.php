<ol class="store-collection-grid" aria-label="Colección oficial de Reny">
    @foreach ($officialPieces as $piece)
        @php
            $code = $piece['code'];
            $shoe = $code === 'DRAGON-WING';
            $photo = '/newlanding-assets/merch/'.($shoe ? '' : 'official/').$piece['image'];
            $checkout = $checkoutLinks->get($code);
            $url = $checkout ?? route($shoe ? 'merch.dragon-wing' : 'contacto');
            $action = $checkout ? 'Comprar' : ($shoe ? 'Ver detalles' : 'Consultar');
            $name = str_replace('Hoodie ', 'Sudadera ', $piece['name']);
            [$type, $design] = $shoe ? ['Zapatillas', 'Dragon Wing'] : explode(' ', $name, 2);
        @endphp
        <li>
            <article data-official-product="{{ $code }}"@if ($previewPhotos) data-product-code="{{ $code }}" aria-label="{{ $name }}"@endif>
                @if ($previewPhotos)
                    <a class="collection-preview" href="{{ $photo }}-1536.webp"
                       @if ($shoe) data-dragon-details aria-label="Ver pieza: {{ $name }}"
                       @else data-merch-enlarge aria-label="Ampliar diseño de {{ $name }}" @endif>
                        @include('partials.official-merch-photo')
                    </a>
                @endif
                <a href="{{ $url }}" class="collection-card" id="piece-{{ $code }}" aria-label="{{ $action }} {{ $name }}" aria-describedby="price-{{ $code }}">
                    @unless ($previewPhotos)
                        @include('partials.official-merch-photo')
                    @endunless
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
@if ($shippingNote = $merch->shippingNote())
    <p class="store-collection-note">{{ $shippingNote }}</p>
@endif

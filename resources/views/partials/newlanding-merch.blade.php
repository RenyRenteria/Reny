@php
    $checkoutLinks = app(\App\Services\Commerce\OfficialMerch::class)->checkoutLinks();
    $dragonPhotos = [
        ['file' => 'pair-front', 'label' => 'Par, vista frontal'],
        ['file' => 'left-side', 'label' => 'Lateral izquierdo'],
        ['file' => 'right-side', 'label' => 'Lateral derecho'],
        ['file' => 'pair-back', 'label' => 'Par, vista posterior'],
        ['file' => 'pair-alternate', 'label' => 'Par, vista alternativa'],
    ];
    $dragonPath = '/newlanding-assets/merch/dragon-wing/';
    $collection = config('official_merch.products');
    $dragonWing = config('official_merch.dragon_wing');
    $collectionPath = '/newlanding-assets/merch/official/';
@endphp

<section class="merch" id="coleccion" aria-labelledby="merch-title">
  <div class="merch-inner">
    <header class="merch-heading">
      <h2 id="merch-title">Vístelo a tu manera.</h2>
      <p class="merch-count"><span>{{ sprintf('%02d', count($collection) + 1) }}</span> PIEZAS</p>
    </header>
    <p class="merch-preview-note">Son of the Dragon · Diseños oficiales de Reny</p>
    <ol class="merch-grid" aria-label="Ocho piezas de la colección">
      @foreach ($collection as $piece)
        <li class="merch-item">
          <article class="collection-piece" data-product-code="{{ $piece['code'] }}" aria-labelledby="piece-{{ $piece['code'] }}">
            <a class="merch-piece" data-merch-enlarge href="{{ $collectionPath }}{{ $piece['image'] }}-1536.webp" aria-label="Ampliar diseño de {{ $piece['name'] }}">
              <span class="merch-media">
                <img src="{{ $collectionPath }}{{ $piece['image'] }}-768.webp"
                     srcset="{{ $collectionPath }}{{ $piece['image'] }}-768.webp 768w, {{ $collectionPath }}{{ $piece['image'] }}-1536.webp 1536w"
                     sizes="(max-width: 700px) calc((100vw - 60px) / 2), (max-width: 900px) calc((100vw - 88px) / 3), (max-width: 1600px) 29vw, 470px"
                     alt="{{ $piece['name'] }}: {{ $piece['code'] === 'GORRA-DRAGON-GRIS' ? 'gorra negra con dragón gris centrado, vista frontal y tres cuartos' : 'diseño oficial, frente y espalda' }}"
                     width="1536" height="1024" loading="lazy" decoding="async">
                <span class="merch-number" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                <span class="merch-view" aria-hidden="true">Ver pieza <span>↗</span></span>
              </span>
              <span class="merch-info">
                <span class="merch-piece-name" id="piece-{{ $piece['code'] }}">{{ $piece['name'] }}</span>
                <span class="merch-piece-detail collection-price">US${{ $piece['price'] }} USD</span>
                @include('partials.official-merch-sizes', ['piece' => $piece, 'detailClass' => 'merch-piece-detail'])
                @unless ($checkoutLinks->has($piece['code']))<span class="merch-piece-detail">Próximamente</span>@endunless
              </span>
            </a>
            @if ($checkoutLinks->has($piece['code']))
              <a class="merch-buy" href="{{ $checkoutLinks[$piece['code']] }}" aria-label="Comprar {{ $piece['name'] }}">Comprar <span aria-hidden="true">↗</span></a>
            @endif
          </article>
        </li>
      @endforeach
      <li class="merch-item">
        <article class="collection-piece" data-product-code="DRAGON-WING" aria-labelledby="piece-dragon-wing">
          <a class="merch-piece" data-dragon-details href="{{ $dragonPath }}catalog-1536.webp" aria-label="Ver pieza: Dragon Wing Sneaker">
            <span class="merch-media">
              <img src="{{ $dragonPath }}catalog-768.webp"
                   srcset="{{ $dragonPath }}catalog-768.webp 768w, {{ $dragonPath }}catalog-1536.webp 1536w"
                   sizes="(max-width: 700px) calc((100vw - 60px) / 2), (max-width: 900px) calc((100vw - 88px) / 3), (max-width: 1600px) 29vw, 470px"
                   alt="Dragon Wing Sneaker: composición de catálogo sobre fondo marfil" width="1536" height="1024" loading="lazy" decoding="async">
              <span class="merch-number" aria-hidden="true">08</span>
              <span class="merch-view" aria-hidden="true">Ver pieza <span>↗</span></span>
            </span>
            <span class="merch-info">
              <span class="merch-piece-name" id="piece-dragon-wing">Dragon Wing Sneaker</span>
              <span class="merch-piece-detail collection-price">US${{ $dragonWing['price'] }} USD</span>
              @unless ($checkoutLinks->has('DRAGON-WING'))<span class="merch-piece-detail">Próximamente</span>@endunless
            </span>
          </a>
          @if ($checkoutLinks->has('DRAGON-WING'))
            <a class="merch-buy" href="{{ $checkoutLinks['DRAGON-WING'] }}" aria-label="Comprar Dragon Wing Sneaker">Comprar <span aria-hidden="true">↗</span></a>
          @endif
        </article>
      </li>
    </ol>
    <p class="collection-note">Envío según tarifa de Yoycol para tu destino, calculado antes de pagar. Impuestos de importación aparte, si aplican.</p>
    <footer class="merch-footer">
      <p>Un poco de Reny.<br><span>Mucho de ti.</span></p>
      <a class="primary merch-shop-all" href="{{ route('store') }}">Ver toda la tienda <span aria-hidden="true">↗</span></a>
    </footer>
  </div>
</section>

<dialog class="merch-dialog dragon-dialog" id="dragon-dialog" aria-labelledby="dragon-title">
  <button class="merch-close" type="button" aria-label="Cerrar detalles de Dragon Wing" autofocus>×</button>
    <article class="dragon-product" aria-labelledby="dragon-title">
      <div class="dragon-gallery" aria-label="Fotos del Dragon Wing Sneaker">
        <a class="dragon-enlarge" data-merch-enlarge href="{{ $dragonPath }}pair-front-1200.webp" aria-label="Ampliar foto del Dragon Wing Sneaker">
          <img class="dragon-photo" src="{{ $dragonPath }}pair-front-600.webp"
               srcset="{{ $dragonPath }}pair-front-600.webp 600w, {{ $dragonPath }}pair-front-1200.webp 1200w"
               sizes="(max-width: 700px) calc(100vw - 48px), (max-width: 1200px) 50vw, 600px"
               alt="Dragon Wing Sneaker: Par, vista frontal" width="1200" height="1200" loading="lazy" decoding="async">
          <span class="dragon-zoom" aria-hidden="true">Ampliar <span>↗</span></span>
        </a>
        <div class="dragon-thumbnails" role="group" aria-label="Vistas del producto">
          @foreach ($dragonPhotos as $photo)
            <a href="{{ $dragonPath }}{{ $photo['file'] }}-1200.webp" data-dragon-photo
               data-srcset="{{ $dragonPath }}{{ $photo['file'] }}-600.webp 600w, {{ $dragonPath }}{{ $photo['file'] }}-1200.webp 1200w"
               data-src="{{ $dragonPath }}{{ $photo['file'] }}-600.webp"
               aria-label="{{ $photo['label'] }}">
              <img src="{{ $dragonPath }}{{ $photo['file'] }}-160.webp" alt="" width="160" height="160" loading="lazy" decoding="async">
            </a>
          @endforeach
        </div>
      </div>
      <div class="dragon-summary">
        <p class="merch-eyebrow">RENY RENTERIA · MERCH</p>
        <h3 id="dragon-title">Dragon Wing Sneaker</h3>
        <p class="dragon-tagline">Un poco de Reny. Mucho de ti.</p>
        <p class="dragon-price">US${{ $dragonWing['price'] }} <span>USD</span></p>
        <p class="dragon-muted">Precio del producto. Envío según tarifa de Yoycol para tu destino, calculado antes de pagar.</p>
        <fieldset class="dragon-sizes" aria-describedby="dragon-availability">
          <legend>Talla US <span>US3–US13</span></legend>
          <div>
            @foreach (range(3, 13) as $size)
              <label><input type="radio" name="dragon-size" value="US{{ $size }}"><span>US{{ $size }}</span></label>
            @endforeach
          </div>
        </fieldset>
        <p class="dragon-choice" role="status" aria-live="polite"></p>
        @if ($checkoutLinks->has('DRAGON-WING'))
          <a class="primary dragon-buy" href="{{ $checkoutLinks['DRAGON-WING'] }}">Comprar <span aria-hidden="true">↗</span></a>
          <p class="dragon-muted" id="dragon-availability">Confirma tu talla y dirección en el siguiente paso.</p>
        @else
          <button class="primary dragon-buy" type="button" disabled aria-describedby="dragon-availability">Próximamente</button>
          <p class="dragon-muted" id="dragon-availability">Compra aún no disponible. Elegir talla no reserva un par.</p>
        @endif
      </div>
    </article>
</dialog>

<dialog class="merch-dialog" id="merch-dialog" aria-label="Imagen de la colección">
  <button class="merch-close" type="button" aria-label="Cerrar foto" autofocus>×</button>
  <img class="merch-dialog-image" alt="" width="1200" height="1200">
</dialog>

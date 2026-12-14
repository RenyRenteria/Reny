@php
    $merch = app(\App\Services\Commerce\OfficialMerch::class);
    $checkoutLinks = $merch->checkoutLinks();
    $officialPieces = $merch->pieces();
    $dragonPath = '/newlanding-assets/merch/dragon-wing/';
    $dragonWing = $officialPieces->get('DRAGON-WING');
@endphp

<section class="merch" id="coleccion" aria-labelledby="merch-title">
  <div class="merch-inner store-collection">
    <header class="piece-line">
      <h2 id="merch-title">Vístelo a tu manera.</h2>
      <span>{{ $officialPieces->count() }} piezas</span>
    </header>
    @include('partials.official-merch-grid', ['previewPhotos' => true])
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
          @foreach (config('official_merch.dragon_photos') as $file => $label)
            <a href="{{ $dragonPath }}{{ $file }}-1200.webp" data-dragon-photo
               data-srcset="{{ $dragonPath }}{{ $file }}-600.webp 600w, {{ $dragonPath }}{{ $file }}-1200.webp 1200w"
               data-src="{{ $dragonPath }}{{ $file }}-600.webp"
               aria-label="{{ $label }}">
              <img src="{{ $dragonPath }}{{ $file }}-160.webp" alt="" width="160" height="160" loading="lazy" decoding="async">
            </a>
          @endforeach
        </div>
      </div>
      <div class="dragon-summary">
        <p class="merch-eyebrow">RENY RENTERIA · MERCH</p>
        <h3 id="dragon-title">Dragon Wing Sneaker</h3>
        <p class="dragon-tagline">Un poco de Reny. Mucho de ti.</p>
        <p class="dragon-price">US${{ $dragonWing['price'] }} <span>USD</span></p>
        @if ($checkoutLinks->has('DRAGON-WING'))
          <p class="dragon-muted">{{ $merch->shippingNote($dragonWing) }}</p>
        @endif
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
          <a class="primary dragon-buy" data-dragon-checkout href="{{ $checkoutLinks['DRAGON-WING'] }}">Comprar <span aria-hidden="true">↗</span></a>
          <p class="dragon-muted" id="dragon-availability">Confirma tu talla y dirección en el siguiente paso.</p>
        @else
          <a class="primary dragon-buy" href="{{ route('contacto') }}" aria-describedby="dragon-availability">Contacto</a>
          <p class="dragon-muted" id="dragon-availability">La compra no está disponible en este momento.</p>
        @endif
      </div>
    </article>
</dialog>

<dialog class="merch-dialog" id="merch-dialog" aria-label="Imagen de la colección">
  <button class="merch-close" type="button" aria-label="Cerrar foto" autofocus>×</button>
  <img class="merch-dialog-image" alt="" width="1200" height="1200">
</dialog>

@php
    $checkoutLinks = $merch->checkoutLinks();
    $officialPieces = $merch->pieces();
    $dragonPath = '/newlanding-assets/merch/dragon-wing/';
    $dragonWing = $officialPieces->get('DRAGON-WING');
@endphp

@include('partials.newlanding-campaign')

<section class="merch" id="coleccion" tabindex="-1" aria-labelledby="merch-title">
  <div class="merch-inner store-collection">
    <header class="piece-line">
      <h2 id="merch-title">Vístelo a tu manera.</h2>
      <span>{{ $officialPieces->count() }} piezas</span>
    </header>
    @include('partials.official-merch-grid', ['previewPhotos' => true])
    <footer class="merch-footer">
      <a class="primary merch-shop-all" href="{{ route('store') }}">Ver toda la tienda <span aria-hidden="true">↗</span></a>
    </footer>
  </div>
</section>

@if ($dragonWing)
<dialog class="merch-dialog dragon-dialog" id="dragon-dialog" aria-labelledby="dragon-title">
  <button class="merch-close" type="button" aria-label="Cerrar detalles de {{ $dragonWing['design'] }}" autofocus>×</button>
    <article class="dragon-product" aria-labelledby="dragon-title">
      <div class="dragon-gallery" aria-label="Fotos del {{ $dragonWing['name'] }}">
        <a class="dragon-enlarge" data-merch-enlarge href="{{ isset($dragonWing['asset']) ? $dragonWing['large'] : $dragonPath.'pair-front-1200.webp' }}" aria-label="Ampliar foto del {{ $dragonWing['name'] }}">
          @isset($dragonWing['asset'])
            <img class="dragon-photo" src="{{ $dragonWing['photo'] }}" alt="{{ $dragonWing['alt'] }}" width="1200" height="1200" loading="lazy">
          @else
          <img class="dragon-photo" src="{{ $dragonPath }}pair-front-600.webp"
               srcset="{{ $dragonPath }}pair-front-600.webp 600w, {{ $dragonPath }}pair-front-1200.webp 1200w"
               sizes="(max-width: 700px) calc(100vw - 48px), (max-width: 1200px) 50vw, 600px"
               alt="{{ $dragonWing['name'] }}: Par, vista frontal" width="1200" height="1200" loading="lazy" decoding="async">
          @endisset
          <span class="dragon-zoom" aria-hidden="true">Ampliar <span>↗</span></span>
        </a>
        <div class="dragon-thumbnails" role="group" aria-label="Vistas del producto">
          @isset($dragonWing['asset'])
            <a href="{{ $dragonWing['large'] }}" data-dragon-photo data-src="{{ $dragonWing['photo'] }}" data-srcset="" aria-label="{{ $dragonWing['alt'] }}">
              <img src="{{ $dragonWing['photo'] }}" alt="" width="160" height="160" loading="lazy">
            </a>
          @endisset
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
        <h3 id="dragon-title">{{ $dragonWing['name'] }}</h3>
        <p class="dragon-tagline">{{ $cover['line'] }}</p>
        <p class="dragon-price">US${{ $dragonWing['price'] }} <span>USD</span></p>
        @if ($checkoutLinks->has('DRAGON-WING'))
          <p class="dragon-muted">{{ $merch->shippingNote($dragonWing) }}</p>
        @endif
        <fieldset class="dragon-sizes" aria-describedby="dragon-availability">
          <legend>Talla US <span>{{ count($dragonWing['sizes']) === 11 ? 'US3–US13' : implode(' · ', $dragonWing['sizes']) }}</span></legend>
          <div>
            @foreach ($dragonWing['sizes'] as $size)
              <label><input type="radio" name="dragon-size" value="{{ $size }}"><span>{{ $size }}</span></label>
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

@endif
<dialog class="merch-dialog" id="merch-dialog" aria-label="Imagen de la colección">
  <button class="merch-close" type="button" aria-label="Cerrar foto" autofocus>×</button>
  <img class="merch-dialog-image" alt="" width="1200" height="1200">
</dialog>

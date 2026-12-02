@php
    // Approved presentation only; supplier variants and checkout remain separate.
    $dragonPhotos = [
        ['file' => 'pair-front', 'label' => 'Par, vista frontal'],
        ['file' => 'left-side', 'label' => 'Lateral izquierdo'],
        ['file' => 'right-side', 'label' => 'Lateral derecho'],
        ['file' => 'pair-back', 'label' => 'Par, vista posterior'],
        ['file' => 'pair-alternate', 'label' => 'Par, vista alternativa'],
    ];
    $dragonPath = '/newlanding-assets/merch/dragon-wing/';
@endphp

<section class="merch" id="coleccion" aria-labelledby="merch-title">
  <div class="merch-inner">
    <header class="merch-heading">
      <h2 id="merch-title">Tu próximo paso.</h2>
      <p class="merch-count"><span>01</span> PIEZA</p>
    </header>
    <article class="dragon-product" aria-labelledby="dragon-title">
      <div class="dragon-gallery" aria-label="Fotos del Dragon Wing Sneaker">
        <a class="dragon-enlarge" href="{{ $dragonPath }}pair-front-1200.webp" aria-label="Ampliar foto del Dragon Wing Sneaker">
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
        <p class="dragon-price">US$179 <span>USD</span></p>
        <p class="dragon-muted">Precio del producto. Envío e impuestos por confirmar.</p>
        <fieldset class="dragon-sizes" aria-describedby="dragon-availability">
          <legend>Talla US <span>US3–US13</span></legend>
          <div>
            @foreach (range(3, 13) as $size)
              <label><input type="radio" name="dragon-size" value="US{{ $size }}"><span>US{{ $size }}</span></label>
            @endforeach
          </div>
        </fieldset>
        <p class="dragon-choice" role="status" aria-live="polite"></p>
        <button class="primary dragon-buy" type="button" disabled aria-describedby="dragon-availability">Próximamente</button>
        <p class="dragon-muted" id="dragon-availability">Compra aún no disponible. Elegir talla no reserva un par.</p>
      </div>
    </article>
  </div>
</section>

<dialog class="merch-dialog" id="merch-dialog" aria-label="Fotos del Dragon Wing Sneaker">
  <button class="merch-close" type="button" aria-label="Cerrar foto" autofocus>×</button>
  <img class="merch-dialog-image" alt="" width="1200" height="1200">
</dialog>

<section class="campaign" aria-labelledby="campaign-title">
  <div class="campaign-copy">
    <p class="eyebrow"><span aria-hidden="true"></span>MERCH OFICIAL</p>
    <h1 lang="en" id="campaign-title" tabindex="-1">Son of the <em>Dragon</em></h1>
    <p class="campaign-claim">Un poco de Reny. Mucho de ti.</p>
    <a class="campaign-shop" href="#coleccion">Ver colección <x-merch-arrow /></a>
  </div>
  <div class="campaign-photo">
    <img src="/newlanding-assets/merch/son-of-the-dragon.webp"
         srcset="/newlanding-assets/merch/son-of-the-dragon-768.webp 768w, /newlanding-assets/merch/son-of-the-dragon.webp 1536w"
         sizes="(max-width: 760px) min(132vw, 720px), (max-width: 1050px) 71vw, min(66vw, 1100px)"
         alt="Reny Rentería con la camiseta negra Dragón sombra junto a una modelo que muestra el dragón en la espalda de la sudadera beige Marfil vivo"
         width="1536" height="1024" fetchpriority="high">
    @foreach (['V3-H07' => 'ivory', 'V3-T02' => 'shadow'] as $code => $position)
      @continue(! $officialPieces->has($code))
      @php
        $piece = $officialPieces->get($code);
        $checkout = $checkoutLinks->get($code);
        $name = str_replace('Hoodie ', 'Sudadera ', $piece['name']);
        [$type, $design] = explode(' ', $name, 2);
      @endphp
      <a class="campaign-pin pin-{{ $position }}" href="#piece-{{ $code }}" data-piece-dialog="details-{{ $code }}"
         aria-label="Ver {{ lcfirst($name) }}, US${{ $piece['price'] }}">
        <span aria-hidden="true">{{ $design }} · US${{ $piece['price'] }}</span>
      </a>
      <dialog class="merch-dialog campaign-dialog" id="details-{{ $code }}" aria-labelledby="name-{{ $code }}">
        <button class="merch-close" type="button" aria-label="Cerrar detalles" autofocus>×</button>
        <img src="/newlanding-assets/merch/official/{{ $piece['image'] }}-768.webp"
             alt="{{ $name }}" width="768" height="512" loading="lazy">
        <div class="campaign-summary">
          <span>{{ $type }}</span>
          <div class="piece-line">
            <h2 id="name-{{ $code }}">{{ $design }}</h2>
            <strong>US${{ $piece['price'] }}</strong>
          </div>
          @include('partials.official-merch-sizes', ['detailClass' => 'campaign-sizes'])
          @if ($checkout)
            <p>{{ $merch->shippingNote($piece) }}</p>
            <a class="piece-button" href="{{ $checkout }}">Comprar en la tienda <x-merch-arrow /></a>
          @else
            <p>La compra no está disponible en este momento.</p>
            <a class="piece-button" href="{{ route('contacto') }}">Consultar <x-merch-arrow /></a>
          @endif
        </div>
      </dialog>
    @endforeach
  </div>
</section>

<section class="campaign" aria-labelledby="campaign-title">
  <div class="campaign-copy">
    <p class="eyebrow"><span aria-hidden="true"></span>MERCH OFICIAL</p>
    <h1 lang="en" id="campaign-title" tabindex="-1">@if (str_contains($cover['title'], ' ')){{ Str::beforeLast($cover['title'], ' ') }} <em>{{ Str::afterLast($cover['title'], ' ') }}</em>@else{{ $cover['title'] }}@endif</h1>
    <p class="campaign-claim">{{ $cover['line'] }}</p>
    <a class="campaign-shop" href="#coleccion">Ver colección <x-merch-arrow /></a>
  </div>
  <div class="campaign-photo">
    <img src="{{ $cover['large'] }}"
         @unless(isset($cover['asset'])) srcset="{{ $cover['photo'] }} 768w, {{ $cover['large'] }} 1536w" @endunless
         sizes="(max-width: 760px) min(132vw, 720px), (max-width: 1050px) 71vw, min(66vw, 1100px)"
         alt="{{ $cover['alt'] }}"
         width="1536" height="1024" fetchpriority="high">
    @foreach (['ivory' => $cover['left'], 'shadow' => $cover['right']] as $position => $code)
      @continue(! $officialPieces->has($code))
      @php
        $piece = $officialPieces->get($code);
        $checkout = $checkoutLinks->get($code);
        $name = $piece['display_name'];
        $type = $piece['type'];
        $design = $piece['design'];
      @endphp
      <a class="campaign-pin pin-{{ $position }}" href="#piece-{{ $code }}" data-piece-dialog="details-{{ $code }}"
         aria-label="Ver {{ lcfirst($name) }}, US${{ $piece['price'] }}">
        <span aria-hidden="true">{{ $design }} · US${{ $piece['price'] }}</span>
      </a>
      <dialog class="merch-dialog campaign-dialog" id="details-{{ $code }}" aria-labelledby="name-{{ $code }}">
        <button class="merch-close" type="button" aria-label="Cerrar detalles" autofocus>×</button>
        <img src="{{ $piece['photo'] }}"
             alt="{{ $piece['alt'] }}" width="768" height="512" loading="lazy">
        <div class="campaign-summary">
          <span>{{ $type }}</span>
          <div class="piece-line">
            <h2 id="name-{{ $code }}">{{ $design }}</h2>
            <strong>US${{ $piece['price'] }}</strong>
          </div>
          @if ($code === 'DRAGON-WING')
            <span class="campaign-sizes">Tallas: {{ implode(' · ', $piece['sizes']) }}</span>
          @else
            @include('partials.official-merch-sizes', ['detailClass' => 'campaign-sizes'])
          @endif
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

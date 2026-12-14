<section class="hero" id="royal-pass" aria-labelledby="royal-title">
  @include('partials.newlanding-navigation')
  <img class="royal-hero-photo" src="/newlanding-assets/royal/reny-royal-editorial.webp"
       srcset="/newlanding-assets/royal/reny-royal-editorial-768.webp 768w, /newlanding-assets/royal/reny-royal-editorial.webp 1448w"
       sizes="(max-width: 700px) 100vw, 77vw"
       alt="Reny sonríe con el micrófono en la mano bajo la luz rubí del escenario"
       width="1448" height="1086" fetchpriority="high">
  <div class="royal-hero-copy">
    <h1 id="royal-title" tabindex="-1">Más cerca. <em>Más Reny.</em></h1>
    <p>Descubre mi colección o únete a los Royals para ver contenido exclusivo.</p>
    <div class="royal-hero-actions">
      <a href="{{ route('store') }}">Ver tienda <x-merch-arrow /></a>
      <a href="{{ route('royals') }}"><x-merch-crown /> Royal Pass</a>
    </div>
    <a class="royal-member" href="{{ route('royals') }}">Ya soy Royal</a>
  </div>
</section>

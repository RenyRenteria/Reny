<section class="hero" id="royal-pass" aria-labelledby="royal-title">
  @include('partials.newlanding-navigation')
  <div class="royal-hero-layout">
    <div class="royal-hero-copy">
      <p class="eyebrow"><span aria-hidden="true"></span> ROYAL PASS</p>
      <h1 id="royal-title">Más cerca. <span>Más Reny.</span></h1>
      <p class="royal-hero-description">Entra al mundo detrás de la música. Contenido exclusivo y un lugar en la comunidad Royals.</p>
      <div class="royal-hero-actions">
        <a class="primary" href="{{ route('royals') }}">Descubrir Royal Pass <span aria-hidden="true">↗</span></a>
        <a class="royal-member" href="{{ route('royals') }}">Ya soy Royal <span aria-hidden="true">↗</span></a>
      </div>
    </div>
    <figure class="royal-hero-portrait">
      <img class="royal-hero-photo" src="/newlanding-assets/royal/reny-royal-editorial.webp"
           srcset="/newlanding-assets/royal/reny-royal-editorial-768.webp 768w, /newlanding-assets/royal/reny-royal-editorial.webp 1448w"
           sizes="(max-width: 600px) 100vw, (max-width: 1600px) 48vw, 762px"
           alt="Reny sonriendo con el micrófono, sobre un fondo oscuro con luz rubí"
           width="1448" height="1086" fetchpriority="high">
    </figure>
  </div>
  <footer class="hero-footer"><span>DEL OTRO LADO DEL ESCENARIO</span><span>CONTENIDO EXCLUSIVO <i aria-hidden="true">·</i> COMUNIDAD ROYALS</span></footer>
</section>

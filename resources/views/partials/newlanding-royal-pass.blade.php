<section class="hero" id="royal-pass" aria-labelledby="royal-title">
  @include('partials.newlanding-navigation')
  <div class="royal-hero-layout">
    <div class="royal-hero-copy">
      <p class="eyebrow"><span aria-hidden="true"></span> ROYAL PASS</p>
      <h1 id="royal-title">Más cerca. <span>Más Reny.</span></h1>
      <p class="royal-hero-description">Entra al mundo detrás de la música. Contenido exclusivo y un lugar en la comunidad Royals.</p>
      <div class="royal-hero-actions">
        <a class="primary" href="{{ route('store.checkout', ['product' => 'royal']) }}">Descubrir Royal Pass <span aria-hidden="true">↗</span></a>
        <a class="royal-member" href="{{ route('royals') }}">Ya soy Royal <span aria-hidden="true">↗</span></a>
      </div>
    </div>
    <figure class="royal-hero-portrait">
      <img class="royal-hero-photo" src="/newlanding-assets/royal/reny-recording.webp"
           alt="Reny grabando en el estudio, con audífonos frente al micrófono"
           width="399" height="621" fetchpriority="high">
    </figure>
  </div>
  <footer class="hero-footer"><span>DEL OTRO LADO DEL ESCENARIO</span><span>CONTENIDO EXCLUSIVO <i aria-hidden="true">·</i> COMUNIDAD ROYALS</span></footer>
</section>

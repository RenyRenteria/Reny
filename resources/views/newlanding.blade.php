<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  @if (request()->routeIs('home'))
    @include('partials.google-analytics')
  @endif
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#201D1E">
  @if (! request()->routeIs('home'))
    <meta name="robots" content="noindex, nofollow">
  @endif
  @include('partials.public-seo', ['seo' => [
    'canonical_url' => route('home'),
    'meta_description' => 'Más cerca. Más Reny. Descubre Royal Pass, la comunidad Royals y la colección oficial Son of the Dragon.',
    'og_image' => asset('newlanding-assets/royal/reny-royal-editorial.webp'),
  ], 'fallbackTitle' => request()->routeIs('newlanding') ? 'Royal Pass · Reny Renteria' : 'Reny Renteria'])
  <link rel="icon" href="data:,">
  <link rel="stylesheet" href="/newlanding-assets/styles.css?v=20261214-coleccion">
  @vite('resources/css/features/store-official-merch.css')
  @if (request()->routeIs('home'))
    @vite('resources/js/features/analytics.js')
  @endif
</head>
<body id="top" data-analytics-screen="{{ request()->routeIs('home') ? 'home' : 'newlanding' }}">
  @if (request()->routeIs('admin.*'))
    <aside role="status">Vista previa privada de la portada · {{ ucfirst($previewAudience) }}</aside>
  @endif
  <a class="skip-link" href="#royal-title">Saltar al contenido</a>
  <main>
    @include('partials.newlanding-royal-pass')
    @include('partials.newlanding-merch-banner')
    @include('partials.newlanding-merch')
    @include('partials.newlanding-album')
  </main>
  @include('partials.newlanding-footer')
  <script src="/newlanding-assets/script.js?v=20261214-coleccion" defer></script>
</body>
</html>

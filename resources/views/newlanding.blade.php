<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  @if (request()->routeIs('home'))
    @include('partials.google-analytics')
  @endif
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#161111">
  @if (! request()->routeIs('home'))
    <meta name="robots" content="noindex, nofollow">
  @endif
  @include('partials.public-seo', ['seo' => [
    'canonical_url' => route('home'),
    'meta_description' => 'Descubre Son of the Dragon, la colección oficial de Reny Renteria. Explora las camisetas, sudaderas, chaquetas y accesorios.',
    'og_image' => asset('newlanding-assets/merch/son-of-the-dragon.webp'),
  ], 'fallbackTitle' => 'Reny Renteria'])
  <link rel="icon" href="data:,">
  <link rel="stylesheet" href="/newlanding-assets/styles.css?v=20261218-dragon">
  @vite('resources/css/features/store-official-merch.css')
  @if (request()->routeIs('home'))
    @vite('resources/js/features/analytics.js')
  @endif
</head>
<body id="top" data-analytics-screen="{{ request()->routeIs('home') ? 'home' : 'newlanding' }}">
  @if (request()->routeIs('admin.*'))
    <aside role="status">Vista previa privada de la portada · {{ ucfirst($previewAudience) }}</aside>
  @endif
  <a class="skip-link" href="#campaign-title">Saltar al contenido</a>
  @include('partials.newlanding-navigation')
  <main>
    @include('partials.newlanding-merch')
    @include('partials.newlanding-album')
  </main>
  @include('partials.newlanding-footer')
  <script src="/newlanding-assets/script.js?v=20261218-dragon" defer></script>
</body>
</html>

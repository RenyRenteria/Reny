<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    @include('partials.google-analytics')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.public-seo', ['fallbackTitle' => $name.' | Reny Renteria'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="reny-site" data-analytics-screen="merch">
    <div data-public-page-root>
        <x-public-navigation />
        <main id="site-content" class="piece-detail" tabindex="-1">
            <a href="{{ route('store') }}" class="piece-back" data-collection-back>
                <x-merch-arrow /> Volver a la tienda
            </a>
            <div class="piece-columns">
                <section aria-labelledby="piece-title">
                    <a class="piece-photo" data-store-merch-image data-product-name="{{ $name }}"
                       href="{{ $photo }}-1536.webp" aria-label="Ampliar foto de {{ $name }}">
                        <img src="{{ $photo }}-768.webp" srcset="{{ $photo }}-768.webp 768w, {{ $photo }}-1536.webp 1536w"
                             sizes="(max-width: 700px) 92vw, 570px" alt="{{ $name }}" width="1536" height="1024">
                    </a>
                    @yield('gallery')
                    <div class="piece-line">
                        <h1 id="piece-title">{{ $name }}</h1>
                        <strong class="piece-price">US${{ $price }}</strong>
                    </div>
                    @yield('benefits')
                </section>
                @yield('content')
            </div>
            <dialog class="piece-dialog store-merch-dialog" aria-labelledby="store-merch-dialog-title">
                <button type="button" data-close-store-merch aria-label="Cerrar foto" autofocus>×</button>
                <h2 id="store-merch-dialog-title"></h2>
                <img alt="">
            </dialog>
        </main>
        <x-public-footer :spanish="true" />
    </div>
    @include('partials.music-player-modal')
</body>
</html>

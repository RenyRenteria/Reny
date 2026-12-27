@php
    $merch = app(\App\Services\Commerce\OfficialMerch::class);
    $checkoutLinks = $merch->checkoutLinks();
    $officialPieces = $merch->pieces();
@endphp
<section class="store-collection" aria-labelledby="store-collection-title" id="coleccion">
    <h1 id="store-collection-title">Tienda oficial</h1>
    <nav class="collection-categories" aria-label="Categorías">
        <a href="#coleccion" aria-current="page">Colección</a>
        <a href="{{ route('shows') }}">Entradas</a>
        <a href="{{ route('music') }}">Música</a>
    </nav>
    <div class="piece-line">
        <h2 lang="en">{{ $merch->cover()['title'] }}</h2>
        <span>{{ $officialPieces->count() }} piezas</span>
    </div>
    @include('partials.official-merch-grid', ['previewPhotos' => false])
</section>

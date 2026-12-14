@php($shoe = config('official_merch.dragon_wing'))
@extends('merch.layout', [
    'name' => $shoe['name'],
    'price' => $shoe['price'],
    'photo' => asset('newlanding-assets/merch/'.$shoe['image']),
])

@section('gallery')
    <div class="piece-gallery" role="group" aria-label="Vistas de Dragon Wing">
        @foreach (config('official_merch.dragon_photos') as $file => $label)
            @php($path = asset('newlanding-assets/merch/dragon-wing/'.$file))
            <button type="button" aria-label="{{ $label }}" aria-pressed="false" data-piece-photo="{{ $path }}-1200.webp">
                <img src="{{ $path }}-160.webp" alt="" width="160" height="160">
            </button>
        @endforeach
    </div>
@endsection

@section('content')
    <section class="piece-inquiry">
        <h2>Consulta tu talla</h2>
        <p>De US 3 a US 13. Indícanos tu talla y destino para confirmar el envío antes de comprar.</p>
        <a href="{{ route('contacto') }}" class="piece-button">Consultar envío <x-merch-arrow /></a>
    </section>
@endsection

@php
    $checkout = $merch->checkoutLinks()->get($shoe['code']);
@endphp
@extends('merch.layout', [
    'name' => $shoe['name'],
    'price' => $shoe['price'],
    'photo' => $shoe['photo'], 'large' => $shoe['large'], 'alt' => $shoe['alt'],
])

@section('gallery')
    @include('merch.dragon-gallery', ['galleryName' => $shoe['name']])
@endsection

@section('content')
    <section class="piece-inquiry">
        <h2>Tallas {{ count($shoe['sizes']) === 11 ? 'US3 a US13' : implode(' · ', $shoe['sizes']) }}</h2>
        @if ($checkout)
            <p>{{ $merch->shippingNote($shoe) }}</p>
            <a href="{{ $checkout }}" class="piece-button">Comprar <x-merch-arrow /></a>
        @else
            <p>La compra no está disponible en este momento.</p>
            <a href="{{ route('contacto') }}" class="piece-button">Contacto <x-merch-arrow /></a>
        @endif
    </section>
@endsection

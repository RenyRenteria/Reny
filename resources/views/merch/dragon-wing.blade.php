@php
    $shoe = config('official_merch.dragon_wing');
    $merch = app(\App\Services\Commerce\OfficialMerch::class);
    $checkout = $merch->checkoutLinks()->get($shoe['code']);
@endphp
@extends('merch.layout', [
    'name' => $shoe['name'],
    'price' => $shoe['price'],
    'photo' => asset('newlanding-assets/merch/'.$shoe['image']),
])

@section('gallery')
    @include('merch.dragon-gallery')
@endsection

@section('content')
    <section class="piece-inquiry">
        <h2>Tallas US3 a US13</h2>
        @if ($checkout)
            <p>{{ $merch->shippingNote($shoe) }}</p>
            <a href="{{ $checkout }}" class="piece-button">Comprar <x-merch-arrow /></a>
        @else
            <p>La compra no está disponible en este momento.</p>
            <a href="{{ route('contacto') }}" class="piece-button">Contacto <x-merch-arrow /></a>
        @endif
    </section>
@endsection

@php($checkoutUrl = $checkoutLinks->get($piece['code']))
@if ($checkoutUrl)
    <a class="{{ $actionClass }}" href="{{ $checkoutUrl }}" aria-label="Comprar {{ $piece['name'] }}">Comprar <span aria-hidden="true">↗</span></a>
@else
    <a class="{{ $actionClass }} is-inquiry" href="{{ route('contacto') }}" aria-label="Consultar {{ $piece['name'] }}">Consultar <span aria-hidden="true">↗</span></a>
@endif

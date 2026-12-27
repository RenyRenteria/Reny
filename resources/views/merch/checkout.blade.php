@php
    $name = Str::replaceStart('Hoodie ', 'Sudadera ', $product['title']);
    $base = config('official_merch.yoycol_bases.'.$product['yoycol_base_code']);
    $shoe = $product['source_id'] === 'DRAGON-WING';
    $single = count($product['sizes']) === 1;
    $separate = $shipping['code'] === 'separate';
    $shippingLabel = match ($shipping['code']) {
        'yoycol_standard' => 'Envío estándar',
        'included' => 'Envío incluido',
        default => 'Envío',
    };
@endphp
@extends('merch.layout', [
    'name' => $name,
    'price' => $product['display_price'],
    'photo' => $product['image_url'], 'large' => $product['large_url'], 'alt' => $product['image_alt'],
])

@section('gallery')
    @if ($shoe)
        @include('merch.dragon-gallery', ['galleryName' => $name])
    @endif
@endsection

@section('benefits')
    <p class="piece-benefit"><x-merch-crown /> Incluye un mes de Royal Pass</p>
    @isset($base['note'])<p>{{ $base['note'] }}</p>@endisset
@endsection

@section('content')
<section class="piece-checkout" data-yoycol-checkout
    data-quote-field="manual_merch_quote_id"
    data-success-message="{{ $separate ? 'Pago del producto confirmado. Te contactaremos para cotizar y cobrar el envío antes del despacho.' : 'Pago confirmado. Te contactaremos para coordinar la entrega.' }}"
    data-quote-url="{{ route('manual-merch.quote', $product['source_id']) }}"
    data-flow-id="{{ Str::uuid() }}"
    data-invalidate-url="{{ route('manual-merch.invalidate', $product['source_id']) }}"
    data-create-url="{{ route('checkout.paypal.orders') }}"
    data-capture-url="{{ route('checkout.paypal') }}"
    data-cancel-url="{{ route('checkout.paypal.orders.cancel') }}"
    data-product-key="{{ $product['key'] }}"
    data-paypal-client="{{ config('services.paypal.client_id') }}"
    data-unit-cents="{{ $product['amount_cents'] }}"
    data-shipping-mode="{{ $shipping['code'] }}"
    data-shipping-cents="{{ $shipping['amount_cents'] ?? '' }}">
    <form data-shipping-form method="post" action="{{ route('manual-merch.quote', $product['source_id']) }}">
        @csrf
        <fieldset>
            <div class="piece-line">
                <h2 id="size-title">{{ $single ? 'Talla disponible' : 'Elige tu talla' }}</h2>
                @isset($base['measurements'])
                    <button type="button" class="piece-guide" aria-haspopup="dialog" aria-controls="size-guide">Guía de tallas</button>
                @endisset
            </div>
            <div class="piece-sizes" role="radiogroup" aria-labelledby="size-title" aria-describedby="size-warning">
                @foreach ($product['sizes'] as $size)
                    <label><input type="radio" name="variant_id" value="{{ $size }}" @checked($single || ($shoe && request()->query('size') === $size)) required>{{ $size }}</label>
                @endforeach
            </div>
            <p id="size-warning" role="alert"></p>
            <div class="piece-fields">
                <div>
                    <span id="piece-units">Cantidad</span>
                    <div class="piece-stepper" role="group" aria-labelledby="piece-units">
                        <button type="button" data-step="-1" aria-label="Quitar una unidad" disabled>−</button>
                        <input name="quantity" type="hidden" value="1">
                        <output data-count>1</output>
                        <button type="button" data-step="1" aria-label="Añadir una unidad">+</button>
                    </div>
                </div>
                <label>Enviar a
                    <select name="country" autocomplete="country" required>
                        @foreach ($destinations as $code => $country)
                            <option value="{{ $code }}" @selected($code === 'PA') @isset($country['first']) data-first="{{ $country['first'] }}" data-additional="{{ $country['additional'] }}" @endisset>{{ $country['name'] }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="piece-bill" aria-live="polite" aria-atomic="true">
                <div class="piece-line"><span>Subtotal</span><strong data-estimate-subtotal></strong></div>
                <div class="piece-line"><span>{{ $shippingLabel }}</span><strong data-estimate-shipping></strong></div>
                <div class="piece-line piece-total"><span>{{ $separate ? 'Total sin envío' : 'Total estimado' }}</span><strong data-estimate-total></strong></div>
            </div>
            @if ($separate)
                <p>El envío se cotiza y cobra por separado antes del despacho.</p>
            @endif
            <p>No incluye posibles impuestos de importación.</p>
            <div data-next-step>
                <button type="button" class="piece-button" aria-controls="address" aria-expanded="false">Ingresar mi dirección <x-merch-arrow /></button>
                <p>Pagarás con PayPal en el último paso.</p>
            </div>
            <div id="address" hidden>
                <h2>Tu dirección</h2>
                <div class="piece-address">
                    <label>Nombre<input name="firstName" autocomplete="given-name" maxlength="60" required></label>
                    <label>Apellido<input name="lastName" autocomplete="family-name" maxlength="60" required></label>
                    <label class="wide">Correo electrónico<input name="email" type="email" autocomplete="email" value="{{ auth()->user()?->email }}" maxlength="255" required></label>
                    <label class="wide">Teléfono de entrega<input name="phone" type="tel" autocomplete="tel" placeholder="+50760000000" pattern="\+[1-9][0-9]{6,14}" required><small>Incluye el código de país.</small></label>
                    <label class="wide">Dirección<input name="address1" autocomplete="address-line1" maxlength="200" required></label>
                    <label class="wide">Apartamento o local (opcional)<input name="address2" autocomplete="address-line2" maxlength="200"></label>
                    <label>Ciudad<input name="city" autocomplete="address-level2" maxlength="100" required></label>
                    <label>Provincia o estado<input name="province" autocomplete="address-level1" maxlength="100" required></label>
                    <label>Código postal<input name="zip" autocomplete="postal-code" maxlength="20" required></label>
                </div>
                <label class="piece-ack"><input name="shipping_acknowledged" type="checkbox" required> {{ app(\App\Services\Commerce\OfficialMerch::class)->shippingNote($product) }}</label>
                <button class="piece-button" type="submit">Confirmar total</button>
            </div>
        </fieldset>
    </form>
    @isset($base['measurements'])
        @include('merch.size-guide')
    @endisset
    <div data-quote-summary class="piece-bill" hidden>
        <h2>Total confirmado</h2>
        <div class="piece-line"><span>Subtotal</span><strong data-subtotal></strong></div>
        <div class="piece-line"><span>{{ $shippingLabel }}</span><strong data-shipping></strong></div>
        <div class="piece-line piece-total"><span>Pagar ahora</span><strong data-total></strong></div>
    </div>
    <p data-checkout-status role="status" tabindex="-1"></p>
    <div data-paypal-buttons></div>
    <a data-account-link class="piece-button" hidden>Ver mi pedido</a>
    <noscript>Activa JavaScript para confirmar tu dirección y pagar.</noscript>
</section>
@endsection

@extends('yoycol.layout')
@section('title', $product['title'])
@section('content')
<a href="{{ route('merch') }}" class="yoycol-back">← Back to merch</a>
<div class="yoycol-checkout" data-yoycol-checkout
    data-quote-field="manual_merch_quote_id"
    data-success-message="{{ $shipping['code'] === 'separate' ? 'Product payment confirmed. Our team will contact you to quote and collect shipping before dispatch.' : 'Payment confirmed. Our team will contact you about your delivery.' }}"
    data-quote-url="{{ route('manual-merch.quote', $product['source_id']) }}"
    data-create-url="{{ route('checkout.paypal.orders') }}"
    data-capture-url="{{ route('checkout.paypal') }}"
    data-cancel-url="{{ route('checkout.paypal.orders.cancel') }}"
    data-product-key="{{ $product['key'] }}"
    data-paypal-client="{{ config('services.paypal.client_id') }}">
    <section class="yoycol-product">
        @if ($product['image_url'])<img data-product-image src="{{ $product['image_url'] }}" alt="{{ $product['title'] }}">@endif
        <p class="yoycol-eyebrow">OFFICIAL MERCH · MADE TO ORDER</p>
        <h1>{{ $product['title'] }}</h1>
        <p>{{ 'Your order will be handled by the Reny Renteria team.' }}</p>
        <strong class="yoycol-price">${{ number_format($product['amount_cents'] / 100, 2) }} USD</strong>
        <p>{{ $shipping['description'] }}</p><p>Includes one month of Royal Pass.</p>
        <p>Our team handles preparation and delivery. Import duties and local import taxes, if applicable, are paid by the recipient.</p>
    </section>
    <section class="yoycol-panel" aria-label="Delivery and payment">
        <h2>Your delivery</h2>
        <form data-shipping-form>
            <fieldset>
                <div class="yoycol-fields">
                    <label class="yoycol-wide">Size
                        <select name="variant_id" required>
                            @foreach ($product['sizes'] as $size)
                                <option value="{{ $size }}">{{ $size }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Quantity<input name="quantity" type="number" min="1" max="10" value="1" required></label>
                    <label>Country<select name="country" autocomplete="country" required>
                        <option value="">Select country</option>
                        @foreach ($destinations as $code => $country)
                            <option value="{{ $code }}" @isset($country['first']) data-first="{{ $country['first'] }}" data-additional="{{ $country['additional'] }}" @endisset>{{ $country['name'] }}</option>
                        @endforeach
                    </select></label>
                    @if ($shipping['code'] === 'yoycol_standard')
                        <small class="yoycol-wide" data-standard-rates aria-live="polite">Select a country to see standard shipping rates.</small>
                    @endif
                    <label>First name<input name="firstName" autocomplete="given-name" maxlength="60" required></label>
                    <label>Last name<input name="lastName" autocomplete="family-name" maxlength="60" required></label>
                    <label class="yoycol-wide">Email<input name="email" type="email" autocomplete="email" value="{{ auth()->user()?->email }}" maxlength="255" required></label>
                    <label class="yoycol-wide">Delivery phone<input name="phone" type="tel" autocomplete="tel" placeholder="+50760000000" pattern="\+[1-9][0-9]{6,14}" required><small>Include country code. Used for delivery.</small></label>
                    <label class="yoycol-wide">Street address<input name="address1" autocomplete="address-line1" maxlength="200" required></label>
                    <label class="yoycol-wide">Apartment / suite (optional)<input name="address2" autocomplete="address-line2" maxlength="200"></label>
                    <label>City<input name="city" autocomplete="address-level2" maxlength="100" required></label>
                    <label>State / province<input name="province" autocomplete="address-level1" maxlength="100" required></label>
                    <label>Postal code<input name="zip" autocomplete="postal-code" maxlength="20" required></label>
                </div>
                <label class="yoycol-check"><input name="shipping_acknowledged" type="checkbox" required> {{ $shipping['description'] }}</label>
                <button class="yoycol-button" type="submit">Confirm total</button>
            </fieldset>
        </form>
        <div data-quote-summary hidden>
            <label hidden>Shipping<select data-shipping-level></select></label>
            <p data-shipping-estimate></p>
            <dl class="yoycol-totals"><div><dt>Products</dt><dd data-subtotal></dd></div><div><dt>Shipping</dt><dd data-shipping></dd></div><div><dt>Pay now</dt><dd data-total></dd></div></dl>
            <p>Pay securely with PayPal. We will save your size and delivery details with your order.</p>
        </div>
        <p data-checkout-status role="status" aria-live="polite"></p>
        <div data-paypal-buttons></div>
        <a data-account-link class="yoycol-button" hidden>View my order</a>
        <noscript>Enable JavaScript to confirm your delivery details and pay.</noscript>
    </section>
</div>
@endsection

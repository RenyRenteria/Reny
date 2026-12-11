@extends('admin.layout')
@section('title', 'Merch · Pedidos manuales')
@section('admin_section', 'store')
@section('content')
<div class="yoycol-admin">
    <h1>Merch · Pedidos manuales</h1>
    <p>Los cobros se hacen por PayPal. Atiende únicamente los pedidos con pago confirmado. La compra y el envío se gestionan manualmente.</p>
    @forelse ($orders as $order)
        @php($snapshot = $order->manualMerchCheckout->snapshot)
        @php($address = $snapshot['address'])
        <article class="yoycol-panel">
            <h2>{{ data_get($order->metadata, 'product.title') }}</h2>
            <p>Referencia: {{ $order->provider_order_id }}</p>
            <p>Pago: <strong>{{ $order->status }}</strong> · US${{ number_format($order->amount_cents / 100, 2) }}</p>
            @if ($order->status !== 'completed' || $order->refund_amount_cents > 0)
                <p role="alert">No despachar. Revisa el estado del pago o reembolso en PayPal.</p>
            @endif
            <p>Talla: {{ $snapshot['variant'] }} · Cantidad: {{ $snapshot['quantity'] }}</p>
            <p>Envío: {{ $snapshot['shipping']['code'] === 'separate' ? 'Pendiente de cotizar y cobrar por separado' : ($snapshot['shipping']['code'] === 'included' ? 'Incluido' : 'US$'.number_format($snapshot['shipping']['amount_cents'] / 100, 2)) }}</p>
            <p>{{ $address['firstName'] }} {{ $address['lastName'] }} · {{ $address['email'] }} · {{ $address['phone'] }}</p>
            <p>{{ $address['address1'] }} {{ $address['address2'] ?? '' }}<br>{{ $address['city'] }}, {{ $address['province'] }}, {{ $address['zip'] }} · {{ $address['country'] }}</p>
        </article>
    @empty<p>Aún no hay pedidos manuales.</p>@endforelse
    {{ $orders->links() }}
</div>
@endsection

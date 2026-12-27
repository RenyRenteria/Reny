@extends('admin.layout')
@section('title', 'Merch · Pedidos manuales')
@section('admin_section', 'store')
@section('head')
    @vite('resources/css/cms-manager.css')
@endsection
@section('content')
<section class="cms-manager merch-manager">
    <div class="mm-heading"><h1>Gestor de merch</h1></div>
    @include('admin.merch.tabs', ['tab' => 'orders'])
    <div class="mm-between mm-heading">
        <h2>Pedidos manuales</h2>
        <form class="mm-actions" method="get">
            <input type="search" name="q" aria-label="Buscar referencia" placeholder="Buscar referencia" maxlength="255" value="{{ request('q') }}">
            <select name="stage" aria-label="Próximo paso">
                <option value="">Todos los pasos</option>
                @foreach ($stages as $key => $label)<option value="{{ $key }}" @selected($key === request('stage'))>{{ $label }}</option>@endforeach
            </select>
            <button class="mm-btn">Filtrar</button>
            <a class="mm-link" href="{{ route('admin.manual-merch.orders') }}">Limpiar</a>
        </form>
    </div>
    <div class="mm-stack">
        @forelse ($orders as $order)
            @php
                $snapshot = $order->manualMerchCheckout->snapshot;
                $address = $snapshot['address'];
                $shipping = $snapshot['shipping'];
                $quote = $order->dispatchEvents->firstWhere('stage', 'verify');
                $stage = $order->stage;
                $paid = $order->status === 'completed' && ! $order->refund_amount_cents;
            @endphp
            <details class="mm-panel mm-order" @if ($orders->count() === 1) open @endif>
                <summary>
                    <span><b>{{ data_get($order->metadata, 'product.title') }}</b><small>{{ $order->provider_order_id }}</small></span>
                    <span>{{ $snapshot['variant'] }} × {{ $snapshot['quantity'] }}<small>{{ $address['country'] }}</small></span>
                    <span>US${{ number_format($order->amount_cents / 100, 2) }}<small>{{ $paid ? 'Pagado' : ($order->refund_amount_cents ? 'Con devolución' : 'Revisar pago') }}</small></span>
                    <b class="mm-status">{{ $stages[$stage] }}</b>
                </summary>
                <div class="mm-columns">
                    <div class="mm-stack">
                        <h3>Datos de compra</h3>
                        <p>{{ $order->manualMerchCheckout->product_code }} · Talla {{ $snapshot['variant'] }} · {{ $snapshot['quantity'] }} × US${{ number_format($snapshot['unit_price_cents'] / 100, 2) }}</p>
                        <p>Pago · {{ match ($order->status) { 'completed' => 'Completado', 'refunded' => 'Reembolsado', 'pending' => 'Pendiente', 'cancelled' => 'Cancelado', default => 'En revisión' } }} · {{ $order->provider_capture_id }}</p>
                        <p>Envío · {{ $shipping['code'] === 'separate' ? ($quote ? 'US$'.number_format($quote->shipping_cents / 100, 2).' por separado' : 'Pendiente de cotizar y cobrar por separado') : ($shipping['code'] === 'included' ? 'Incluido' : 'US$'.number_format($shipping['amount_cents'] / 100, 2)) }}</p>
                        <h3>Entrega</h3>
                        <p>{{ $address['firstName'] }} {{ $address['lastName'] }} · {{ $address['email'] }} · {{ $address['phone'] }}<br>
                            {{ $address['address1'] }} {{ $address['address2'] ?? '' }}<br>{{ $address['city'] }}, {{ $address['province'] }}, {{ $address['zip'] }} · {{ $address['country'] }}</p>
                    </div>
                    <div class="mm-stack">
                        <h3>Despacho</h3>
                        @foreach ($order->dispatchEvents as $event)
                            <div>{{ $stages[$event->stage] }}
                                @if ($event->reference) · {{ $event->stage === 'sent' ? 'Guía' : 'Comprobante de envío' }} {{ $event->reference }} @endif
                                <small>{{ $event->operator?->name ?? 'Administrador' }} · {{ $event->created_at->format('d/m/Y H:i') }}</small>
                            </div>
                        @endforeach
                        @if ($stage === 'blocked')
                            <p role="alert">No despachar. Revisa el estado del pago o reembolso en PayPal.</p>
                        @elseif ($stage !== 'delivered')
                            <form method="post" action="{{ route('admin.merch.advance', $order) }}" class="mm-stack">
                                @csrf
                                <input type="hidden" name="from" value="{{ $stage }}">
                                <input type="hidden" name="q" value="{{ $order->provider_order_id }}">
                                @if ($stage === 'shipping')
                                    <label>Importe del envío en USD<input type="number" name="amount" required min="0.01" max="10000" step="0.01"></label>
                                    <small>Registra el importe sin efectuar un cobro.</small>
                                @elseif ($stage === 'verify')
                                    <label>Referencia del comprobante<input name="reference" required minlength="3" maxlength="120"></label>
                                    <label class="mm-check"><input type="checkbox" name="verified" required value="1"> Verifiqué el pago del envío por separado</label>
                                @elseif ($stage === 'preparing')
                                    <label>Número de guía<input name="reference" required minlength="3" maxlength="120"></label>
                                @endif
                                <button class="mm-btn primary">{{ match ($stage) {
                                    'shipping' => 'Guardar cotización', 'verify' => 'Confirmar pago del envío',
                                    'ready' => 'Iniciar preparación', 'preparing' => 'Marcar enviado', 'sent' => 'Marcar entregado'
                                } }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </details>
        @empty
            <p class="mm-panel">{{ request()->hasAny(['q', 'stage']) ? 'Sin coincidencias.' : 'Aún no hay pedidos manuales.' }}</p>
        @endforelse
        {{ $orders->links() }}
    </div>
</section>
@endsection

@if (session('refund_status'))
    <p role="status">{{ session('refund_status') }}</p>
@endif
@if ($errors->any())
    <p role="alert">{{ $errors->first() }}</p>
@endif
@foreach ($refundReviews as $review)
    <form method="POST" action="{{ route('admin.refunds.assign', $review) }}" class="stats-filter" data-refund-review>
        @csrf
        <fieldset>
            <legend>Reembolso por asignar · {{ $money($review->amount_cents, $review->currency) }}</legend>
            <p>PayPal {{ $review->provider_refund_id }} · Captura {{ $review->provider_capture_id }}</p>
            <p>Las entradas de esta compra quedan en espera hasta que se asignen todos los reembolsos. Distribuye el importe ya devuelto. Esta acción no envía dinero.</p>
            @foreach ($review->orders as $order)
                @php($balance = $order->amount_cents - $order->refund_amount_cents)
                @if ($balance > 0)
                    <label>
                        Pedido #{{ $order->id }} · {{ data_get($order->metadata, 'product.title', $order->product_key) }}
                        @if ($ticket = $order->ticket)
                            · Entrada #{{ $ticket->id }} (…{{ $ticket->ticket_code_preview }})
                            @if ($ticket->checked_in_at) · Ya ingresó. El cupo sigue ocupado. @endif
                        @endif
                        · Saldo {{ $money($balance, $order->currency) }}
                        <input type="number" inputmode="decimal" min="0" max="{{ number_format($balance / 100, 2, '.', '') }}" step="0.01" name="amounts[{{ $order->id }}]" placeholder="0.00">
                    </label>
                @endif
            @endforeach
            <button type="submit" class="admin-button">Asignar reembolso</button>
        </fieldset>
    </form>
@endforeach

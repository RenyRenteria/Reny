<?php

namespace App\Services\Commerce;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MerchDispatch
{
    public const STAGES = [
        'shipping' => 'Cotizar envío', 'verify' => 'Confirmar envío', 'ready' => 'Por preparar',
        'preparing' => 'En preparación', 'sent' => 'Enviado', 'delivered' => 'Entregado', 'blocked' => 'No despachar',
    ];

    private const NEXT = [
        'shipping' => 'verify', 'verify' => 'ready', 'ready' => 'preparing',
        'preparing' => 'sent', 'sent' => 'delivered',
    ];

    public static function orders(): Builder
    {
        // Compute the next task before pagination, without decrypting every delivery address.
        $mode = DB::connection()->getQueryGrammar()->wrap('orders.metadata->merch->shipping_mode');
        $rows = Order::whereHas('manualMerchCheckout')->select('orders.*')->selectRaw("
            case
                when status <> 'completed' or provider <> 'paypal' or nullif(trim(provider_capture_id), '') is null
                    or coalesce(refund_amount_cents, 0) > 0 or refunded_at is not null
                    or exists (select 1 from paypal_refund_reviews as r
                        where r.provider_capture_id = orders.provider_capture_id and r.assigned_at is null)
                    then 'blocked'
                else coalesce(
                    (select stage from merch_dispatch_events as e where e.order_id = orders.id order by e.id desc limit 1),
                    case when $mode = 'separate' then 'shipping' else 'ready' end
                )
            end as stage");

        return Order::query()->fromSub($rows, 'orders');
    }

    public static function advance(int $orderId, User $actor, array $data): void
    {
        DB::transaction(function () use ($orderId, $actor, $data) {
            // Refund assignment and payment reconciliation take this same order lock first.
            Order::whereKey($orderId)->lockForUpdate()->firstOrFail();
            $order = self::orders()->findOrFail($orderId);
            $stage = $order->stage;
            if (! isset(self::NEXT[$stage]) || $data['from'] !== $stage) {
                throw ValidationException::withMessages(['from' => 'El pedido cambió o está bloqueado. Revisa el pago y el despacho.']);
            }
            $quote = $order->manualMerchCheckout;
            $shipping = $quote->snapshot['shipping']['code'] ?? null;
            if (! in_array($shipping, ['separate', 'fixed', 'included', 'yoycol_standard'], true)
                || $order->amount_cents != $quote->amount_cents || ! filled($order->provider_capture_id)
                || $shipping !== data_get($order->metadata, 'merch.shipping_mode')
                || ($shipping === 'separate' && ! in_array($stage, ['shipping', 'verify'], true)
                    && ! $order->dispatchEvents()->where('stage', 'ready')->whereNotNull('reference')->exists())) {
                throw ValidationException::withMessages(['shipping' => 'Revisa el pago y el envío antes de avanzar.']);
            }
            $order->dispatchEvents()->create([
                'operator_id' => $actor->id, 'stage' => self::NEXT[$stage],
                'shipping_cents' => $stage === 'shipping' ? PaypalRefundService::cents($data['amount']) : null,
                'reference' => in_array($stage, ['verify', 'preparing'], true) ? $data['reference'] : null,
            ]);
        });
    }
}

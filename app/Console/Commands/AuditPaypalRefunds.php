<?php

namespace App\Console\Commands;

use App\Models\EditorialContent;
use App\Models\Order;
use App\Models\PaypalRefundReview;
use App\Models\User;
use App\Services\Commerce\TicketInventory;
use Illuminate\Console\Command;

class AuditPaypalRefunds extends Command
{
    protected $signature = 'commerce:audit-refunds';

    protected $description = 'Read-only review of refund amounts, ticket inventory and paid Royal access';

    public function handle(TicketInventory $inventory): int
    {
        $issues = 0;
        foreach (PaypalRefundReview::whereNull('assigned_at')->lazyById() as $review) {
            $this->warn("Reembolso #{$review->id} pendiente de asignación.");
            $issues++;
        }

        $orders = Order::where('provider', 'paypal')->with('ticket')->withSum('refunds', 'amount_cents')
            ->where(fn ($query) => $query->where('status', 'refunded')->orWhere('refund_amount_cents', '>', 0)->orWhereHas('refunds'));
        foreach ($orders->lazyById() as $order) {
            $total = (int) $order->refunds_sum_amount_cents;
            $full = $total >= $order->amount_cents;
            if ($total !== (int) $order->refund_amount_cents || $total > $order->amount_cents
                || ($order->status === 'refunded') !== $full) {
                $this->warn("Pedido #{$order->id} con diferencia de saldo o aforo.");
                $issues++;
            }
            if ($order->ticket && ($full !== ($order->ticket->status === 'refunded')
                || ($order->status === 'refunded' && in_array($order->ticket->status, ['reserved', 'confirmed', 'checked_in'], true)))) {
                $this->warn("Pedido #{$order->id} con estado de entrada inconsistente.");
                $issues++;
            }
        }

        foreach (EditorialContent::where('metadata->inventory_tracking', 'orders')->whereNotNull('purchase_key')->lazyById() as $event) {
            $used = $inventory->used($event);
            $capacity = (int) data_get($event->metadata, 'inventory', 0);
            if ($used > $capacity) {
                $this->warn("Evento #{$event->id} con aforo excedido: {$used} de {$capacity} cupos comprometidos.");
                $issues++;
            }
        }

        $buyers = User::whereHas('orders', fn ($query) => $query->where('provider', 'paypal')
            ->where(fn ($query) => $query->where('status', 'refunded')->orWhere('refund_amount_cents', '>', 0)));
        foreach ($buyers->lazyById() as $buyer) {
            $end = null;
            $grants = $buyer->orders()->where('grants_royal_month', true)->where('status', 'completed')
                ->orderByRaw('COALESCE(completed_at, created_at)')->orderBy('id')->get();
            foreach ($grants as $grant) {
                $date = $grant->completed_at ?? $grant->created_at;
                $end = ($end?->gt($date) ? $end : $date)->copy()->addMonth();
            }
            if ($end?->isFuture() && (! $buyer->hasRoyalAccess() || $buyer->royal_ends_at->lt($end))) {
                $this->warn("Cuenta #{$buyer->id} con meses pagados sin acceso completo.");
                $issues++;
            }
        }
        $this->info("Diferencias o pendientes encontrados: {$issues}.");

        return $issues ? self::FAILURE : self::SUCCESS;
    }
}

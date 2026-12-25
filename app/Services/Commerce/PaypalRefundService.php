<?php

namespace App\Services\Commerce;

use App\Models\Order;
use App\Models\OrderRefund;
use App\Models\PaypalRefundReview;
use App\Models\User;
use App\Services\RoyalPassService;
use App\Services\UserHubPurchaseSync;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PaypalRefundService
{
    public function __construct(
        private RoyalPassService $passes,
        private UserHubPurchaseSync $purchases,
    ) {}

    public static function cents(string $value): int
    {
        [$units, $fraction] = array_pad(explode('.', $value), 2, '');

        return (int) $units * 100 + (int) str_pad($fraction, 2, '0');
    }

    public function receive(?string $capture, ?string $orderRef, ?string $custom, string $refundId, int $amount, string $currency): array
    {
        return DB::transaction(function () use ($capture, $orderRef, $custom, $refundId, $amount, $currency) {
            $orders = $this->lockOrders($capture, $orderRef);
            $capture = $orders->first()->provider_capture_id;
            $ledger = OrderRefund::whereIn('order_id', $orders->modelKeys())->lockForUpdate()->get();
            $pending = $capture ? PaypalRefundReview::where('provider_capture_id', $capture)
                ->whereNull('assigned_at')->orderBy('id')->lockForUpdate()->get() : collect();

            $result = fn (int $count, string $status = 'refunded') => [
                'status' => $status,
                'refunded_orders' => $count,
                'royal_status' => $orders->first()->user()->first()?->accessState()->value,
            ];
            if ($ledger->containsStrict('provider_refund_id', $refundId)) {
                return $result(0);
            }
            if ($pending->containsStrict('provider_refund_id', $refundId)) {
                return $result(0, 'pending_assignment');
            }

            $balances = $this->balances($orders, $ledger, $currency);
            $available = $balances->sum() - $pending->sum('amount_cents');
            abort_unless($amount > 0 && $amount <= $available, 422);

            // A capture alone cannot identify which of several tickets to cancel.
            $line = $custom ? $orders->firstWhere('provider_order_id', '===', $custom) : null;
            abort_if($line && $amount > $balances->get($line->id, 0), 422);
            if ($pending->isNotEmpty() && $amount === $available) {
                // The whole capture is covered. Reserve an explicit line before
                // allocating previous refunds so it cannot be spent twice.
                $remaining = $balances->all();
                if ($line) {
                    $remaining[$line->id] -= $amount;
                }
                $remaining = $this->assignPending($orders, $pending, $remaining, $currency);
                $allocation = $line ? [$line->id => $amount] : $remaining;
            } elseif ($line) {
                $allocation = [$line->id => $amount];
            } elseif ($amount === $balances->sum()) {
                $allocation = $balances->all();
            } elseif ($balances->count() === 1) {
                $allocation = [$balances->keys()->first() => $amount];
            } else {
                abort_unless(filled($capture), 422);
                $review = PaypalRefundReview::create([
                    'provider_capture_id' => $capture,
                    'provider_refund_id' => $refundId,
                    'amount_cents' => $amount,
                    'currency' => $currency,
                    'refunded_at' => now(),
                ]);
                DB::afterCommit(fn () => Log::warning('PayPal refund needs assignment before admission.', ['review_id' => $review->id]));

                return $result(0, 'pending_assignment');
            }

            $this->apply($orders, $allocation, $refundId, now());

            return $result($amount === $available ? $balances->count() : count($allocation));
        }, 3);
    }

    /**
     * Apply unassigned amounts in receipt order, keeping each refund ID and date.
     *
     * @param  array<int, int>  $remaining
     * @return array<int, int>
     */
    private function assignPending(Collection $orders, Collection $pending, array $remaining, string $currency): array
    {
        foreach ($pending as $review) {
            abort_if($review->currency !== $currency || $review->amount_cents <= 0, 409);
            $left = $review->amount_cents;
            $allocation = [];
            foreach ($remaining as $id => $balance) {
                if ($balance > 0) {
                    $allocation[$id] = min($left, $balance);
                    $remaining[$id] -= $allocation[$id];
                    $left -= $allocation[$id];
                }
                if ($left === 0) {
                    break;
                }
            }
            abort_if($left !== 0, 409);
            $this->apply($orders, $allocation, $review->provider_refund_id, $review->refunded_at);
            $review->update(['assigned_at' => now()]);
        }

        return array_filter($remaining);
    }

    public function assign(PaypalRefundReview $review, User $actor, array $amounts): void
    {
        DB::transaction(function () use ($review, $actor, $amounts) {
            $orders = $this->lockOrders($review->provider_capture_id, null);
            $review = PaypalRefundReview::lockForUpdate()->findOrFail($review->id);
            abort_if($review->assigned_at, 409);
            $ledger = OrderRefund::whereIn('order_id', $orders->modelKeys())->lockForUpdate()->get();
            $balances = $this->balances($orders, $ledger, $review->currency);
            $allocation = collect($amounts)->filter(fn ($value) => filled($value))
                ->map(fn ($value) => self::cents($value))->filter();
            if ($allocation->sum() !== $review->amount_cents
                || $allocation->contains(fn ($amount, $id) => $amount > $balances->get($id, 0))) {
                throw ValidationException::withMessages(['amounts' => 'Revisa el total y el saldo de cada pedido.']);
            }

            $this->apply($orders, $allocation->all(), $review->provider_refund_id, $review->refunded_at);
            $review->update(['assigned_by' => $actor->id, 'assigned_at' => now()]);
        }, 3);
    }

    private function lockOrders(?string $capture, ?string $orderRef): Collection
    {
        $query = Order::where('provider', 'paypal')->orderBy('id')->lockForUpdate();
        if ($capture) {
            $orders = $query->where('provider_capture_id', $capture)->get();
        } else {
            $prefix = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $orderRef);
            $orders = $query->where(fn ($query) => $query->where('provider_order_id', $orderRef)
                ->orWhereRaw("provider_order_id LIKE ? ESCAPE '!'", [$prefix.'-%']))->get();
            abort_if($orders->pluck('provider_capture_id')->uniqueStrict()->count() > 1, 422);
            // Even an exact per-line reference must lock the whole capture.
            if ($id = $orders->first()?->provider_capture_id) {
                return $this->lockOrders($id, null);
            }
        }
        abort_if($orders->isEmpty(), 404);
        abort_if($orders->pluck('user_id')->uniqueStrict()->count() !== 1, 422);

        return $orders;
    }

    private function balances(Collection $orders, Collection $ledger, string $currency): Collection
    {
        $totals = $ledger->groupBy('order_id')->map->sum('amount_cents');

        return $orders->mapWithKeys(function (Order $order) use ($totals, $currency) {
            $paidBack = (int) $totals->get($order->id, 0);
            abort_unless($order->currency === $currency && in_array($order->status, ['completed', 'refunded', 'payment_review'], true), 422);
            abort_if($paidBack !== (int) $order->refund_amount_cents || $paidBack > $order->amount_cents, 409);

            return [$order->id => $order->amount_cents - $paidBack];
        })->filter();
    }

    private function apply(Collection $orders, array $allocation, string $refundId, \DateTimeInterface $at): void
    {
        foreach ($orders as $order) {
            if (! isset($allocation[$order->id])) {
                continue;
            }
            $amount = $allocation[$order->id];
            $order->refunds()->create([
                'provider_refund_id' => $refundId,
                'amount_cents' => $amount,
                'currency' => $order->currency,
                'refunded_at' => $at,
            ]);
            $order->refund_amount_cents = (int) $order->refund_amount_cents + $amount;
            $order->refunded_at = $order->refunded_at?->min($at) ?? $at;
            if ($order->refund_amount_cents < $order->amount_cents) {
                $order->save();

                continue;
            }
            $this->passes->revokeGrant($order);
            $this->purchases->recordRefund($order);
        }
    }
}

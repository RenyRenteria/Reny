<?php

namespace App\Services\Commerce;

use App\Models\Order;
use App\Services\PayPalService;
use App\Services\RoyalPassService;
use App\Services\UserHubPurchaseSync;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ManualMerchPaymentRecovery
{
    public function recover(Order $order): void
    {
        $reference = data_get($order->metadata, 'checkout.paypal_order_id');
        if ($order->provider !== 'paypal' || ! is_string($reference) || ! $order->manualMerchCheckout
            || ! data_get($order->metadata, 'checkout.capture_started')
            || ! in_array($order->status, ['pending', 'payment_review'], true)) {
            return;
        }
        try {
            // Only read PayPal's confirmation. Recovery never charges the buyer again.
            $capture = app(PayPalService::class)->confirmedOrder($reference, $order->amount_cents, $order->currency);
            if (! $capture || $capture['order_id'] !== $reference) {
                return;
            }
            DB::transaction(function () use ($order, $capture): void {
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if (! in_array($order->status, ['pending', 'payment_review'], true) || $order->refund_amount_cents > 0
                    || $order->refunds()->exists()
                    || Order::where('provider_capture_id', $capture['capture_id'])->where('id', '!=', $order->id)->exists()) {
                    return;
                }
                $order->update(['status' => 'completed', 'completed_at' => now(), 'provider_capture_id' => $capture['capture_id']]);
                $user = $order->user()->lockForUpdate()->firstOrFail();
                $royalPass = app(RoyalPassService::class);
                $royalPass->log($user, 'purchase', 'order', $order->provider_order_id, [
                    'product_key' => $order->product_key, 'provider' => 'paypal', 'paypal_capture_id' => $capture['capture_id'],
                ]);
                if (! $order->royal_granted_until) {
                    $royalPass->grantMonth($user, $order);
                }
                app(UserHubPurchaseSync::class)->recordCompletedOrder($user, $order, $capture);
            });
        } catch (Throwable $exception) {
            Log::warning('Manual merch payment confirmation is pending.', ['order_id' => $order->id, 'exception' => $exception::class]);
        }
    }
}

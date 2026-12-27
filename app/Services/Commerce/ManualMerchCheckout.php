<?php

namespace App\Services\Commerce;

use App\Models\ManualMerchCheckout as Checkout;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManualMerchCheckout
{
    public function available(?array $piece = null): bool
    {
        return ($piece['state'] ?? 'sale') === 'sale'
            && config('manual_merch.enabled')
            && filled(config('services.paypal.client_id'))
            && filled(config('services.paypal.client_secret'))
            && $this->shipping($piece) !== null
            && ($piece === null || $this->destinations($piece) !== []);
    }

    public function shipping(?array $piece = null): ?array
    {
        $mode = config('manual_merch.shipping_mode');
        // Only Dragon Wing uses a separate shipping invoice in the standard catalog.
        // Missing rates on any other item must still close its checkout.
        $code = $piece['code'] ?? $piece['source_id'] ?? null;
        if ($mode === 'yoycol_standard' && $code === 'DRAGON-WING') {
            $mode = 'separate';
        }
        $cents = config('manual_merch.shipping_cents');

        return match ($mode) {
            'yoycol_standard' => ['code' => $mode, 'name' => 'Standard shipping',
                'description' => 'Standard shipping is added to your PayPal total based on the item, destination and quantity.'],
            'included' => ['code' => $mode, 'name' => 'Shipping included', 'amount_cents' => 0,
                'description' => 'Shipping is included in the product price.'],
            'separate' => ['code' => $mode, 'name' => 'Shipping paid separately', 'amount_cents' => 0,
                'description' => 'Today you pay for the product only. We will contact you to quote and collect shipping before dispatch. Shipping is not included.'],
            'fixed' => filter_var($cents, FILTER_VALIDATE_INT) !== false && $cents > 0 && $cents <= 100000
                ? ['code' => $mode, 'name' => 'Shipping', 'amount_cents' => (int) $cents,
                    'description' => 'Flat shipping charge per order.'] : null,
            default => null,
        };
    }

    public function destinations(array $piece): array
    {
        $countries = config('yoycol.countries');
        if (($this->shipping($piece)['code'] ?? null) !== 'yoycol_standard') {
            return $countries;
        }

        $rates = config('yoycol_standard')[$piece['yoycol_base_code'] ?? ''] ?? [];
        $destinations = [];
        foreach ($countries as $code => $country) {
            $rate = $rates[$country['region']] ?? null;
            if (is_int($rate[0] ?? null) && $rate[0] > 0 && is_int($rate[1] ?? null) && $rate[1] > 0) {
                $destinations[$code] = [...$country, 'first' => $rate[0], 'additional' => $rate[1]];
            }
        }

        return $destinations;
    }

    private function shippingFor(array $product, string $country, int $quantity): array
    {
        $shipping = $this->shipping($product);
        $destination = $this->destinations($product)[$country] ?? null;
        if (! $destination || ! $shipping) {
            throw ValidationException::withMessages(['address.country' => 'Shipping is unavailable for this destination.']);
        }
        if ($shipping['code'] === 'yoycol_standard') {
            $shipping['amount_cents'] = $destination['first'] + ($quantity - 1) * $destination['additional'];
            $shipping['description'] = 'Standard shipping to '.$destination['name'];
        }

        return $shipping;
    }

    public function quote(Request $request, string $code): array
    {
        $product = app(OfficialMerch::class)->manualProduct($code);
        abort_unless($product, 404);
        $data = $request->validate([
            'flow_id' => ['required_with:revision', 'uuid'],
            'revision' => ['required_with:flow_id', 'integer', 'min:1'],
            'variant_id' => ['required', Rule::in($product['sizes'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:10'],
            'shipping_acknowledged' => ['accepted'],
            'address' => ['required', 'array'],
            'address.firstName' => ['required', 'string', 'max:60'],
            'address.lastName' => ['required', 'string', 'max:60'],
            'address.email' => ['required', 'email', 'max:255'],
            'address.phone' => ['required', 'string', 'regex:/^\+[1-9][0-9]{6,14}$/'],
            'address.country' => ['required', 'string', Rule::in(array_keys(config('yoycol.countries')))],
            'address.province' => ['required', 'string', 'max:100'],
            'address.city' => ['required', 'string', 'max:100'],
            'address.address1' => ['required', 'string', 'max:200'],
            'address.address2' => ['nullable', 'string', 'max:200'],
            'address.zip' => ['required', 'string', 'max:20'],
        ]);
        $shipping = $this->shippingFor($product, $data['address']['country'], (int) $data['quantity']);
        $subtotal = $product['amount_cents'] * (int) $data['quantity'];
        $key = $this->flowKey($request, $code, $data['flow_id'] ?? 'default');
        $revision = $data['revision'] ?? (Cache::get($key)['revision'] ?? 0) + 1;
        $this->assertNewRevision($key, $revision);

        $quote = Checkout::create([
            'id' => (string) Str::uuid(), 'product_code' => $code,
            'session_hash' => $this->sessionHash($request),
            'amount_cents' => $subtotal + $shipping['amount_cents'],
            'expires_at' => now()->addMinutes(config('manual_merch.quote_minutes')),
            'snapshot' => [
                'product_name' => $product['title'], 'base' => $product['yoycol_base_code'],
                'flow_id' => $data['flow_id'] ?? 'default',
                'address' => $data['address'], 'variant' => $data['variant_id'],
                'quantity' => (int) $data['quantity'], 'unit_price_cents' => $product['amount_cents'],
                'subtotal_cents' => $subtotal, 'shipping' => $shipping,
            ],
        ]);

        Cache::put($key, ['revision' => $revision, 'id' => $quote->id], $quote->expires_at);

        return ['quote_id' => $quote->id, 'expires_at' => $quote->expires_at->toIso8601String(),
            'subtotal_cents' => $subtotal, 'shipping_cents' => $shipping['amount_cents'],
            'shipping_label' => $shipping['code'] === 'separate' ? 'Quoted and paid separately' : null,
            'amount_cents' => $quote->amount_cents, 'currency' => 'USD',
            'shipping_level' => $shipping['code'], 'levels' => [$shipping]];
    }

    // The two write routes use Laravel's session lock. Keep only the latest
    // revision for each form, including edits sent before a quote returns.
    public function invalidate(Request $request, string $code): void
    {
        $data = $request->validate([
            'flow_id' => ['required', 'uuid'],
            'revision' => ['required', 'integer', 'min:1'],
        ]);
        $key = $this->flowKey($request, $code, $data['flow_id']);
        $this->assertNewRevision($key, $data['revision']);
        Cache::put($key, ['revision' => $data['revision'], 'id' => null], now()->addMinutes(config('manual_merch.quote_minutes')));
    }

    private function flowKey(Request $request, string $code, string $flow): string
    {
        return 'merch:'.hash('sha256', $this->sessionHash($request).'|'.$code.'|'.$flow);
    }

    private function assertNewRevision(string $key, int $revision): void
    {
        if ($revision <= (Cache::get($key)['revision'] ?? 0)) {
            throw ValidationException::withMessages(['shipping' => 'La cotización cambió. Confirma el total otra vez.']);
        }
    }

    // Called within the transaction creating the order, so each quote is consumed once.
    public function prepare(Request $request, Collection $products, array $validated, bool $paypal): Collection
    {
        if (! $products->contains(fn (array $p): bool => $p['source_type'] === 'manual_merch')) {
            return $products;
        }
        if (! $paypal || $products->count() !== 1) {
            throw ValidationException::withMessages(['product_keys' => 'Please buy this merch item separately using PayPal.']);
        }
        $product = (new OfficialMerch(MerchCatalog::published(lock: true)))->manualProduct($products->first()['source_id']);
        $quote = Checkout::whereKey($validated['manual_merch_quote_id'] ?? '')->lockForUpdate()->first();
        if (! $product || ! $quote || $quote->product_code !== $product['source_id']
            || $quote->consumed_at || $quote->expires_at->isPast()
            || ! hash_equals($quote->session_hash, $this->sessionHash($request))) {
            throw ValidationException::withMessages(['shipping' => 'Please confirm your delivery details again before paying.']);
        }
        $snapshot = $quote->snapshot;
        $key = $this->flowKey($request, $quote->product_code, $snapshot['flow_id'] ?? 'default');
        if ((Cache::get($key)['id'] ?? null) !== $quote->id) {
            throw ValidationException::withMessages(['shipping' => 'La cotización cambió. Confirma el total otra vez.']);
        }
        if (($snapshot['product_name'] ?? $product['title']) !== $product['title']
            || ($snapshot['base'] ?? null) !== $product['yoycol_base_code']
            || $snapshot['unit_price_cents'] !== $product['amount_cents']
            || ! in_array($snapshot['variant'], $product['sizes'], true)
            || $snapshot['shipping'] !== $this->shippingFor($product, $snapshot['address']['country'], $snapshot['quantity'])) {
            throw ValidationException::withMessages(['shipping' => 'This product changed. Please confirm your total again.']);
        }
        $quote->update(['consumed_at' => now()]);

        return collect([[...$product, 'amount_cents' => $quote->amount_cents,
            'manual_merch' => $snapshot, 'manual_merch_quote_id' => $quote->id]]);
    }

    public function attach(Order $order, array $product): void
    {
        if (isset($product['manual_merch_quote_id'])) {
            Checkout::whereKey($product['manual_merch_quote_id'])->update(['order_id' => $order->id]);
        }
    }

    public function paypalDelivery(Collection $orders): ?array
    {
        $quote = $orders->count() === 1 ? $orders->first()->manualMerchCheckout : null;
        if (! $quote) {
            return null;
        }
        $snapshot = $quote->snapshot;
        $address = $snapshot['address'];

        return ['amount_cents' => $snapshot['shipping']['amount_cents'], 'shipping' => [
            'name' => ['full_name' => $address['firstName'].' '.$address['lastName']],
            'address' => array_filter([
                'address_line_1' => $address['address1'], 'address_line_2' => $address['address2'] ?? null,
                'admin_area_1' => $address['province'], 'admin_area_2' => $address['city'],
                'postal_code' => $address['zip'], 'country_code' => $address['country'],
            ], fn ($value): bool => filled($value)),
        ]];
    }

    public function beginCapture(Collection $orders): void
    {
        $ids = $orders->filter(fn (Order $order): bool => str_starts_with($order->product_key, 'merch-'))->pluck('id');
        DB::transaction(function () use ($ids): void {
            foreach (Order::whereKey($ids)->orderBy('id')->lockForUpdate()->get() as $order) {
                if ($order->status !== 'pending' || data_get($order->metadata, 'checkout.capture_started')) {
                    throw ValidationException::withMessages(['paypal_order_id' => 'Payment confirmation is pending. Do not pay again.']);
                }
                $metadata = $order->metadata;
                $metadata['checkout']['capture_started'] = true;
                $order->update(['metadata' => $metadata]);
            }
        });
    }

    private function sessionHash(Request $request): string
    {
        $token = $request->session()->get('manual_merch.quote_token');
        if (! is_string($token)) {
            $token = Str::random(64);
            $request->session()->put('manual_merch.quote_token', $token);
        }

        return hash('sha256', $token);
    }
}

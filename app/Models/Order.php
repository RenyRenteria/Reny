<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'provider',
    'provider_order_id',
    'provider_capture_id',
    'product_key',
    'amount_cents',
    'currency',
    'status',
    'completed_at',
    'grants_royal_month',
    'royal_granted_until',
    'refunded_at',
    'refund_amount_cents',
    'metadata',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'grants_royal_month' => 'boolean',
            'royal_granted_until' => 'datetime',
            'refunded_at' => 'datetime',
            'refund_amount_cents' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }

    public function yoycolFulfillment(): HasOne
    {
        return $this->hasOne(YoycolFulfillment::class);
    }

    public function manualMerchCheckout(): HasOne
    {
        return $this->hasOne(ManualMerchCheckout::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dispatchEvents(): HasMany
    {
        return $this->hasMany(MerchDispatchEvent::class)->orderBy('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(OrderRefund::class);
    }
}

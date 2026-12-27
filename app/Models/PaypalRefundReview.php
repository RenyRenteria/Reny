<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['provider_capture_id', 'provider_refund_id', 'amount_cents', 'currency', 'refunded_at', 'assigned_by', 'assigned_at'])]
class PaypalRefundReview extends Model
{
    protected function casts(): array
    {
        return ['refunded_at' => 'datetime', 'assigned_at' => 'datetime', 'amount_cents' => 'integer'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'provider_capture_id', 'provider_capture_id')
            ->where('provider', 'paypal')->orderBy('orders.id');
    }
}

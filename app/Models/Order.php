<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['reference', 'idempotency_key', 'created_by', 'type', 'status', 'payment_method', 'payment_status', 'payment_reference', 'customer_name', 'customer_phone', 'delivery_address', 'subtotal_cents', 'discount_cents', 'delivery_fee_cents', 'total_cents', 'notes', 'cancelled_at', 'cancelled_by'])]
class Order extends Model
{
    protected function casts(): array
    {
        return ['cancelled_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

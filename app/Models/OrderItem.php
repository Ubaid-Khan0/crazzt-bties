<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['order_id', 'product_id', 'product_name', 'sku', 'unit_price_cents', 'quantity', 'line_total_cents'])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'company', 'package_size', 'stock_quantity', 'low_stock_threshold', 'is_active'])]
class InventoryItem extends Model
{
    public const BOTTLE_COMPANIES = ['Cola Next', 'Fizz Up', 'Fanta'];

    public const BOTTLE_SIZES = ['340ml', '500ml', '1L', '1.5L', '2.25L'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }
}

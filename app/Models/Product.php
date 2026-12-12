<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'category', 'sku', 'price_cents', 'stock_quantity', 'low_stock_threshold', 'track_stock', 'is_active'])]
class Product extends Model
{
    public const CATEGORIES = [
        'Pizza',
        'Burgers',
        'Shawarma',
        'Samosas & Rolls',
        'Fries',
        'Cold Drinks',
        'Frozen Items',
        'Other',
        'Extras',
    ];

    protected function casts(): array
    {
        return ['track_stock' => 'boolean', 'is_active' => 'boolean'];
    }

    public function subcategory(): string
    {
        if ($this->category === 'Cold Drinks') {
            return preg_replace('/\s+(?:340ml|500ml|1L|1\.5L|2\.25L)$/i', '', $this->name) ?? $this->name;
        }

        return preg_replace('/\s+\((?:Small|Medium|Large|Dozen|Half Dozen)\)$/i', '', $this->name) ?? $this->name;
    }

    public function variantLabel(): string
    {
        if ($this->category === 'Cold Drinks') {
            preg_match('/(340ml|500ml|1L|1\.5L|2\.25L)$/i', $this->name, $matches);

            return $matches[1] ?? $this->name;
        }

        preg_match('/\(([^)]+)\)$/', $this->name, $matches);

        return $matches[1] ?? $this->name;
    }
}

<?php

use App\Models\InventoryItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        foreach (InventoryItem::BOTTLE_COMPANIES as $company) {
            foreach (InventoryItem::BOTTLE_SIZES as $size) {
                $name = "{$company} {$size}";
                DB::table('products')->updateOrInsert(['sku' => 'DRINK-'.Str::upper(Str::slug($name, '-'))], [
                    'name' => $name,
                    'category' => 'Cold Drinks',
                    'price_cents' => 0,
                    'stock_quantity' => 0,
                    'low_stock_threshold' => 0,
                    'track_stock' => false,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('products')->where('sku', 'like', 'DRINK-%')->delete();
    }
};

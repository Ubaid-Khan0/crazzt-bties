<?php

use App\Models\InventoryItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->string('company', 64)->nullable()->after('name')->index();
            $table->string('package_size', 16)->nullable()->after('company');
            $table->unique(['company', 'package_size']);
        });

        $genericBottles = DB::table('inventory_items')->where('name', 'Bottles')->first();

        if ($genericBottles && $genericBottles->stock_quantity === 0) {
            DB::table('inventory_items')->where('id', $genericBottles->id)->update(['is_active' => false]);
        } elseif ($genericBottles) {
            DB::table('inventory_items')->where('id', $genericBottles->id)->update(['name' => 'Bottles (Uncategorized)']);
        }

        foreach (InventoryItem::BOTTLE_COMPANIES as $company) {
            foreach (InventoryItem::BOTTLE_SIZES as $size) {
                DB::table('inventory_items')->insert([
                    'name' => "{$company} {$size}",
                    'company' => $company,
                    'package_size' => $size,
                    'stock_quantity' => 0,
                    'low_stock_threshold' => 5,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('inventory_items')->whereNotNull('company')->delete();
        DB::table('inventory_items')->where('name', 'Bottles (Uncategorized)')->update(['name' => 'Bottles']);
        DB::table('inventory_items')->where('name', 'Bottles')->update(['is_active' => true]);

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropUnique(['company', 'package_size']);
            $table->dropIndex(['company']);
            $table->dropColumn(['company', 'package_size']);
        });
    }
};

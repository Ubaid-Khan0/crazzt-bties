<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->whereIn('category', ['Pasta', 'Sandwiches'])
            ->update(['category' => 'Other', 'is_active' => false, 'updated_at' => now()]);

        DB::table('products')
            ->where('category', 'Shawarma & Wraps')
            ->where('name', 'like', '%Wrap%')
            ->update(['category' => 'Other', 'is_active' => false, 'updated_at' => now()]);

        DB::table('products')
            ->where('category', 'Shawarma & Wraps')
            ->update(['category' => 'Shawarma', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('products')->where('name', 'like', '%Pasta%')->update(['category' => 'Pasta']);
        DB::table('products')->where('name', 'like', '%Sandwich%')->update(['category' => 'Sandwiches']);
        DB::table('products')->where(function ($query) {
            $query->where('name', 'like', '%Shawarma%')->orWhere('name', 'like', '%Wrap%');
        })->update(['category' => 'Shawarma & Wraps']);
    }
};

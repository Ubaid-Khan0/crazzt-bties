<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->whereIn('name', ['Petty Burger', 'Patty Burger'])
            ->update(['is_active' => false, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('products')
            ->whereIn('name', ['Petty Burger', 'Patty Burger'])
            ->update(['is_active' => true, 'updated_at' => now()]);
    }
};

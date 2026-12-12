<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('inventory_items')->where('company', 'Fixx Up')->get()->each(function ($item): void {
            DB::table('inventory_items')->where('id', $item->id)->update([
                'company' => 'Fizz Up',
                'name' => str_replace('Fixx Up', 'Fizz Up', $item->name),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        DB::table('inventory_items')->where('company', 'Fizz Up')->get()->each(function ($item): void {
            DB::table('inventory_items')->where('id', $item->id)->update([
                'company' => 'Fixx Up',
                'name' => str_replace('Fizz Up', 'Fixx Up', $item->name),
                'updated_at' => now(),
            ]);
        });
    }
};

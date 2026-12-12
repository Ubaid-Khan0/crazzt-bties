<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('category', 64)->default('Other')->after('name')->index();
        });

        DB::table('products')->where(function ($query) {
            $query->where('name', 'like', '%Pizza%')->orWhere('name', 'like', '%Chicken Bread%');
        })->update(['category' => 'Pizza']);
        DB::table('products')->where('name', 'like', '%Pasta%')->update(['category' => 'Pasta']);
        DB::table('products')->where('name', 'like', '%Burger%')->update(['category' => 'Burgers']);
        DB::table('products')->where(function ($query) {
            $query->where('name', 'like', '%Samosa%')->orWhere('name', 'like', '%Roll%')->orWhere('name', 'like', '%Cheese Ball%');
        })->where('name', 'not like', 'Frozen%')->update(['category' => 'Samosas & Rolls']);
        DB::table('products')->where('name', 'like', '%Fries%')->update(['category' => 'Fries']);
        DB::table('products')->where(function ($query) {
            $query->where('name', 'like', '%Shawarma%')->orWhere('name', 'like', '%Wrap%');
        })->where('name', 'not like', '%Samosa%')->update(['category' => 'Shawarma & Wraps']);
        DB::table('products')->where('name', 'like', '%Sandwich%')->update(['category' => 'Sandwiches']);
        DB::table('products')->where('name', 'like', 'Frozen%')->update(['category' => 'Frozen Items']);
        DB::table('products')->where('name', 'like', 'Extra%')->update(['category' => 'Extras']);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }
};

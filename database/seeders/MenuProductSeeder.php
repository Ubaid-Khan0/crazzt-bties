<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MenuProductSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Chinese Samosa', 50], ['Aloo Samosa', 30], ['Tikka Samosa', 50],
            ['Shawarma Samosa', 50], ['Vegetable Roll', 50], ['Chicken Roll', 50],
            ['Pizza Samosa', 70], ['Aloo Samosa Large', 50], ['Chicken Cheese Ball', 50],
            ['Zinger Burger', 300], ['Chicken Shami Burger', 200],
            ['Chicken Patty Burger', 250], ['Double Patty Burger', 300], ['Chicken Boti Burger', 250],
            ['Jumbo Burger', 300],
            ['French Fries', 150], ['Masala Fries', 200], ['Mayo Garlic Fries', 200],
            ['Pizza Fries', 450], ['Loaded Fries', 650],
            ['Zinger Shawarma', 200], ['Regular Shawarma', 200], ['Special Shawarma', 300],
            ['Shawarma Plate', 350], ['Cheese Shawarma', 550],
            ['Frozen Malai Boti Samosa (Dozen)', 400], ['Frozen Chicken Cheese Samosa (Dozen)', 400],
            ['Frozen Chicken Samosa (Dozen)', 300], ['Frozen Chicken Spring Roll (Dozen)', 400],
            ['Frozen Chicken Kabab (Half Dozen)', 450], ['Frozen Aloo Samosa (Dozen)', 200],
            ['Frozen Vegetable Samosa (Dozen)', 300], ['Frozen Aloo Samosa Large (Dozen)', 300],
            ['Frozen Chicken Cheese Ball (Dozen)', 500],
        ];

        $pizzas = [
            'Chicken Bread' => [600, 850, 1200],
            'Chicken Tikka Pizza' => [550, 850, 1200],
            'Chicken Fajita Pizza' => [500, 800, 1200],
            'Chicken Supreme Pizza' => [500, 800, 1200],
            'Vegetable Pizza' => [500, 800, 1200],
            'Chicken Lover Pizza' => [500, 900, 1300],
            'Malai Boti Tikka Pizza' => [500, 900, 1300],
            'Creamy Tikka Pizza' => [500, 900, 1300],
            'Stuffed Crust Pizza' => [550, 1000, 1400],
            'Special Lajawab Pizza' => [550, 1000, 1400],
            'Special Tandoori Pizza' => [600, 1050, 1400],
            'Peri Peri Pizza' => [550, 1100, 1500],
            'Pepperoni Pizza' => [550, 1100, 1500],
            'Extra Pizza Topping' => [100, 150, 200],
        ];

        foreach ($pizzas as $name => $prices) {
            foreach (['Small', 'Medium', 'Large'] as $index => $size) {
                $items[] = ["{$name} ({$size})", $prices[$index]];
            }
        }

        foreach ($items as $index => [$name, $price]) {
            $sku = 'MENU-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT).'-'.Str::upper(Str::substr(Str::slug($name, ''), 0, 12));
            Product::firstOrCreate(['sku' => $sku], [
                'name' => $name,
                'category' => $this->category($name),
                'price_cents' => $price * 100,
                'stock_quantity' => 0,
                'low_stock_threshold' => 0,
                'track_stock' => false,
                'is_active' => true,
            ]);
        }
    }

    private function category(string $name): string
    {
        return match (true) {
            str_starts_with($name, 'Frozen') => 'Frozen Items',
            str_starts_with($name, 'Extra') => 'Extras',
            str_contains($name, 'Pizza'), str_contains($name, 'Chicken Bread') => 'Pizza',
            str_contains($name, 'Burger') => 'Burgers',
            str_contains($name, 'Fries') => 'Fries',
            str_contains($name, 'Shawarma') => 'Shawarma',
            str_contains($name, 'Samosa'), str_contains($name, 'Roll'), str_contains($name, 'Cheese Ball') => 'Samosas & Rolls',
            default => 'Other',
        };
    }
}

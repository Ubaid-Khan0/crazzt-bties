<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\MenuProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShopOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_photographed_menu_is_seeded_once_and_remains_owner_editable(): void
    {
        $this->assertSame(['Pizza', 'Burgers', 'Shawarma', 'Samosas & Rolls', 'Fries', 'Cold Drinks', 'Frozen Items', 'Other', 'Extras'], Product::CATEGORIES);
        $this->seed(MenuProductSeeder::class);
        $this->assertSame(76, Product::where('sku', 'like', 'MENU-%')->count());

        $owner = User::factory()->create();
        $product = Product::where('name', 'Zinger Burger')->firstOrFail();
        $this->actingAs($owner)->put(route('shop.products.update', $product), [
            'name' => 'Zinger Burger Updated',
            'category' => 'Burgers',
            'sku' => $product->sku,
            'price' => '325.00',
            'low_stock_threshold' => 4,
            'track_stock' => 1,
            'is_active' => 1,
        ])->assertSessionHas('status');

        $this->seed(MenuProductSeeder::class);
        $this->assertSame(76, Product::where('sku', 'like', 'MENU-%')->count());
        $this->assertSame(0, Product::where('name', 'like', '%Pasta%')->count());
        $this->assertSame(0, Product::where('name', 'like', '%Sandwich%')->count());
        $this->assertSame(0, Product::where('name', 'like', '%Wrap%')->count());
        $this->assertSame(0, Product::whereIn('name', ['Petty Burger', 'Patty Burger'])->count());
        $this->assertGreaterThan(0, Product::where('category', 'Shawarma')->count());
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Zinger Burger Updated', 'price_cents' => 32500]);
        $this->assertSame('Chicken Tikka Pizza', Product::make(['name' => 'Chicken Tikka Pizza (Large)'])->subcategory());
        $this->assertSame('Large', Product::make(['name' => 'Chicken Tikka Pizza (Large)'])->variantLabel());
    }

    public function test_order_calculates_server_total_without_treating_menu_as_inventory(): void
    {
        $owner = User::factory()->create();
        $product = Product::create(['name' => 'Configured Product', 'sku' => 'TEST-1', 'price_cents' => 12550, 'stock_quantity' => 10, 'low_stock_threshold' => 2, 'track_stock' => true, 'is_active' => true]);
        $key = (string) Str::uuid();

        $this->actingAs($owner)->post(route('shop.orders.store'), $this->orderData($product, $key, 2))->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(25100, $order->subtotal_cents);
        $this->assertSame(25100, $order->total_cents);
        $this->assertSame(0, $order->discount_cents);
        $this->assertSame(10, $product->fresh()->stock_quantity);

        $this->actingAs($owner)->post(route('shop.orders.store'), $this->orderData($product, $key, 2))->assertRedirect(route('shop.orders.show', $order));
        $this->assertSame(1, Order::count());
        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_menu_quantity_is_not_limited_by_inventory_stock(): void
    {
        $owner = User::factory()->create();
        $product = Product::create(['name' => 'Low Product', 'sku' => 'LOW-1', 'price_cents' => 5000, 'stock_quantity' => 1, 'low_stock_threshold' => 2, 'track_stock' => true, 'is_active' => true]);

        $this->actingAs($owner)->post(route('shop.orders.store'), $this->orderData($product, (string) Str::uuid(), 2))->assertRedirect();

        $this->assertSame(1, Order::count());
        $this->assertSame(1, $product->fresh()->stock_quantity);
    }

    public function test_order_accepts_decimal_quantities_and_calculates_money_in_cents(): void
    {
        $owner = User::factory()->create();
        $product = Product::create(['name' => 'Weighted Product', 'sku' => 'WEIGHT-1', 'price_cents' => 12550, 'stock_quantity' => 0, 'low_stock_threshold' => 0, 'track_stock' => false, 'is_active' => true]);

        $this->actingAs($owner)->post(route('shop.orders.store'), $this->orderData($product, (string) Str::uuid(), '1.5'))->assertRedirect();

        $order = Order::with('items')->firstOrFail();
        $this->assertSame(18825, $order->subtotal_cents);
        $this->assertSame('1.500', $order->items->first()->quantity);
    }

    public function test_delivery_customer_details_are_required_only_for_home_delivery(): void
    {
        $owner = User::factory()->create();
        $product = Product::create(['name' => 'Delivery Product', 'sku' => 'DEL-1', 'price_cents' => 5000, 'stock_quantity' => 0, 'low_stock_threshold' => 2, 'track_stock' => false, 'is_active' => true]);

        $takeaway = $this->orderData($product, (string) Str::uuid(), 1);
        $takeaway['customer_name'] = 'Not allowed';
        $this->actingAs($owner)->post(route('shop.orders.store'), $takeaway)->assertSessionHasErrors('customer_name');

        $delivery = $this->orderData($product, (string) Str::uuid(), 1);
        $delivery['type'] = 'delivery';
        $this->post(route('shop.orders.store'), $delivery)->assertSessionHasErrors(['customer_name', 'customer_phone', 'delivery_address']);

        $delivery['customer_name'] = 'Customer';
        $delivery['customer_phone'] = '03001234567';
        $delivery['delivery_address'] = 'Delivery address';
        $this->post(route('shop.orders.store'), $delivery)->assertRedirect();

        $this->assertDatabaseHas('orders', ['type' => 'delivery', 'customer_name' => 'Customer', 'customer_phone' => '03001234567']);
    }

    public function test_cancellation_does_not_change_supply_inventory(): void
    {
        $owner = User::factory()->create();
        $product = Product::create(['name' => 'Cancel Product', 'sku' => 'CAN-1', 'price_cents' => 1000, 'stock_quantity' => 5, 'low_stock_threshold' => 1, 'track_stock' => true, 'is_active' => true]);
        $this->actingAs($owner)->post(route('shop.orders.store'), $this->orderData($product, (string) Str::uuid(), 2));
        $order = Order::firstOrFail();

        $this->post(route('shop.orders.cancel', $order))->assertSessionHas('status');
        $this->post(route('shop.orders.cancel', $order))->assertSessionHas('status');

        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_burger_and_shawarma_orders_deduct_supplies_and_cancellation_restores_once(): void
    {
        $owner = User::factory()->create();
        $burger = Product::create(['name' => 'Supply Burger', 'category' => 'Burgers', 'sku' => 'SUP-BURGER', 'price_cents' => 1000, 'stock_quantity' => 0, 'low_stock_threshold' => 0, 'track_stock' => false, 'is_active' => true]);
        $shawarma = Product::create(['name' => 'Supply Shawarma', 'category' => 'Shawarma', 'sku' => 'SUP-SHAWARMA', 'price_cents' => 1000, 'stock_quantity' => 0, 'low_stock_threshold' => 0, 'track_stock' => false, 'is_active' => true]);
        $buns = InventoryItem::where('name', 'Burger Buns')->firstOrFail();
        $bread = InventoryItem::where('name', 'Shawarma Bread')->firstOrFail();
        $buns->update(['stock_quantity' => 5]);
        $bread->update(['stock_quantity' => 5]);
        $data = $this->orderData($burger, (string) Str::uuid(), 2);
        $data['quantities'][$shawarma->id] = 1;

        $this->actingAs($owner)->post(route('shop.orders.store'), $data)->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame(3, $buns->fresh()->stock_quantity);
        $this->assertSame(4, $bread->fresh()->stock_quantity);

        $this->post(route('shop.orders.cancel', $order))->assertSessionHas('status');
        $this->post(route('shop.orders.cancel', $order))->assertSessionHas('status');
        $this->assertSame(5, $buns->fresh()->stock_quantity);
        $this->assertSame(5, $bread->fresh()->stock_quantity);
        $this->assertSame(4, InventoryMovement::where('order_id', $order->id)->count());
    }

    public function test_cold_drink_order_deducts_matching_bottle_variant(): void
    {
        $owner = User::factory()->create();
        $drink = Product::where('name', 'Fizz Up 500ml')->firstOrFail();
        $bottles = InventoryItem::where('company', 'Fizz Up')->where('package_size', '500ml')->firstOrFail();
        $bottles->update(['stock_quantity' => 3]);

        $this->actingAs($owner)->post(route('shop.orders.store'), $this->orderData($drink, (string) Str::uuid(), 2))->assertRedirect();

        $this->assertSame(1, $bottles->fresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', ['inventory_item_id' => $bottles->id, 'type' => 'order_deduction', 'quantity_delta' => -2]);
    }

    public function test_only_configured_supplies_are_inventory_and_negative_stock_is_blocked(): void
    {
        $owner = User::factory()->create();
        $this->assertSame(15, InventoryItem::whereNotNull('company')->count());
        $this->assertDatabaseHas('inventory_items', ['company' => 'Cola Next', 'package_size' => '340ml', 'is_active' => true]);
        $this->assertDatabaseHas('inventory_items', ['company' => 'Fizz Up', 'package_size' => '1L', 'is_active' => true]);
        $this->assertDatabaseHas('inventory_items', ['company' => 'Fanta', 'package_size' => '2.25L', 'is_active' => true]);
        $bottles = InventoryItem::where('company', 'Cola Next')->where('package_size', '340ml')->firstOrFail();

        $this->actingAs($owner)->post(route('shop.inventory.store'), ['inventory_item_id' => $bottles->id, 'type' => 'stock_in', 'direction' => 'add', 'quantity' => 10])->assertSessionHas('status');
        $this->post(route('shop.inventory.store'), ['inventory_item_id' => $bottles->id, 'type' => 'waste', 'direction' => 'remove', 'quantity' => 11])->assertSessionHasErrors('quantity');

        $this->assertSame(10, $bottles->fresh()->stock_quantity);
        $this->assertSame(1, InventoryMovement::count());
        $this->assertSame('Stock in', InventoryMovement::firstOrFail()->reason);
    }

    private function orderData(Product $product, string $key, int|string $quantity): array
    {
        return [
            'idempotency_key' => $key,
            'type' => 'takeaway',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'delivery_fee' => '0',
            'quantities' => [$product->id => $quantity],
        ];
    }
}

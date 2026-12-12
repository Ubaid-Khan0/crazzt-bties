<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        return view('orders.index', ['orders' => Order::with('creator')->latest()->paginate(30)]);
    }

    public function create(): View
    {
        $categoryOrder = array_flip(Product::CATEGORIES);
        $products = Product::where('is_active', true)->get()
            ->sortBy(fn (Product $product): array => [$categoryOrder[$product->category] ?? count($categoryOrder), $product->name])
            ->values();

        return view('orders.create', ['products' => $products, 'categories' => $products->pluck('category')->unique()->values(), 'idempotencyKey' => (string) Str::uuid()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'type' => ['required', 'in:dine_in,takeaway,delivery'],
            'payment_method' => ['required', 'in:cash,jazzcash,easypaisa'],
            'payment_status' => ['required', 'in:paid,pending'],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'customer_name' => ['nullable', 'required_if:type,delivery', 'prohibited_unless:type,delivery', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'required_if:type,delivery', 'prohibited_unless:type,delivery', 'string', 'max:32'],
            'delivery_address' => ['nullable', 'required_if:type,delivery', 'prohibited_unless:type,delivery', 'string', 'max:1000'],
            'delivery_fee' => ['required', 'regex:/^\d{1,8}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'numeric', 'min:0', 'max:10000', 'regex:/^\d{1,5}(?:\.\d{1,3})?$/'],
        ]);

        $data['items'] = collect($data['quantities'])->filter(fn ($quantity) => $this->quantityMillis((string) $quantity) > 0)->map(fn ($quantity, $productId) => ['product_id' => (int) $productId, 'quantity' => (string) $quantity])->values()->all();
        if ($data['items'] === []) {
            throw ValidationException::withMessages(['quantities' => 'Select at least one product quantity.']);
        }

        if ($existing = Order::where('idempotency_key', $data['idempotency_key'])->first()) {
            return redirect()->route('shop.orders.show', $existing);
        }

        $order = DB::transaction(function () use ($data, $request): Order {
            $products = Product::whereIn('id', collect($data['items'])->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');
            $subtotal = 0;
            $lines = [];

            foreach ($data['items'] as $item) {
                $product = $products->get($item['product_id']);
                if (! $product?->is_active) {
                    throw ValidationException::withMessages(['items' => 'A selected product is no longer available.']);
                }
                $lineTotal = intdiv(($product->price_cents * $this->quantityMillis($item['quantity'])) + 500, 1000);
                $subtotal += $lineTotal;
                $lines[] = compact('product', 'item', 'lineTotal');
            }

            $supplyRequirements = collect($lines)->reduce(function (array $requirements, array $line): array {
                $supplyName = match ($line['product']->category) {
                    'Burgers' => 'Burger Buns',
                    'Shawarma' => 'Shawarma Bread',
                    'Cold Drinks' => $line['product']->name,
                    default => null,
                };

                if ($supplyName === null) {
                    return $requirements;
                }

                $quantityMillis = $this->quantityMillis($line['item']['quantity']);
                if ($quantityMillis % 1000 !== 0) {
                    throw ValidationException::withMessages(['quantities' => "{$line['product']->category} quantities must be whole numbers because supplies are tracked per item."]);
                }

                $requirements[$supplyName] = ($requirements[$supplyName] ?? 0) + intdiv($quantityMillis, 1000);

                return $requirements;
            }, []);

            $supplies = InventoryItem::whereIn('name', array_keys($supplyRequirements))->lockForUpdate()->get()->keyBy('name');
            foreach ($supplyRequirements as $supplyName => $required) {
                $supply = $supplies->get($supplyName);
                if (! $supply || $supply->stock_quantity < $required) {
                    throw ValidationException::withMessages(['quantities' => "Insufficient {$supplyName}. Required: {$required}; available: ".($supply?->stock_quantity ?? 0).'.']);
                }
            }

            $deliveryFee = $data['type'] === 'delivery' ? $this->money($data['delivery_fee']) : 0;

            $order = Order::create([...$data, 'reference' => $this->reference(), 'created_by' => $request->user()->id, 'status' => 'completed', 'subtotal_cents' => $subtotal, 'discount_cents' => 0, 'delivery_fee_cents' => $deliveryFee, 'total_cents' => $subtotal + $deliveryFee]);

            foreach ($lines as $line) {
                $product = $line['product'];
                $quantity = $line['item']['quantity'];
                $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'sku' => $product->sku, 'unit_price_cents' => $product->price_cents, 'quantity' => $quantity, 'line_total_cents' => $line['lineTotal']]);
            }

            foreach ($supplyRequirements as $supplyName => $required) {
                $supply = $supplies->get($supplyName);
                $after = $supply->stock_quantity - $required;
                $supply->update(['stock_quantity' => $after]);
                InventoryMovement::create(['inventory_item_id' => $supply->id, 'user_id' => $request->user()->id, 'order_id' => $order->id, 'type' => 'order_deduction', 'quantity_delta' => -$required, 'quantity_after' => $after, 'reason' => "Used for order {$order->reference}"]);
            }

            return $order;
        });

        return redirect()->route('shop.orders.show', $order)->with('status', 'Order saved and stock deducted.');
    }

    public function show(Order $order): View
    {
        return view('orders.show', ['order' => $order->load('items', 'creator')]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        DB::transaction(function () use ($request, $order): void {
            $locked = Order::with('items')->lockForUpdate()->findOrFail($order->id);
            if ($locked->status === 'cancelled') {
                return;
            }

            $deductions = InventoryMovement::where('order_id', $locked->id)->where('type', 'order_deduction')->get();
            foreach ($deductions as $deduction) {
                $alreadyRestored = InventoryMovement::where('order_id', $locked->id)
                    ->where('inventory_item_id', $deduction->inventory_item_id)
                    ->where('type', 'order_restoration')
                    ->exists();
                if ($alreadyRestored) {
                    continue;
                }

                $supply = InventoryItem::lockForUpdate()->findOrFail($deduction->inventory_item_id);
                $restored = -$deduction->quantity_delta;
                $after = $supply->stock_quantity + $restored;
                $supply->update(['stock_quantity' => $after]);
                InventoryMovement::create(['inventory_item_id' => $supply->id, 'user_id' => $request->user()->id, 'order_id' => $locked->id, 'type' => 'order_restoration', 'quantity_delta' => $restored, 'quantity_after' => $after, 'reason' => "Restored from cancelled order {$locked->reference}"]);
            }

            $locked->update(['status' => 'cancelled', 'payment_status' => $locked->payment_status === 'paid' ? 'refunded' : $locked->payment_status, 'cancelled_at' => now(), 'cancelled_by' => $request->user()->id]);
        });

        return back()->with('status', 'Order cancelled and stock restored.');
    }

    private function reference(): string
    {
        do {
            $reference = 'CB-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (Order::where('reference', $reference)->exists());

        return $reference;
    }

    private function money(string $amount): int
    {
        [$whole, $decimal] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($decimal, 2, '0');
    }

    private function quantityMillis(string $quantity): int
    {
        [$whole, $decimal] = array_pad(explode('.', $quantity, 2), 2, '');

        return ((int) $whole * 1000) + (int) str_pad(substr($decimal, 0, 3), 3, '0');
    }
}

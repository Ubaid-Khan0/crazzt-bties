<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('products.index', ['products' => Product::orderBy('category')->orderBy('name')->get(), 'categories' => Product::CATEGORIES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        Product::create([...$data, 'price_cents' => $this->money($data['price']), 'stock_quantity' => 0, 'track_stock' => false]);

        return back()->with('status', 'Product created.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);
        $product->update([...$data, 'price_cents' => $this->money($data['price']), 'track_stock' => false, 'stock_quantity' => 0]);

        return back()->with('status', 'Product updated.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(Product::CATEGORIES)],
            'sku' => ['required', 'string', 'max:64', Rule::unique('products')->ignore($product)],
            'price' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function money(string $amount): int
    {
        [$whole, $decimal] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($decimal, 2, '0');
    }
}

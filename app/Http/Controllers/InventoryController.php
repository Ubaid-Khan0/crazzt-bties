<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(): View
    {
        return view('inventory.index', [
            'items' => InventoryItem::where('is_active', true)
                ->orderByRaw('company is null')
                ->orderBy('company')
                ->orderBy('package_size')
                ->orderBy('name')
                ->get(),
            'movements' => InventoryMovement::with('item')->latest()->limit(100)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'type' => ['required', 'in:stock_in,adjustment,waste'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'direction' => ['required', 'in:add,remove'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $item = InventoryItem::lockForUpdate()->findOrFail($data['inventory_item_id']);
            $delta = $data['direction'] === 'add' ? $data['quantity'] : -$data['quantity'];
            $after = $item->stock_quantity + $delta;

            if ($after < 0) {
                throw ValidationException::withMessages(['quantity' => 'This movement would make stock negative.']);
            }

            $item->update(['stock_quantity' => $after]);
            $reason = match ($data['type']) {
                'stock_in' => 'Stock in',
                'adjustment' => 'Manual adjustment',
                'waste' => 'Damaged / waste',
            };

            InventoryMovement::create(['inventory_item_id' => $item->id, 'user_id' => $request->user()->id, 'type' => $data['type'], 'quantity_delta' => $delta, 'quantity_after' => $after, 'reason' => $reason]);
        });

        return back()->with('status', 'Stock movement saved.');
    }
}

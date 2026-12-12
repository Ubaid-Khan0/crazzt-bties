<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function super(): View
    {
        return view('dashboard.super', [
            'owners' => User::where('role', 'owner')->latest()->get(),
        ]);
    }

    public function owner(): View
    {
        $todayOrders = Order::whereDate('created_at', today())->where('status', 'completed');

        return view('dashboard.owner', [
            'orderCount' => (clone $todayOrders)->count(),
            'salesCents' => (clone $todayOrders)->sum('total_cents'),
            'lowStockCount' => InventoryItem::where('is_active', true)->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(),
        ]);
    }
}

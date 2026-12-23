<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Catalog;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        Catalog::ensureDatabaseSeeded();

        $lowStockVariants = ProductVariant::query()
            ->with('product:id,name,slug')
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'productCount' => Product::count(),
            'activeProductCount' => Product::where('is_active', true)->count(),
            'orderCount' => Order::count(),
            'pendingOrderCount' => Order::whereIn('status', ['pending', 'paid'])->count(),
            'revenue' => (int) Order::whereIn('status', ['paid', 'processing', 'shipped', 'completed'])->sum('total'),
            'recentOrders' => Order::latest()->limit(6)->get(),
            'lowStockVariants' => $lowStockVariants,
        ]);
    }
}

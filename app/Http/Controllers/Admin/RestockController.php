<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestockNotification;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RestockController extends Controller
{
    public function index(): View
    {
        $alerts = RestockNotification::query()
            ->latest()
            ->paginate(20)
            ->through(function (RestockNotification $alert): array {
                $product = Catalog::find($alert->product_slug);
                $currentStock = $product !== null
                    ? Catalog::stockFor($product, $alert->sku, $alert->size)
                    : 0;

                return [
                    'alert' => $alert,
                    'product_name' => $product['name'] ?? $alert->product_slug,
                    'current_stock' => $currentStock,
                ];
            });

        return view('admin.restock.index', [
            'alerts' => $alerts,
            'pendingCount' => RestockNotification::pending()->count(),
        ]);
    }

    public function dispatch(): RedirectResponse
    {
        $dispatched = RestockNotification::dispatchAvailableAlerts();

        return redirect()
            ->route('admin.restock.index')
            ->with('status', $dispatched > 0
                ? "Berhasil mengirim {$dispatched} email notifikasi restock."
                : 'Belum ada langganan restock yang stoknya kembali tersedia.');
    }
}

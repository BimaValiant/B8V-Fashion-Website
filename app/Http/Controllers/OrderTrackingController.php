<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function create(): View
    {
        return view('tracking.form');
    }

    public function lookup(Request $request): View
    {
        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:25'],
        ], [], [
            'order_number' => 'nomor pesanan',
            'phone' => 'nomor telepon',
        ]);

        $order = Order::query()
            ->where('order_number', strtoupper(trim($data['order_number'])))
            ->with('items')
            ->first();

        if ($order === null || ! $this->phoneMatches($order->customer_phone, $data['phone'])) {
            return view('tracking.form', [
                'notFound' => true,
            ]);
        }

        return view('tracking.show', ['order' => $order]);
    }

    /**
     * Compare phone numbers by their last digits so "0812…", "+62 812…" and "62812…" all match.
     */
    private function phoneMatches(string $stored, string $given): bool
    {
        $normalize = fn (string $phone): string => substr(preg_replace('/\D+/', '', $phone) ?? '', -9);

        $storedDigits = $normalize($stored);

        return strlen($storedDigits) >= 6 && hash_equals($storedDigits, $normalize($given));
    }
}

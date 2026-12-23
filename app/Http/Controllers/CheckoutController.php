<?php

namespace App\Http\Controllers;

use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Cart;
use App\Support\Catalog;
use App\Support\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, Cart $cart): View|RedirectResponse
    {
        if ($cart->count() === 0) {
            return redirect()
                ->route('cart.show')
                ->with('status', 'Keranjang masih kosong. Pilih produk terlebih dahulu.');
        }

        $user = $request->user();
        $savedAddresses = $user !== null ? $user->addresses()->get() : collect();
        $defaultAddress = $savedAddresses->firstWhere('is_default', true) ?? $savedAddresses->first();

        return view('storefront.checkout', [
            'items' => $cart->items(),
            'subtotal' => $cart->subtotal(),
            'shipping' => $cart->shipping(),
            'total' => $cart->total(),
            'paymentOptions' => Order::paymentOptions(),
            'savedAddresses' => $savedAddresses,
            'defaultAddress' => $defaultAddress,
        ]);
    }

    public function store(Request $request, Cart $cart): RedirectResponse
    {
        if ($cart->count() === 0) {
            return redirect()
                ->route('cart.show')
                ->with('status', 'Keranjang masih kosong. Pilih produk terlebih dahulu.');
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
            'payment_method' => ['required', 'string', Rule::in(Order::paymentMethods())],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
        ], [
            'customer_name' => 'nama penerima',
            'customer_phone' => 'nomor WhatsApp / telepon',
            'customer_email' => 'email',
            'shipping_address' => 'alamat lengkap',
            'city' => 'kota / kabupaten',
            'postal_code' => 'kode pos',
            'payment_method' => 'metode pembayaran',
            'notes' => 'catatan',
        ]);

        if (Product::tableAvailable()) {
            Catalog::ensureDatabaseSeeded();
        }

        $items = $cart->items();

        if ($items === []) {
            return redirect()
                ->route('cart.show')
                ->with('status', 'Stok produk di keranjangmu telah berubah. Silakan periksa kembali keranjang.');
        }

        $subtotal = $cart->subtotal();
        $shipping = $cart->shipping();
        $userId = $request->user()?->id;

        $order = DB::transaction(function () use ($data, $items, $subtotal, $shipping, $userId): Order {
            if (Product::tableAvailable()) {
                foreach ($items as $item) {
                    $variant = ProductVariant::query()
                        ->where('sku', $item['sku'])
                        ->lockForUpdate()
                        ->first();

                    if ($variant === null || ! $variant->decrementSizeStock($item['size'], (int) $item['quantity'])) {
                        throw ValidationException::withMessages([
                            'stock' => "Stok {$item['product']['name']} ({$item['color']} · {$item['size']}) tidak mencukupi untuk menyelesaikan pesanan.",
                        ]);
                    }
                }
            }

            $order = Order::create([
                'user_id' => $userId,
                'order_number' => $this->generateOrderNumber(),
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'shipping_address' => $data['shipping_address'],
                'city' => $data['city'],
                'postal_code' => $data['postal_code'],
                'payment_method' => $data['payment_method'],
                'payment_status' => $data['payment_method'] === 'cod' ? 'cod_pending' : 'unpaid',
                'notes' => $data['notes'] ?? null,
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping,
                'total' => $subtotal + $shipping,
                'status' => 'pending',
            ]);

            $order->items()->createMany(array_map(fn (array $item): array => [
                'product_slug' => $item['product']['slug'],
                'product_name' => $item['product']['name'],
                'color' => $item['color'],
                'sku' => $item['sku'],
                'size' => $item['size'],
                'unit_price' => $item['product']['price'],
                'quantity' => $item['quantity'],
                'line_total' => $item['line_total'],
            ], $items));

            PaymentGateway::attachCharge($order);

            return $order;
        });

        Catalog::flushCache();
        $cart->clear();

        if ($email = $order->notificationEmail()) {
            Mail::to($email)->send(new OrderStatusMail($order, 'placed'));
        }

        return redirect()
            ->route('checkout.success', $order->order_number)
            ->with('status', 'Pesanan berhasil dibuat.');
    }

    public function success(Order $order): View
    {
        $order->load('items');

        return view('storefront.order-success', [
            'order' => $order,
            'freeShippingThreshold' => Catalog::FREE_SHIPPING_THRESHOLD,
        ]);
    }

    private function generateOrderNumber(): string
    {
        do {
            $orderNumber = 'BV-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
        } while (Order::where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }
}

<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturnRequest;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReturnRequestController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id !== null && $order->user_id === $request->user()->id, 404);

        if (! $order->isEligibleForReturn()) {
            return back()->withErrors([
                'return_request' => 'Pengajuan tukar ukuran atau retur hanya berlaku untuk pesanan yang sudah selesai dalam '.OrderReturnRequest::RETURN_WINDOW_DAYS.' hari terakhir.',
            ]);
        }

        $data = $request->validate([
            'order_item_id' => ['required', 'integer'],
            'type' => ['required', 'string', Rule::in(array_keys(OrderReturnRequest::typeOptions()))],
            'requested_size' => ['nullable', 'string', 'max:50', 'required_if:type,'.OrderReturnRequest::TYPE_EXCHANGE],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'reason' => ['required', 'string', Rule::in(array_keys(OrderReturnRequest::reasonOptions()))],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'order_item_id.required' => 'Pilih item pesanan yang ingin diajukan.',
            'type.required' => 'Pilih jenis pengajuan.',
            'requested_size.required_if' => 'Pilih ukuran pengganti untuk tukar ukuran.',
            'quantity.required' => 'Masukkan jumlah item.',
            'reason.required' => 'Pilih alasan pengajuan.',
        ]);

        /** @var OrderItem|null $orderItem */
        $orderItem = $order->items()->where('id', $data['order_item_id'])->first();

        if ($orderItem === null) {
            return back()->withInput()->withErrors([
                'order_item_id' => 'Item pesanan tidak ditemukan.',
            ]);
        }

        if ($orderItem->hasActiveReturnRequest()) {
            return back()->withInput()->withErrors([
                'order_item_id' => 'Item ini sudah memiliki pengajuan tukar ukuran atau retur yang aktif.',
            ]);
        }

        $quantity = (int) $data['quantity'];

        if ($quantity > $orderItem->quantity) {
            return back()->withInput()->withErrors([
                'quantity' => "Jumlah maksimal untuk item ini adalah {$orderItem->quantity} pcs.",
            ]);
        }

        $requestedSize = null;

        if ($data['type'] === OrderReturnRequest::TYPE_EXCHANGE) {
            $product = Catalog::find($orderItem->product_slug);

            if ($product === null) {
                return back()->withInput()->withErrors([
                    'order_item_id' => 'Produk ini sudah tidak tersedia di katalog untuk penukaran ukuran.',
                ]);
            }

            $requestedSize = (string) ($data['requested_size'] ?? '');

            if (! in_array($requestedSize, $product['sizes'], true)) {
                return back()->withInput()->withErrors([
                    'requested_size' => 'Ukuran pengganti yang dipilih tidak tersedia untuk produk ini.',
                ]);
            }

            if ($requestedSize === $orderItem->size) {
                return back()->withInput()->withErrors([
                    'requested_size' => 'Ukuran pengganti harus berbeda dari ukuran yang sudah dibeli.',
                ]);
            }

            if (Catalog::stockFor($product, $orderItem->sku, $requestedSize) < $quantity) {
                return back()->withInput()->withErrors([
                    'requested_size' => "Stok ukuran pengganti {$requestedSize} tidak mencukupi.",
                ]);
            }
        }

        OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $orderItem->id,
            'user_id' => $request->user()->id,
            'type' => $data['type'],
            'requested_size' => $requestedSize,
            'quantity' => $quantity,
            'reason' => $data['reason'],
            'notes' => isset($data['notes']) && trim($data['notes']) !== '' ? trim($data['notes']) : null,
            'status' => OrderReturnRequest::STATUS_PENDING,
        ]);

        $label = OrderReturnRequest::typeOptions()[$data['type']];

        return redirect()
            ->to(route('account.orders.show', $order->order_number).'#pengajuan')
            ->with('status', "Pengajuan {$label} berhasil dikirim dan menunggu persetujuan admin.");
    }
}

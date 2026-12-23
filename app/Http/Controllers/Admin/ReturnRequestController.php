<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ReturnRequestReviewedMail;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\ProductVariant;
use App\Models\RestockNotification;
use App\Support\Catalog;
use App\Support\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReturnRequestController extends Controller
{
    public function index(Request $request): View
    {
        $statusOptions = OrderReturnRequest::statusOptions();
        $filter = $request->query('status');
        $activeStatus = is_string($filter) && array_key_exists($filter, $statusOptions) ? $filter : null;

        return view('admin.returns.index', [
            'returnRequests' => OrderReturnRequest::query()
                ->with(['order', 'item', 'reviewer'])
                ->when($activeStatus, fn ($query) => $query->where('status', $activeStatus))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'statusOptions' => $statusOptions,
            'activeStatus' => $activeStatus,
        ]);
    }

    public function update(Request $request, Order $order, OrderReturnRequest $returnRequest): RedirectResponse
    {
        abort_unless($returnRequest->order_id === $order->id, 404);

        $data = $request->validate([
            'decision' => ['required', 'string', Rule::in([
                OrderReturnRequest::STATUS_APPROVED,
                OrderReturnRequest::STATUS_REJECTED,
            ])],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $returnRequest->isPending()) {
            return back()->withErrors([
                'return_decision' => 'Pengajuan ini sudah diproses sebelumnya.',
            ]);
        }

        $decision = $data['decision'];
        $adminNotes = isset($data['admin_notes']) && trim($data['admin_notes']) !== '' ? trim($data['admin_notes']) : null;
        $reviewerId = $request->user()?->id;
        $restockedSlugs = [];

        DB::transaction(function () use ($order, $returnRequest, $decision, $adminNotes, $reviewerId, &$restockedSlugs): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            /** @var OrderReturnRequest $lockedRequest */
            $lockedRequest = OrderReturnRequest::query()
                ->with('item')
                ->lockForUpdate()
                ->findOrFail($returnRequest->id);

            if (! $lockedRequest->isPending()) {
                throw ValidationException::withMessages([
                    'return_decision' => 'Pengajuan ini sudah diproses sebelumnya.',
                ]);
            }

            if ($decision === OrderReturnRequest::STATUS_APPROVED && $lockedRequest->item !== null) {
                $item = $lockedRequest->item;
                $variant = ProductVariant::query()
                    ->where('sku', $item->sku)
                    ->lockForUpdate()
                    ->first();

                if ($lockedRequest->type === OrderReturnRequest::TYPE_EXCHANGE) {
                    if ($variant === null || ! $variant->decrementSizeStock((string) $lockedRequest->requested_size, $lockedRequest->quantity)) {
                        throw ValidationException::withMessages([
                            'return_decision' => "Stok ukuran pengganti ({$lockedRequest->requested_size}) tidak mencukupi untuk disetujui.",
                        ]);
                    }
                }

                if ($variant !== null) {
                    $variant->incrementSizeStock($item->size, $lockedRequest->quantity);

                    if ($lockedRequest->quantity > 0) {
                        $restockedSlugs[] = $item->product_slug;
                    }
                }
            }

            $lockedRequest->update([
                'status' => $decision,
                'admin_notes' => $adminNotes,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            if ($decision === OrderReturnRequest::STATUS_APPROVED && $lockedRequest->isReturn() && $lockedRequest->item !== null) {
                $refundAmount = (int) $lockedRequest->item->unit_price * (int) $lockedRequest->quantity;
                PaymentGateway::processReturnRefund($lockedOrder, $lockedRequest, $refundAmount);
            }
        });

        Catalog::flushCache();

        if ($restockedSlugs !== []) {
            RestockNotification::dispatchAvailableAlerts($restockedSlugs);
        }

        $returnRequest->refresh();
        $order->refresh();

        if ($email = $order->notificationEmail() ?? $returnRequest->user?->email) {
            Mail::to($email)->send(new ReturnRequestReviewedMail($returnRequest));
        }

        $statusText = $decision === OrderReturnRequest::STATUS_APPROVED ? 'disetujui' : 'ditolak';
        $message = "Pengajuan {$returnRequest->typeLabel()} berhasil {$statusText}.";

        if ($decision === OrderReturnRequest::STATUS_APPROVED && $returnRequest->isReturn()) {
            if ($returnRequest->isRefunded()) {
                $message = "Pengajuan {$returnRequest->typeLabel()} berhasil disetujui dan refund sebesar ".Catalog::rupiah((int) $returnRequest->refund_amount)." telah diproses ({$returnRequest->refund_reference}).";
            } elseif ($returnRequest->hasPendingRefund()) {
                $message = "Pengajuan {$returnRequest->typeLabel()} berhasil disetujui. Refund sebesar ".Catalog::rupiah((int) $returnRequest->refund_amount).' dicatat dan menunggu transfer manual.';
            }
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', $message);
    }

    public function completeRefund(Request $request, Order $order, OrderReturnRequest $returnRequest): RedirectResponse
    {
        abort_unless($returnRequest->order_id === $order->id, 404);

        $data = $request->validate([
            'refund_reference' => ['nullable', 'string', 'max:80'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $refundReference = isset($data['refund_reference']) && trim($data['refund_reference']) !== ''
            ? trim($data['refund_reference'])
            : null;
        $adminNotes = isset($data['admin_notes']) && trim($data['admin_notes']) !== ''
            ? trim($data['admin_notes'])
            : null;
        $actorId = $request->user()?->id;

        DB::transaction(function () use ($order, $returnRequest, $refundReference, $adminNotes, $actorId): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            /** @var OrderReturnRequest $lockedRequest */
            $lockedRequest = OrderReturnRequest::query()
                ->lockForUpdate()
                ->findOrFail($returnRequest->id);

            if ($lockedRequest->status !== OrderReturnRequest::STATUS_APPROVED || ! $lockedRequest->hasPendingRefund()) {
                throw ValidationException::withMessages([
                    'return_decision' => 'Refund untuk pengajuan ini sudah diproses atau tidak memerlukan konfirmasi manual.',
                ]);
            }

            PaymentGateway::completeManualRefund($lockedOrder, $lockedRequest, $refundReference, $actorId);

            if ($adminNotes !== null) {
                $lockedRequest->update(['admin_notes' => $adminNotes]);
            }
        });

        $returnRequest->refresh();
        $order->refresh();

        if ($email = $order->notificationEmail() ?? $returnRequest->user?->email) {
            Mail::to($email)->send(new ReturnRequestReviewedMail($returnRequest));
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Refund sebesar '.Catalog::rupiah((int) $returnRequest->refund_amount)." telah dikonfirmasi selesai ({$returnRequest->refund_reference}).");
    }
}

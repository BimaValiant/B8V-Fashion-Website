<x-mail::message>
# Pengajuan {{ $returnRequest->typeLabel() }} {{ $isApproved ? 'Disetujui' : 'Ditolak' }}

Halo {{ $order?->customer_name ?? 'Pelanggan B&V' }},

Pengajuan **{{ $returnRequest->typeLabel() }}** untuk pesanan **{{ $order?->order_number }}** telah ditinjau oleh tim B&amp;V.

<x-mail::panel>
**Produk:** {{ $item?->product_name }} ({{ $item?->color }} · {{ $item?->size }}) × {{ $returnRequest->quantity }}<br>
@if ($returnRequest->requested_size)
**Ukuran Pengganti:** {{ $returnRequest->requested_size }}<br>
@endif
**Status Pengajuan:** {{ $returnRequest->statusLabel() }}
@if ($isApproved && $returnRequest->isReturn() && $returnRequest->refund_status !== null)
<br>**Nominal Refund:** {{ \App\Support\Catalog::rupiah((int) $returnRequest->refund_amount) }}
<br>**Status Refund:** {{ $returnRequest->refundStatusLabel() }}
@if ($returnRequest->refundMethodLabel())
<br>**Metode Refund:** {{ $returnRequest->refundMethodLabel() }}
@endif
@if ($returnRequest->refund_reference)
<br>**Referensi Refund:** {{ $returnRequest->refund_reference }}
@endif
@endif
@if ($returnRequest->admin_notes)
<br>**Catatan Admin:** {{ $returnRequest->admin_notes }}
@endif
</x-mail::panel>

<x-mail::button :url="$orderUrl">
Lihat Detail Pengajuan
</x-mail::button>

Terima kasih telah berbelanja di **B&amp;V**.
</x-mail::message>

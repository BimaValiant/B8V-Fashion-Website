<x-mail::message>
# {{ $headline }}

Halo {{ $order->customer_name }},

{{ $intro }}

<x-mail::panel>
**Nomor Pesanan:** {{ $order->order_number }}<br>
**Status:** {{ $order->statusLabel() }}<br>
**Metode Pembayaran:** {{ $paymentLabel }}<br>
**Total:** {{ $totalFormatted }}
@if ($order->courier && $order->tracking_number)
<br>**Kurir:** {{ $order->courier }}<br>
**Nomor Resi:** `{{ $order->tracking_number }}`
@endif
</x-mail::panel>

@if ($order->items->isNotEmpty())
**Ringkasan Item:**
@foreach ($order->items as $item)
- {{ $item->product_name }} ({{ $item->color }} · {{ $item->size }}) × {{ $item->quantity }}
@endforeach
@endif

<x-mail::button :url="$statusUrl">
Lihat Status Pesanan
</x-mail::button>

Terima kasih telah berbelanja di **B&amp;V**.
</x-mail::message>

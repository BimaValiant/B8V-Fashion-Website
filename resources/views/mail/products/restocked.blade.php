<x-mail::message>
# Kabar Baik, Produk Incaranmu Tersedia Kembali!

Produk yang kamu tandai di **B&V** kini sudah kembali memiliki stok dan siap dipesan sebelum kehabisan lagi.

<x-mail::panel>
**{{ $productName }}**<br>
Warna: **{{ $color }}** (`{{ $sku }}`)<br>
Ukuran: **{{ $size }}**<br>
Harga: **{{ $priceFormatted }}**
@if ($availableStock > 0)
<br>Stok saat ini: **{{ $availableStock }} pcs**
@endif
</x-mail::panel>

<x-mail::button :url="$productUrl">
Lihat & Pesan Sekarang
</x-mail::button>

Terima kasih telah berbelanja bersama kami,<br>
**B&V**
</x-mail::message>

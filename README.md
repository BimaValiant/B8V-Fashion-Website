# B&V — Esensial untuk gaya sehari-hari

Toko fashion **B&V** berbasis Laravel 13, Tailwind CSS v4, dan Vite. Alur belanja sudah berjalan penuh dari halaman awal sampai pesanan tercatat di database: katalog dengan filter & pencarian, halaman detail produk, keranjang, checkout, dan halaman konfirmasi pesanan.

## Fitur

- **Landing page editorial**: hero, belanja berdasarkan kategori, promo produk diskon, produk baru diluncurkan, produk andalan, lookbook, cerita merek, footer. Bagian landing page disiapkan agar nantinya bisa diatur dari panel admin.
- **Katalog**: `/katalog` — semua produk dengan pencarian, filter kategori, koleksi (baru/diskon/terlaris/edisi terbatas), ukuran, rentang harga, serta pengurutan.
- **Pencarian produk** dari header di semua halaman (di homepage hasil diklik akan menyorot kartu produk; di halaman lain langsung membuka detail produk).
- **Detail produk**: `/produk/{slug}` — galeri, harga & diskon, status stok, pilihan ukuran, jumlah, detail produk, panduan ukuran, produk terkait.
- **Keranjang** berbasis session: `/keranjang` — ubah jumlah, hapus item, ringkasan subtotal, ongkir, dan progres gratis ongkir.
- **Favorit** berbasis session: `/favorit` — tombol hati di kartu produk dan halaman detail, daftar produk favorit, badge jumlah di header.
- **Akun pelanggan**: `/masuk` (login), `/daftar` (registrasi), `/keluar` (logout) — validasi berbahasa Indonesia, opsi "ingat saya", menu akun di header desktop dan mobile. Nama & email pengguna yang login otomatis terisi di form checkout.
- **Checkout**: `/checkout` — data penerima, alamat pengiriman, metode pembayaran (transfer bank atau COD), validasi server dalam bahasa Indonesia, dan ringkasan pesanan.
- **Konfirmasi pesanan**: `/pesanan/{order_number}` — nomor pesanan, item, alamat, metode pembayaran, dan ringkasan pembayaran.
- **Navigasi mobile**: drawer menu, bottom nav, dan overlay pencarian.

> Produk masih berupa katalog statis di `app/Support/Catalog.php` (belum memakai tabel `products`), dan pesanan disimpan di tabel `orders` & `order_items`. Landing page masih dikurasi dari kode, belum bisa diatur dari panel admin. Akun pelanggan sudah tersedia, tetapi keranjang & favorit masih berbasis session; belum ada halaman profil/riwayat pesanan, panel admin, maupun integrasi payment gateway.

## Kebutuhan

- PHP 8.3+ dengan ekstensi `zip`, `pdo_sqlite`, `mbstring`, `openssl`
- Composer 2.x
- Node.js 22+ dan npm

## Menjalankan proyek

```bash
composer install
npm install
php artisan migrate
npm run build
php artisan serve
```

Buka <http://127.0.0.1:8000>.

Jika `.env` belum ada atau `APP_KEY` belum terisi:

```bash
copy .env.example .env
php artisan key:generate
php artisan migrate
```

Database default memakai SQLite (`database/database.sqlite`); buat file kosong bila belum ada.

### Mode pengembangan

```bash
composer run dev
```

atau jalankan dua terminal terpisah:

```bash
npm run dev
php artisan serve
```

### Akses dari HP di jaringan yang sama

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Lalu buka `http://<IP-laptop>:8000` dari browser HP (misalnya `http://192.168.1.10:8000`). Pastikan firewall mengizinkan port 8000.

## Pengujian & format kode

```bash
php artisan test --compact
php vendor/bin/pint --dirty
```

## Struktur penting

- `routes/web.php` — rute homepage, katalog, detail produk, autentikasi, favorit, keranjang, checkout, dan halaman pesanan
- `app/Support/Catalog.php` — data katalog, filter & pengurutan, kurasi landing page (promo, baru, andalan), panduan ukuran, konstanta ongkir
- `app/Support/Cart.php` — keranjang berbasis session (tambah, ubah, hapus, subtotal, ongkir, total)
- `app/Support/Wishlist.php` — favorit berbasis session (toggle, hapus, jumlah, daftar produk)
- `app/Http/Controllers/StorefrontController.php` — homepage (landing page terkurasi)
- `app/Http/Controllers/CatalogController.php` — halaman katalog dengan filter & pencarian
- `app/Http/Controllers/ProductController.php` — detail produk & produk terkait
- `app/Http/Controllers/AuthController.php` — login, registrasi, dan logout pelanggan
- `app/Http/Controllers/WishlistController.php` — halaman favorit & aksi toggle favorit
- `app/Http/Controllers/CartController.php` — tampilan & aksi keranjang
- `app/Http/Controllers/CheckoutController.php` — form checkout, validasi, pembuatan pesanan, halaman sukses
- `app/Models/Order.php`, `app/Models/OrderItem.php` — model pesanan
- `database/migrations/2026_12_22_000001_create_orders_and_order_items_tables.php` — tabel `orders` & `order_items`
- `resources/views/layouts/storefront.blade.php` — layout utama (title/meta dinamis, indeks pencarian, flash message)
- `resources/views/storefront/` — `home`, `catalog`, `product`, `wishlist`, `cart`, `checkout`, `order-success`, `auth/login`, `auth/register`, dan partial (`header`, `mobile-menu`, `mobile-nav`, `search`, `footer`, `product-card`, `flash`)
- `resources/views/components/logo.blade.php` — wordmark B&V
- `resources/views/components/wishlist-button.blade.php` — tombol hati favorit (dipakai di kartu produk & detail)
- `resources/css/app.css` — tema Tailwind v4 (warna, tipografi, komponen, form, animasi; font display Space Grotesk, font body Plus Jakarta Sans, token `tracking-label` 0.08em, angka tabular)
- `resources/js/app.js` — drawer mobile, overlay pencarian lintas halaman, filter kategori, reveal, status navigasi
- `lang/id/validation.php` — pesan validasi berbahasa Indonesia
- `public/images/` — aset gambar lokal
- `vite.config.js` — konfigurasi Vite dan font (Space Grotesk 700 & Plus Jakarta Sans 400/500/600 via Google Fonts)
- `tests/Feature/StorefrontHomeTest.php` — tes homepage / landing page
- `tests/Feature/CatalogPageTest.php` — tes katalog, filter, pencarian, dan pengurutan
- `tests/Feature/StorefrontCommerceTest.php` — tes detail produk, keranjang, checkout, dan pesanan
- `tests/Feature/WishlistTest.php` — tes halaman favorit, toggle favorit, dan badge header
- `tests/Feature/AuthTest.php` — tes login, registrasi, logout, dan menu akun

## Catatan

- Nama skrip npm `build`/`dev` di `package.json` memanggil `node node_modules/vite/bin/vite.js` secara langsung agar tetap jalan di path yang mengandung karakter `&`.
- Font diunduh saat build melalui plugin font Laravel Vite (`@fonts`), sehingga `npm run build` diperlukan sebelum membuka halaman.
- Setelah mengubah file Blade, jalankan `php artisan view:clear` bila perubahan belum terlihat.

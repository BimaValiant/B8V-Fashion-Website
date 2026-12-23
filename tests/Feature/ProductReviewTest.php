<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\ProductReview;
use App\Models\User;
use App\Support\MySizeAssist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_renders_star_summary_and_uniqlo_fit_rating_indicator(): void
    {
        ProductReview::factory()
            ->count(2)
            ->forProduct('oversized-cotton-tee', 'L', 'White')
            ->feelsTrueToSize()
            ->create(['rating' => 5]);

        ProductReview::factory()
            ->forProduct('oversized-cotton-tee', 'M', 'Black')
            ->feelsSlightlyLarge()
            ->create(['rating' => 4]);

        ProductReview::factory()
            ->forProduct('oversized-cotton-tee', 'M', 'White')
            ->feelsTrueToSize()
            ->create(['rating' => 4]);

        ProductReview::factory()
            ->forProduct('rust-bomber-jacket', 'L', 'Rust')
            ->feelsTooSmall()
            ->create(['rating' => 2]);

        $response = $this->get(route('products.show', 'oversized-cotton-tee'));

        $response->assertOk();
        $response->assertSee('4.5');
        $response->assertSee('(4 ulasan)');
        $response->assertSee('Indikator Kesesuaian Ukuran');
        $response->assertSee('Rata-rata: Pas');
        $response->assertSee('Terlalu Kecil');
        $response->assertSee('Terlalu Besar');
        $response->assertSee('style="left: 56.3%"', false);
        $response->assertSee('Pas di Badan (3)');
        $response->assertSee('75%');
        $response->assertSee('Terasa Besar (1)');
        $response->assertSee('25%');
        $response->assertSee('data-filtered-review-count="4"', false);
    }

    public function test_reviews_can_be_filtered_by_size_height_weight_and_fit_while_summary_stays_global(): void
    {
        ProductReview::factory()
            ->forProduct('oversized-cotton-tee', 'S', 'White')
            ->withBodyMeasurements(157, 48)
            ->feelsTooSmall()
            ->create(['title' => 'Ulasan Postur Mungil Ukuran S']);

        ProductReview::factory()
            ->forProduct('oversized-cotton-tee', 'M', 'Black')
            ->withBodyMeasurements(166, 60)
            ->feelsTrueToSize()
            ->create(['title' => 'Ulasan Proporsional Ukuran M']);

        ProductReview::factory()
            ->forProduct('oversized-cotton-tee', 'XL', 'Black')
            ->withBodyMeasurements(183, 82)
            ->feelsTooLarge()
            ->create(['title' => 'Ulasan Tinggi Besar Ukuran XL']);

        ProductReview::factory()
            ->forProduct('oversized-cotton-tee', 'M', 'White')
            ->withoutBodyMeasurements()
            ->feelsTrueToSize()
            ->create(['title' => 'Ulasan Tanpa Data Tinggi Berat']);

        $this->get(route('products.show', ['slug' => 'oversized-cotton-tee', 'ulasan_ukuran' => 'S']))
            ->assertOk()
            ->assertSee('data-filtered-review-count="1"', false)
            ->assertSee('dari 4 ulasan')
            ->assertSee('Ulasan Postur Mungil Ukuran S')
            ->assertDontSee('Ulasan Proporsional Ukuran M');

        $this->get(route('products.show', ['slug' => 'oversized-cotton-tee', 'ulasan_tinggi' => '160_169']))
            ->assertOk()
            ->assertSee('data-filtered-review-count="1"', false)
            ->assertSee('Ulasan Proporsional Ukuran M')
            ->assertDontSee('Ulasan Tanpa Data Tinggi Berat')
            ->assertDontSee('Ulasan Postur Mungil Ukuran S');

        $this->get(route('products.show', ['slug' => 'oversized-cotton-tee', 'ulasan_berat' => '75_up']))
            ->assertOk()
            ->assertSee('data-filtered-review-count="1"', false)
            ->assertSee('Ulasan Tinggi Besar Ukuran XL')
            ->assertDontSee('Ulasan Proporsional Ukuran M');

        $this->get(route('products.show', ['slug' => 'oversized-cotton-tee', 'ulasan_fit' => 'kecil']))
            ->assertOk()
            ->assertSee('data-filtered-review-count="1"', false)
            ->assertSee('Ulasan Postur Mungil Ukuran S')
            ->assertDontSee('Ulasan Tinggi Besar Ukuran XL');

        $this->get(route('products.show', ['slug' => 'oversized-cotton-tee', 'ulasan_ukuran' => 'L']))
            ->assertOk()
            ->assertSee('data-filtered-review-count="0"', false)
            ->assertSee('Tidak ada ulasan yang cocok.')
            ->assertSee('Tampilkan Semua Ulasan');
    }

    public function test_kids_product_filters_reviews_using_child_height_and_weight_ranges(): void
    {
        ProductReview::factory()
            ->forProduct('kids-denim-jacket', '4-5 th', 'Blue')
            ->withBodyMeasurements(110, 18)
            ->create(['title' => 'Ulasan Jaket Anak Kecil']);

        ProductReview::factory()
            ->forProduct('kids-denim-jacket', '8-9 th', 'Ecru')
            ->withBodyMeasurements(129, 28)
            ->create(['title' => 'Ulasan Jaket Anak 8 Tahun']);

        $this->get(route('products.show', [
            'slug' => 'kids-denim-jacket',
            'ulasan_tinggi' => '125_134',
            'ulasan_berat' => '26_32',
        ]))
            ->assertOk()
            ->assertSee('125–134 cm')
            ->assertSee('data-filtered-review-count="1"', false)
            ->assertSee('Ulasan Jaket Anak 8 Tahun')
            ->assertDontSee('Ulasan Jaket Anak Kecil');
    }

    public function test_reviews_can_be_sorted_and_ignore_invalid_query_parameters(): void
    {
        ProductReview::factory()
            ->forProduct('oversized-cotton-tee', 'M')
            ->create(['rating' => 2, 'title' => 'Ulasan Bintang Dua']);

        ProductReview::factory()
            ->forProduct('oversized-cotton-tee', 'L')
            ->create(['rating' => 5, 'title' => 'Ulasan Bintang Lima']);

        $this->get(route('products.show', ['slug' => 'oversized-cotton-tee', 'ulasan_urutkan' => 'rating_rendah']))
            ->assertOk()
            ->assertSeeInOrder(['Ulasan Bintang Dua', 'Ulasan Bintang Lima']);

        $this->get(route('products.show', ['slug' => 'oversized-cotton-tee', 'ulasan_urutkan' => 'rating_tinggi']))
            ->assertOk()
            ->assertSeeInOrder(['Ulasan Bintang Lima', 'Ulasan Bintang Dua']);

        $this->get(route('products.show', [
            'slug' => 'oversized-cotton-tee',
            'ulasan_ukuran' => ['M'],
            'ulasan_tinggi' => 'tidak-valid',
            'ulasan_urutkan' => 'sql-injection',
        ]))
            ->assertOk()
            ->assertSee('data-filtered-review-count="2"', false);
    }

    public function test_guest_can_submit_review_with_fit_score_and_body_measurements(): void
    {
        $response = $this->from(route('products.show', 'straight-leg-jeans'))
            ->post(route('reviews.store', 'straight-leg-jeans'), [
                'reviewer_name' => 'Clara T.',
                'rating' => 5,
                'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
                'purchased_size' => '30',
                'purchased_color' => 'Mid Blue',
                'reviewer_height' => 166,
                'reviewer_weight' => 61,
                'title' => 'Siluet lurus yang nyaman dipakai duduk',
                'comment' => 'Ukuran 30 pas di pinggang dan bahan denim-nya lembut sejak pemakaian pertama.',
            ]);

        $response->assertRedirect(route('products.show', 'straight-leg-jeans').'#ulasan');
        $response->assertSessionHas('status', 'Terima kasih! Ulasanmu berhasil ditambahkan.');

        $review = ProductReview::firstOrFail();

        $this->assertNull($review->user_id);
        $this->assertSame('straight-leg-jeans', $review->product_slug);
        $this->assertSame('Clara T.', $review->reviewer_name);
        $this->assertSame(5, $review->rating);
        $this->assertSame(ProductReview::FIT_TRUE_TO_SIZE, $review->fit_score);
        $this->assertSame('30', $review->purchased_size);
        $this->assertSame('Mid Blue', $review->purchased_color);
        $this->assertSame(166, $review->reviewer_height);
        $this->assertSame(61, $review->reviewer_weight);
        $this->assertFalse($review->is_verified_purchase);
    }

    public function test_authenticated_customer_with_matching_order_is_marked_as_verified_purchase(): void
    {
        $user = User::factory()->create([
            'name' => 'Rina Wijaya',
            'email' => 'rina@example.com',
        ]);

        $order = Order::create([
            'order_number' => 'BV-20261223-TEST1',
            'customer_name' => 'Rina Wijaya',
            'customer_phone' => '081234567890',
            'customer_email' => 'rina@example.com',
            'shipping_address' => 'Jl. Melati No. 10',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => 'transfer_bank',
            'subtotal' => 349000,
            'shipping_cost' => 0,
            'total' => 349000,
            'status' => 'completed',
        ]);

        $order->items()->create([
            'product_slug' => 'button-down-midi-dress',
            'product_name' => 'Button-Down Midi Dress',
            'color' => 'Burgundy',
            'sku' => 'BV-DRS-BRG',
            'size' => 'M',
            'unit_price' => 349000,
            'quantity' => 1,
            'line_total' => 349000,
        ]);

        $this->actingAs($user)
            ->post(route('reviews.store', 'button-down-midi-dress'), [
                'reviewer_name' => 'Rina W.',
                'rating' => 5,
                'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
                'purchased_size' => 'M',
                'purchased_color' => 'Burgundy',
                'reviewer_height' => 164,
                'reviewer_weight' => 56,
                'title' => 'Dress favorit untuk acara santai maupun rapi',
                'comment' => 'Potongannya pas di bahu dan panjangnya jatuh cantik di bawah lutut.',
            ])
            ->assertRedirect(route('products.show', 'button-down-midi-dress').'#ulasan');

        $review = ProductReview::firstOrFail();

        $this->assertSame($user->id, $review->user_id);
        $this->assertTrue($review->is_verified_purchase);

        $this->get(route('products.show', 'button-down-midi-dress'))
            ->assertOk()
            ->assertSee('Pembelian Terverifikasi');
    }

    public function test_all_size_accessory_accepts_review_without_fit_score(): void
    {
        $this->post(route('reviews.store', 'structured-mini-bag'), [
            'reviewer_name' => 'Karina S.',
            'rating' => 5,
            'purchased_size' => 'All Size',
            'purchased_color' => 'Tangerine',
            'title' => 'Tas mungil dengan struktur kokoh',
            'comment' => 'Muat ponsel, dompet kartu, dan kunci mobil tanpa mengubah bentuk tas.',
        ])->assertRedirect(route('products.show', 'structured-mini-bag').'#ulasan');

        $review = ProductReview::firstOrFail();

        $this->assertNull($review->fit_score);

        $this->get(route('products.show', 'structured-mini-bag'))
            ->assertOk()
            ->assertSee('Tas mungil dengan struktur kokoh')
            ->assertDontSee('Indikator Kesesuaian Ukuran');
    }

    public function test_store_validates_required_fields_and_product_constraints_with_indonesian_messages(): void
    {
        $this->from(route('products.show', 'button-down-midi-dress'))
            ->post(route('reviews.store', 'button-down-midi-dress'), [])
            ->assertRedirect(route('products.show', 'button-down-midi-dress'))
            ->assertSessionHasErrors([
                'reviewer_name' => 'Nama tampilan wajib diisi.',
                'rating' => 'Pilih rating bintang terlebih dahulu.',
                'fit_score' => 'Pilih penilaian kesesuaian ukuran.',
                'purchased_size' => 'Pilih ukuran yang dibeli.',
                'title' => 'Judul ulasan wajib diisi.',
                'comment' => 'Isi ulasan tidak boleh kosong.',
            ]);

        $this->from(route('products.show', 'button-down-midi-dress'))
            ->post(route('reviews.store', 'button-down-midi-dress'), [
                'reviewer_name' => 'Sinta',
                'rating' => 5,
                'fit_score' => 3,
                'purchased_size' => 'XXL',
                'purchased_color' => 'Neon Green',
                'reviewer_height' => 90,
                'title' => 'Judul singkat',
                'comment' => 'Terlalu',
            ])
            ->assertRedirect(route('products.show', 'button-down-midi-dress'))
            ->assertSessionHasErrors([
                'purchased_size' => 'Ukuran yang dipilih tidak tersedia untuk produk ini.',
                'purchased_color' => 'Warna yang dipilih tidak tersedia untuk produk ini.',
                'reviewer_height' => 'Tinggi badan minimal 140 cm.',
                'comment' => 'Ulasan minimal 10 karakter agar membantu pembeli lain.',
            ]);

        $this->assertSame(0, ProductReview::count());

        $this->post(route('reviews.store', 'produk-tidak-ada'), [
            'reviewer_name' => 'Sinta',
            'rating' => 5,
            'purchased_size' => 'M',
            'title' => 'Judul',
            'comment' => 'Ulasan cukup panjang.',
        ])->assertNotFound();
    }

    public function test_escapes_html_in_rendered_review_fields(): void
    {
        ProductReview::factory()
            ->forProduct('oversized-cotton-tee', 'M')
            ->create([
                'reviewer_name' => 'Budi <script>alert("name")</script>',
                'title' => 'Judul <img src=x onerror=alert(1)>',
                'comment' => 'Komentar <script>alert("xss")</script> tetap aman.',
            ]);

        $content = $this->get(route('products.show', 'oversized-cotton-tee'))
            ->assertOk()
            ->getContent();

        $this->assertIsString($content);
        $this->assertStringContainsString('&lt;script&gt;alert(', $content);
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $content);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $content);
    }

    public function test_mysize_profile_renders_one_click_review_filter_shortcut(): void
    {
        app(MySizeAssist::class)->saveProfile('adult', [
            'height' => 172,
            'weight' => 63,
            'body_type' => 'proporsional',
            'fit_preference' => 'standar',
        ]);

        $response = $this->get(route('products.show', 'oversized-cotton-tee'));

        $response->assertOk();
        $response->assertSee('Filter sesuai MySize (M)');
        $response->assertSee('ulasan_ukuran=M', false);
        $response->assertSee('ulasan_tinggi=170_179', false);
        $response->assertSee('ulasan_berat=55_64', false);
    }
}

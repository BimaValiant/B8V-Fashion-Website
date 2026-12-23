<?php

namespace Database\Seeders;

use App\Models\ProductReview;
use Illuminate\Database\Seeder;

class ProductReviewSeeder extends Seeder
{
    /**
     * Seed sample product reviews with UNIQLO-style fit feedback and reviewer body metrics.
     */
    public function run(): void
    {
        $reviews = [
            [
                'product_slug' => 'oversized-cotton-tee',
                'reviewer_name' => 'Dimas P.',
                'rating' => 5,
                'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
                'purchased_size' => 'L',
                'purchased_color' => 'White',
                'reviewer_height' => 175,
                'reviewer_weight' => 71,
                'title' => 'Potongan oversized-nya pas dan tidak kebesaran',
                'comment' => 'Drop shoulder-nya jatuh rapi di bahu. Bahan katunnya cukup tebal sehingga warna putihnya tidak menerawang.',
                'is_verified_purchase' => true,
            ],
            [
                'product_slug' => 'oversized-cotton-tee',
                'reviewer_name' => 'Raka A.',
                'rating' => 5,
                'fit_score' => ProductReview::FIT_SLIGHTLY_LARGE,
                'purchased_size' => 'M',
                'purchased_color' => 'Black',
                'reviewer_height' => 168,
                'reviewer_weight' => 60,
                'title' => 'Nyaman buat harian, siluet agak longgar',
                'comment' => 'Biasa pakai M dan di kaos ini terasa sedikit lega sesuai gaya boxy. Sudah dicuci dua kali kerahnya tetap rapi.',
                'is_verified_purchase' => true,
            ],
            [
                'product_slug' => 'oversized-cotton-tee',
                'reviewer_name' => 'Nadia K.',
                'rating' => 4,
                'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
                'purchased_size' => 'S',
                'purchased_color' => 'White',
                'reviewer_height' => 158,
                'reviewer_weight' => 49,
                'title' => 'Adem dipakai layering dengan kemeja',
                'comment' => 'Ukuran S jatuhnya pas untuk badan mungil yang ingin tampilan santai. Bahannya lembut sejak pertama dipakai.',
                'is_verified_purchase' => false,
            ],
            [
                'product_slug' => 'button-down-midi-dress',
                'reviewer_name' => 'Rina W.',
                'rating' => 5,
                'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
                'purchased_size' => 'M',
                'purchased_color' => 'Burgundy',
                'reviewer_height' => 164,
                'reviewer_weight' => 56,
                'title' => 'Warna burgundy-nya elegan dan jatuhnya rapi',
                'comment' => 'Panjang midi-nya pas di bawah lutut untuk tinggi 164 cm. Kancing depannya kokoh dan lingkar dada terasa nyaman.',
                'is_verified_purchase' => true,
            ],
            [
                'product_slug' => 'button-down-midi-dress',
                'reviewer_name' => 'Sinta M.',
                'rating' => 4,
                'fit_score' => ProductReview::FIT_SLIGHTLY_SMALL,
                'purchased_size' => 'L',
                'purchased_color' => 'Red',
                'reviewer_height' => 170,
                'reviewer_weight' => 68,
                'title' => 'Potongan pinggangnya rapi, agak pas di dada',
                'comment' => 'Bahannya adem dan warnanya cerah. Untuk yang dadanya agak berisi sebaiknya cek tabel lingkar dada terlebih dahulu.',
                'is_verified_purchase' => true,
            ],
            [
                'product_slug' => 'straight-leg-jeans',
                'reviewer_name' => 'Clara T.',
                'rating' => 5,
                'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
                'purchased_size' => '30',
                'purchased_color' => 'Mid Blue',
                'reviewer_height' => 166,
                'reviewer_weight' => 61,
                'title' => 'Siluet kaki langsung terlihat jenjang',
                'comment' => 'Ukuran 30 pas di pinggang tanpa perlu ikat pinggang. Denim-nya tidak kaku saat dipakai duduk lama.',
                'is_verified_purchase' => true,
            ],
            [
                'product_slug' => 'straight-leg-jeans',
                'reviewer_name' => 'Maya L.',
                'rating' => 5,
                'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
                'purchased_size' => '28',
                'purchased_color' => 'Ecru',
                'reviewer_height' => 159,
                'reviewer_weight' => 50,
                'title' => 'Warna ecru bersih dan mudah dipadupadankan',
                'comment' => 'Pinggang 28 pas di badan, panjangnya hanya perlu dilipat sedikit untuk tinggi 159 cm.',
                'is_verified_purchase' => false,
            ],
            [
                'product_slug' => 'rust-bomber-jacket',
                'reviewer_name' => 'Fajar H.',
                'rating' => 5,
                'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
                'purchased_size' => 'L',
                'purchased_color' => 'Rust',
                'reviewer_height' => 177,
                'reviewer_weight' => 74,
                'title' => 'Ringan tapi hangat buat malam hari',
                'comment' => 'Ukuran L masih menyisakan ruang yang nyaman untuk hoodie tipis di dalamnya. Warna rust-nya unik.',
                'is_verified_purchase' => true,
            ],
            [
                'product_slug' => 'pleated-wide-pants',
                'reviewer_name' => 'Anisa R.',
                'rating' => 5,
                'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
                'purchased_size' => 'M',
                'purchased_color' => 'Black',
                'reviewer_height' => 163,
                'reviewer_weight' => 55,
                'title' => 'Flowy dan rapi buat ke kantor',
                'comment' => 'Lipatan depannya jatuh lurus dan tidak gampang kusut seharian.',
                'is_verified_purchase' => true,
            ],
            [
                'product_slug' => 'kids-denim-jacket',
                'reviewer_name' => 'Putri D.',
                'rating' => 5,
                'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
                'purchased_size' => '6-7 th',
                'purchased_color' => 'Blue',
                'reviewer_height' => 121,
                'reviewer_weight' => 23,
                'title' => 'Denim lembut untuk anak aktif',
                'comment' => 'Anak saya tinggi 121 cm pakai ukuran 6-7 th pas di bahu dan lengan masih leluasa untuk bergerak.',
                'is_verified_purchase' => true,
            ],
            [
                'product_slug' => 'structured-mini-bag',
                'reviewer_name' => 'Karina S.',
                'rating' => 5,
                'fit_score' => null,
                'purchased_size' => 'All Size',
                'purchased_color' => 'Tangerine',
                'reviewer_height' => null,
                'reviewer_weight' => null,
                'title' => 'Kecil tapi muat HP, dompet kartu, dan lip tint',
                'comment' => 'Bentuknya kokoh dan jahitannya sangat rapi. Warna tangerine-nya jadi statement untuk outfit hitam-putih.',
                'is_verified_purchase' => true,
            ],
        ];

        foreach ($reviews as $review) {
            ProductReview::updateOrCreate(
                [
                    'product_slug' => $review['product_slug'],
                    'reviewer_name' => $review['reviewer_name'],
                    'title' => $review['title'],
                ],
                $review,
            );
        }
    }
}

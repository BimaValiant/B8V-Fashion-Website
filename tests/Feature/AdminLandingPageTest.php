<?php

namespace Tests\Feature;

use App\Models\LandingPageSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminLandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_admin_cannot_access_landing_page_admin(): void
    {
        $this->get(route('admin.landing-page.edit'))->assertRedirect(route('login'));

        $regularUser = User::factory()->create(['is_admin' => false]);

        $this->actingAs($regularUser)
            ->get(route('admin.landing-page.edit'))
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->put(route('admin.landing-page.update'), [])
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->post(route('admin.landing-page.reset'))
            ->assertForbidden();
    }

    public function test_admin_can_update_hero_lookbook_palette_and_about_and_sync_to_home(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.landing-page.edit'))
            ->assertOk()
            ->assertSee('Kelola Landing Page')
            ->assertSee('Koleksi Terbaru 2026')
            ->assertSee('Satu warna berani, sisanya netral')
            ->assertSee('Pakaian harian yang pas dipakai setiap hari');

        $heroFile = UploadedFile::fake()->image('hero-ramadan.jpg', 1200, 1500);
        $tileFile = UploadedFile::fake()->image('lookbook-linen.webp', 720, 960);

        $response = $this->actingAs($admin)->put(route('admin.landing-page.update'), [
            'hero_eyebrow' => 'Kapsul Akhir Tahun 2026',
            'hero_title' => "Linen\nCapsule",
            'hero_description' => 'Siluet linen ringan dengan warna bumi yang mudah dipadukan.',
            'hero_image_file' => $heroFile,
            'hero_image' => 'images/hero.jpg',
            'hero_image_alt' => 'Koleksi kapsul linen B&V',
            'hero_image_position' => 'object-[50%_20%]',
            'hero_primary_cta_label' => 'Belanja Kapsul',
            'hero_primary_cta_url' => '/katalog?koleksi=baru',
            'hero_secondary_cta_label' => 'Lihat Lookbook',
            'hero_secondary_cta_url' => '#lookbook',

            'lookbook_eyebrow' => 'Lookbook Musim Baru',
            'lookbook_title' => 'Tekstur alami, siluet santai',
            'lookbook_description' => 'Paduan linen dan katun combed untuk suasana santai hingga semi-formal.',
            'palette_label' => 'Warna Unggulan',
            'palette_items' => [
                ['name' => 'Terracotta', 'hex' => '#b55239'],
                ['name' => 'Olive Gelap', 'hex' => '#4a553b'],
            ],
            'lookbook_tiles' => [
                [
                    'eyebrow' => 'Pilihan',
                    'name' => 'Linen Wanita',
                    'filter' => 'wanita',
                    'url' => '',
                    'image' => 'images/lookbook.jpg',
                    'position' => 'object-[50%_18%]',
                ],
                [
                    'eyebrow' => 'Kurasi',
                    'name' => 'Koleksi Baru',
                    'filter' => 'custom',
                    'url' => '/katalog?koleksi=baru',
                    'image' => 'images/categories/pria.jpg',
                    'position' => 'object-[50%_22%]',
                ],
            ],
            'lookbook_tile_files' => [
                0 => $tileFile,
            ],
            'lookbook_callout_eyebrow' => 'Inspirasi Harian',
            'lookbook_callout_text' => 'Temukan padu padan lengkap dari stylist internal kami.',
            'lookbook_callout_cta_label' => 'Buka StyleHint',
            'lookbook_callout_cta_url' => '/stylehint',

            'about_eyebrow' => 'Cerita Kami',
            'about_title' => 'Dirancang di Jakarta untuk iklim tropis',
            'about_description' => 'Setiap potongan diuji untuk kenyamanan harian dan daya tahan jangka panjang.',
            'about_points' => [
                [
                    'title' => 'Serat Alami Bernapas',
                    'text' => 'Menggunakan linen dan katun combed pilihan yang tetap sejuk.',
                ],
                [
                    'title' => 'Garansi Tukar Ukuran',
                    'text' => 'Proses tukar ukuran mudah langsung dari halaman pesanan akun.',
                ],
            ],
        ]);

        $response->assertRedirect(route('admin.landing-page.edit'));

        $setting = LandingPageSetting::query()->firstOrFail();
        $this->assertStringStartsWith('storage/landing-page/', $setting->hero_image);
        $heroRelative = substr($setting->hero_image, strlen('storage/'));
        Storage::disk('public')->assertExists($heroRelative);

        $tileImage = $setting->lookbook_tiles[0]['image'];
        $this->assertStringStartsWith('storage/landing-page/', $tileImage);
        $tileRelative = substr($tileImage, strlen('storage/'));
        Storage::disk('public')->assertExists($tileRelative);

        $home = $this->get(route('home'));
        $home->assertOk();

        // Hero
        $home->assertSee('Kapsul Akhir Tahun 2026');
        $home->assertSee('Linen');
        $home->assertSee('Capsule');
        $home->assertSee('Siluet linen ringan dengan warna bumi yang mudah dipadukan.');
        $home->assertSee('Belanja Kapsul');
        $home->assertSee($setting->hero_image, false);

        // Lookbook & Palette
        $home->assertSee('Lookbook Musim Baru');
        $home->assertSee('Tekstur alami, siluet santai');
        $home->assertSee('Warna Unggulan');
        $home->assertSee('Terracotta');
        $home->assertSee('#b55239');
        $home->assertSee('Olive Gelap');
        $home->assertSee('Linen Wanita');
        $home->assertSee($tileImage, false);
        $home->assertSee('/katalog?koleksi=baru');
        $home->assertSee('Inspirasi Harian');
        $home->assertSee('Buka StyleHint');

        // Tentang B&V
        $home->assertSee('Cerita Kami');
        $home->assertSee('Dirancang di Jakarta untuk iklim tropis');
        $home->assertSee('Serat Alami Bernapas');
        $home->assertSee('Garansi Tukar Ukuran');

        // Reset restores defaults and deletes managed uploaded files
        $this->actingAs($admin)
            ->post(route('admin.landing-page.reset'))
            ->assertRedirect(route('admin.landing-page.edit'));

        Storage::disk('public')->assertMissing($heroRelative);
        Storage::disk('public')->assertMissing($tileRelative);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Koleksi Terbaru 2026')
            ->assertSee('Satu warna berani, sisanya netral')
            ->assertSee('Burgundy')
            ->assertSee('Bahan Pilihan');
    }

    public function test_admin_landing_page_validates_hex_colors_and_custom_urls(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.landing-page.edit'))
            ->put(route('admin.landing-page.update'), [
                'hero_eyebrow' => 'Koleksi 2026',
                'hero_title' => 'Everyday Edit',
                'hero_description' => 'Deskripsi hero.',
                'hero_image' => 'images/hero.jpg',
                'hero_image_alt' => 'Alt hero',
                'hero_image_position' => 'object-[50%_24%]',
                'hero_primary_cta_label' => 'Belanja',
                'hero_primary_cta_url' => '/katalog',
                'lookbook_eyebrow' => 'Lookbook',
                'lookbook_title' => 'Judul Lookbook',
                'lookbook_description' => 'Deskripsi Lookbook',
                'palette_label' => 'Palet',
                'palette_items' => [
                    ['name' => 'Burgundy', 'hex' => 'bukan-hex'],
                ],
                'lookbook_tiles' => [
                    [
                        'eyebrow' => 'Koleksi',
                        'name' => 'Wanita',
                        'filter' => 'wanita',
                        'image' => 'images/lookbook.jpg',
                        'position' => 'object-[50%_20%]',
                    ],
                ],
                'about_eyebrow' => 'Tentang B&V',
                'about_title' => 'Judul Tentang',
                'about_description' => 'Deskripsi Tentang',
                'about_points' => [
                    ['title' => 'Bahan', 'text' => 'Katun combed.'],
                ],
            ])
            ->assertRedirect(route('admin.landing-page.edit'))
            ->assertSessionHasErrors('palette_items.0.hex');
    }

    public function test_admin_can_curate_arc_showcase_products_and_lumina_editorial_slides(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.landing-page.edit'))
            ->assertOk()
            ->assertSee('Produk Spotlight Arc Showcase')
            ->assertSee('Slide Editorial Lumina Slider')
            ->assertSee('Lumina Silhouette');

        $luminaFile = UploadedFile::fake()->image('lumina-night.webp', 1200, 750);

        $response = $this->actingAs($admin)->put(route('admin.landing-page.update'), [
            'hero_eyebrow' => 'Koleksi Terbaru 2026',
            'hero_title' => "Everyday\nEdit",
            'hero_description' => 'Deskripsi hero.',
            'hero_image' => 'images/hero.jpg',
            'hero_image_alt' => 'Alt hero',
            'hero_image_position' => 'object-[50%_24%]',
            'hero_primary_cta_label' => 'Belanja',
            'hero_primary_cta_url' => '/katalog',
            'lookbook_eyebrow' => 'Lookbook',
            'lookbook_title' => 'Judul Lookbook',
            'lookbook_description' => 'Deskripsi Lookbook',
            'palette_label' => 'Palet',
            'palette_items' => [
                ['name' => 'Burgundy', 'hex' => '#8e1f2f'],
            ],
            'lookbook_tiles' => [
                [
                    'eyebrow' => 'Koleksi',
                    'name' => 'Wanita',
                    'filter' => 'wanita',
                    'image' => 'images/lookbook.jpg',
                    'position' => 'object-[50%_20%]',
                ],
            ],
            'about_eyebrow' => 'Tentang B&V',
            'about_title' => 'Judul Tentang',
            'about_description' => 'Deskripsi Tentang',
            'about_points' => [
                ['title' => 'Bahan', 'text' => 'Katun combed.'],
            ],
            'arc_product_slugs' => [
                'structured-mini-bag',
                'classic-baseball-cap',
                'minimalist-round-watch',
            ],
            'lumina_slides' => [
                [
                    'eyebrow' => 'B&V Archive · 2026',
                    'title' => 'Nocturne Leather & Cotton',
                    'subtitle' => 'Siluet malam berpotongan tajam dari studio Jakarta.',
                    'image' => 'images/lookbook.jpg',
                    'position' => 'object-[50%_22%]',
                    'cta_label' => 'Lihat Kapsul Malam',
                    'cta_url' => '/katalog?koleksi=terbatas',
                ],
            ],
            'lumina_slide_files' => [
                0 => $luminaFile,
            ],
        ]);

        $response->assertRedirect(route('admin.landing-page.edit'));

        $setting = LandingPageSetting::query()->firstOrFail();
        $this->assertSame(
            ['structured-mini-bag', 'classic-baseball-cap', 'minimalist-round-watch'],
            $setting->arc_product_slugs,
        );
        $slideImage = $setting->lumina_slides[0]['image'];
        $this->assertStringStartsWith('storage/landing-page/', $slideImage);
        $slideRelative = substr($slideImage, strlen('storage/'));
        Storage::disk('public')->assertExists($slideRelative);

        // Reflects immediately on both /try-the-look and /
        $this->get(route('try-look'))
            ->assertOk()
            ->assertSee('Structured Mini Bag')
            ->assertSee('Minimalist Round Watch')
            ->assertSee('Nocturne Leather & Cotton')
            ->assertSee('Lihat Kapsul Malam')
            ->assertSee($slideImage, false)
            ->assertDontSee('Lumina Silhouette');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Structured Mini Bag')
            ->assertSee('Classic Baseball Cap');

        // Rejects unknown catalog slug
        $this->actingAs($admin)
            ->from(route('admin.landing-page.edit'))
            ->put(route('admin.landing-page.update'), [
                'hero_eyebrow' => 'Koleksi 2026',
                'hero_title' => 'Everyday Edit',
                'hero_description' => 'Deskripsi hero.',
                'hero_image' => 'images/hero.jpg',
                'hero_image_alt' => 'Alt hero',
                'hero_image_position' => 'object-[50%_24%]',
                'hero_primary_cta_label' => 'Belanja',
                'hero_primary_cta_url' => '/katalog',
                'lookbook_eyebrow' => 'Lookbook',
                'lookbook_title' => 'Judul Lookbook',
                'lookbook_description' => 'Deskripsi Lookbook',
                'palette_label' => 'Palet',
                'palette_items' => [['name' => 'Burgundy', 'hex' => '#8e1f2f']],
                'lookbook_tiles' => [['eyebrow' => 'Koleksi', 'name' => 'Wanita', 'filter' => 'wanita', 'image' => 'images/lookbook.jpg', 'position' => 'object-[50%_20%]']],
                'about_eyebrow' => 'Tentang B&V',
                'about_title' => 'Judul Tentang',
                'about_description' => 'Deskripsi Tentang',
                'about_points' => [['title' => 'Bahan', 'text' => 'Katun combed.']],
                'arc_product_slugs' => ['produk-fiktif-tidak-ada'],
            ])
            ->assertRedirect(route('admin.landing-page.edit'))
            ->assertSessionHasErrors('arc_product_slugs.0');

        // Reset restores defaults and removes uploaded Lumina image
        $this->actingAs($admin)
            ->post(route('admin.landing-page.reset'))
            ->assertRedirect(route('admin.landing-page.edit'));

        Storage::disk('public')->assertMissing($slideRelative);
        $this->get(route('try-look'))
            ->assertOk()
            ->assertSee('Lumina Silhouette');
    }
}

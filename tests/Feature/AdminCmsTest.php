<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\RestockNotification;
use App\Models\User;
use App\Models\WishlistItem;
use App\Support\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_authenticates_admin_and_rejects_regular_user(): void
    {
        $regularUser = User::factory()->create([
            'email' => 'pembeli@example.com',
            'password' => Hash::make('password123'),
        ]);

        $admin = User::factory()->admin()->create([
            'email' => 'admin@bv.id',
            'password' => Hash::make('password123'),
        ]);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Masuk ke Panel Admin');

        $this->from(route('admin.login'))
            ->post(route('admin.login.attempt'), [
                'email' => 'pembeli@example.com',
                'password' => 'password123',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post(route('admin.login.attempt'), [
            'email' => 'admin@bv.id',
            'password' => 'password123',
        ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_can_create_new_product_and_it_appears_on_storefront(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Tambah produk baru.');

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Linen Relaxed Shirt',
                'slug' => 'linen-relaxed-shirt',
                'category' => 'pria',
                'chart' => 'top',
                'description' => 'Kemeja linen ringan untuk cuaca hangat.',
                'keywords' => 'kemeja linen pria',
                'price' => 359000,
                'badge' => 'Baru',
                'sizes_input' => 'S, M, L, XL',
                'variant_color' => 'Ecru',
                'variant_hex' => '#efece7',
                'variant_sku' => 'BV-LNN-ECR',
                'variant_stock' => 5,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $product = Product::where('slug', 'linen-relaxed-shirt')->firstOrFail();

        $this->assertSame('Linen Relaxed Shirt', $product->name);
        $this->assertSame(20, $product->variants()->firstOrFail()->stock);

        $this->get(route('products.show', 'linen-relaxed-shirt'))
            ->assertOk()
            ->assertSee('Linen Relaxed Shirt')
            ->assertSee('Rp 359.000')
            ->assertSee('BV-LNN-ECR');
    }

    public function test_admin_can_upload_and_replace_product_image_file(): void
    {
        Storage::fake('public');
        Catalog::syncDefaultDefinitionsToDatabase();
        $admin = User::factory()->admin()->create();

        $file = UploadedFile::fake()->image('kemeja-linen.jpg', 800, 1000);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Linen Upload Shirt',
                'slug' => 'linen-upload-shirt',
                'category' => 'pria',
                'chart' => 'top',
                'description' => 'Kemeja linen dengan foto upload.',
                'price' => 399000,
                'sizes_input' => 'S, M, L',
                'variant_color' => 'Sand',
                'variant_hex' => '#d8c9b6',
                'variant_sku' => 'BV-LUP-SND',
                'variant_stock' => 4,
                'variant_image_file' => $file,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $product = Product::where('slug', 'linen-upload-shirt')->with('variants')->firstOrFail();
        $variant = $product->variants->firstOrFail();

        $this->assertStringStartsWith('storage/products/', $variant->image);
        $firstRelative = substr($variant->image, strlen('storage/'));
        Storage::disk('public')->assertExists($firstRelative);

        $catalogProduct = Catalog::find('linen-upload-shirt');
        $this->assertNotNull($catalogProduct);
        $this->assertSame($variant->image, $catalogProduct['image']);

        $this->get(route('products.show', 'linen-upload-shirt'))
            ->assertOk()
            ->assertSee($variant->image);

        // Replace variant image via edit form
        $replacement = UploadedFile::fake()->image('kemeja-baru.png', 800, 1000);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'is_active' => '1',
                'variants' => [
                    $variant->id => [
                        'size_stock' => ['S' => 2, 'M' => 3, 'L' => 4],
                        'image_file' => $replacement,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $variant->refresh();
        $this->assertStringStartsWith('storage/products/', $variant->image);
        $secondRelative = substr($variant->image, strlen('storage/'));
        $this->assertNotSame($firstRelative, $secondRelative);
        Storage::disk('public')->assertMissing($firstRelative);
        Storage::disk('public')->assertExists($secondRelative);

        // Reject invalid non-image upload
        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Produk Invalid',
                'category' => 'pria',
                'description' => 'Deskripsi.',
                'price' => 199000,
                'sizes_input' => 'M',
                'variant_color' => 'Black',
                'variant_hex' => '#141312',
                'variant_sku' => 'BV-INV-001',
                'variant_stock' => 2,
                'variant_image_file' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('variant_image_file');
    }

    public function test_admin_returns_index_lists_and_filters_return_requests(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::create([
            'order_number' => 'BV-20261223-RET01',
            'customer_name' => 'Rina',
            'customer_phone' => '081234567890',
            'shipping_address' => 'Jl. Melati No. 1',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => 'cod',
            'subtotal' => 149000,
            'shipping_cost' => 25000,
            'total' => 174000,
            'status' => 'completed',
        ]);
        $item = $order->items()->create([
            'product_slug' => 'oversized-cotton-tee',
            'product_name' => 'Oversized Cotton Tee',
            'color' => 'White',
            'sku' => 'BV-TEE-WHT',
            'size' => 'M',
            'unit_price' => 149000,
            'quantity' => 1,
            'line_total' => 149000,
        ]);

        OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'type' => OrderReturnRequest::TYPE_EXCHANGE,
            'requested_size' => 'L',
            'quantity' => 1,
            'reason' => 'size_too_small',
            'status' => OrderReturnRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.returns.index'))
            ->assertOk()
            ->assertSee('BV-20261223-RET01')
            ->assertSee('Tukar Ukuran');

        $this->actingAs($admin)
            ->get(route('admin.returns.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Belum ada pengajuan retur atau tukar ukuran.');
    }

    public function test_admin_dashboard_and_products_connect_to_live_storefront_categories_restock_and_reviews(): void
    {
        Mail::fake();
        Catalog::syncDefaultDefinitionsToDatabase();
        $admin = User::factory()->admin()->create();

        // Dashboard renders live promo, trending, categories, and storefront products.
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Trending di Toko')
            ->assertSee('Kategori Website')
            ->assertSee('Katalog Produk Live')
            ->assertSee('Lihat di Website');

        // Filter products by category & search query in admin.
        $this->actingAs($admin)
            ->get(route('admin.products.index', ['kategori' => 'wanita']))
            ->assertOk()
            ->assertSee('Button-Down Midi Dress')
            ->assertDontSee('Oversized Cotton Tee');

        $this->actingAs($admin)
            ->get(route('admin.products.index', ['q' => 'BV-TEE-WHT']))
            ->assertOk()
            ->assertSee('Oversized Cotton Tee')
            ->assertDontSee('Button-Down Midi Dress');

        // Restock alerts page & 1-click dispatch.
        RestockNotification::factory()
            ->forVariant('oversized-cotton-tee', 'BV-TEE-WHT', 'White', 'M')
            ->create(['email' => 'pelanggan@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.restock.index'))
            ->assertOk()
            ->assertSee('pelanggan@example.com');

        $this->actingAs($admin)
            ->post(route('admin.restock.dispatch'))
            ->assertRedirect(route('admin.restock.index'))
            ->assertSessionHas('status', 'Berhasil mengirim 1 email notifikasi restock.');

        // Reviews moderation page.
        $review = ProductReview::factory()
            ->forProduct('oversized-cotton-tee', 'M')
            ->create(['title' => 'Ulasan Untuk Moderasi']);

        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Ulasan Untuk Moderasi');

        $this->actingAs($admin)
            ->delete(route('admin.reviews.destroy', $review))
            ->assertRedirect();

        $this->assertDatabaseMissing('product_reviews', ['id' => $review->id]);
    }

    public function test_admin_can_add_and_delete_color_variants_on_product_edit(): void
    {
        Storage::fake('public');
        Catalog::syncDefaultDefinitionsToDatabase();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Merino Knit Cardigan',
                'slug' => 'merino-knit-cardigan',
                'category' => 'wanita',
                'chart' => 'top',
                'description' => 'Kardigan rajut ringan.',
                'price' => 429000,
                'sizes_input' => 'S, M, L',
                'variant_color' => 'Oat',
                'variant_hex' => '#e8dfd3',
                'variant_sku' => 'BV-MRN-OAT',
                'variant_stock' => 3,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $product = Product::where('slug', 'merino-knit-cardigan')->with('variants')->firstOrFail();
        $oatVariant = $product->variants->firstOrFail();

        // With 1 variant, edit page shows single-variant guard and add-variant form
        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Tambah varian warna baru')
            ->assertSee('Hapus Produk Permanen')
            ->assertSee('Varian utama');

        // Reject deleting the sole remaining variant
        $this->actingAs($admin)
            ->delete(route('admin.products.variants.destroy', [$product, $oatVariant]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasErrors('variant');

        $this->assertDatabaseHas('product_variants', ['id' => $oatVariant->id]);

        // Reject duplicate SKU (case-insensitive)
        $this->actingAs($admin)
            ->from(route('admin.products.edit', $product))
            ->post(route('admin.products.variants.store', $product), [
                'color' => 'Cream',
                'hex' => '#f5f0e6',
                'sku' => 'bv-mrn-oat',
                'size_stock' => ['S' => 1, 'M' => 1, 'L' => 1],
            ])
            ->assertSessionHasErrors('sku');

        // Add new color variant with uploaded image
        $navyPhoto = UploadedFile::fake()->image('cardigan-navy.jpg', 800, 1000);

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'color' => 'Navy',
                'hex' => '#1e293b',
                'sku' => 'bv-mrn-nvy',
                'size_stock' => ['S' => 2, 'M' => 4, 'L' => 1],
                'image_file' => $navyPhoto,
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('status');

        $navyVariant = ProductVariant::where('sku', 'BV-MRN-NVY')->firstOrFail();
        $this->assertSame('Navy', $navyVariant->color);
        $this->assertSame(7, $navyVariant->stock);
        $this->assertStringStartsWith('storage/products/', $navyVariant->image);

        $navyRelative = substr($navyVariant->image, strlen('storage/'));
        Storage::disk('public')->assertExists($navyRelative);

        // New variant appears on storefront
        $this->get(route('products.show', 'merino-knit-cardigan'))
            ->assertOk()
            ->assertSee('BV-MRN-NVY')
            ->assertSee('Navy');

        // Edit page now offers Hapus Varian buttons
        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Hapus Varian');

        // Mismatched product/variant returns 404
        $otherProduct = Product::where('slug', 'oversized-cotton-tee')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.products.variants.destroy', [$otherProduct, $navyVariant]))
            ->assertNotFound();

        // Delete Navy variant and verify image cleanup
        $this->actingAs($admin)
            ->delete(route('admin.products.variants.destroy', [$product, $navyVariant]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('product_variants', ['id' => $navyVariant->id]);
        Storage::disk('public')->assertMissing($navyRelative);

        $freshProduct = Catalog::find('merino-knit-cardigan');
        $this->assertCount(1, $freshProduct['variants']);
    }

    public function test_admin_can_delete_product_and_clean_up_variants_images_and_related_records(): void
    {
        Storage::fake('public');
        Catalog::syncDefaultDefinitionsToDatabase();
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();

        $photo = UploadedFile::fake()->image('jaket-hapus.jpg', 800, 1000);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Jaket Sementara',
                'slug' => 'jaket-sementara',
                'category' => 'pria',
                'chart' => 'top',
                'description' => 'Produk yang akan dihapus.',
                'price' => 499000,
                'sizes_input' => 'M, L',
                'variant_color' => 'Charcoal',
                'variant_hex' => '#2b2b2b',
                'variant_sku' => 'BV-TMP-CHR',
                'variant_stock' => 4,
                'variant_image_file' => $photo,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $product = Product::where('slug', 'jaket-sementara')->with('variants')->firstOrFail();
        $variant = $product->variants->firstOrFail();
        $relativeImage = substr($variant->image, strlen('storage/'));
        Storage::disk('public')->assertExists($relativeImage);

        WishlistItem::create([
            'user_id' => $customer->id,
            'product_slug' => 'jaket-sementara',
        ]);

        RestockNotification::factory()
            ->forVariant('jaket-sementara', 'BV-TMP-CHR', 'Charcoal', 'M')
            ->create(['email' => 'pembeli@example.com']);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Produk Jaket Sementara berhasil dihapus.');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_variants', ['product_id' => $product->id]);
        $this->assertDatabaseMissing('wishlist_items', ['product_slug' => 'jaket-sementara']);
        $this->assertDatabaseMissing('restock_notifications', ['product_slug' => 'jaket-sementara']);
        Storage::disk('public')->assertMissing($relativeImage);

        $this->assertNull(Catalog::find('jaket-sementara'));
        $this->get(route('products.show', 'jaket-sementara'))->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StyleHintLook;
use App\Models\User;
use App\Support\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminStyleHintAndFlashSaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_stylehint_or_flash_sale_admin(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get(route('admin.stylehint.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.flash-sale.index'))->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_stylehint_look_and_sync_to_storefront(): void
    {
        Catalog::ensureDatabaseSeeded();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.stylehint.index'))
            ->assertOk()
            ->assertSee('City Burgundy Statement');

        $product = Product::query()->where('slug', 'oversized-cotton-tee')->with('variants')->firstOrFail();
        $sku = $product->variants->firstOrFail()->sku;

        $createResponse = $this->actingAs($admin)->post(route('admin.stylehint.store'), [
            'title' => 'Minimalist Studio Look',
            'slug' => 'minimalist-studio-look',
            'eyebrow' => 'StyleHint · Look 07',
            'category' => 'pria',
            'stylist_name' => 'Bima',
            'model_height' => '179 cm',
            'occasion' => 'Ngantor santai',
            'description' => 'Paduan kaos esensial dengan siluet santai untuk aktivitas harian.',
            'image' => 'images/lookbook.jpg',
            'image_position' => 'object-[50%_22%]',
            'is_active' => '1',
            'items' => [
                [
                    'role' => 'Atasan',
                    'slug' => $product->slug,
                    'sku' => $sku,
                    'model_size' => 'L',
                    'x' => 45,
                    'y' => 40,
                ],
            ],
        ]);

        $look = StyleHintLook::query()->where('slug', 'minimalist-studio-look')->firstOrFail();
        $createResponse->assertRedirect(route('admin.stylehint.edit', $look));

        $this->get(route('stylehint.index'))
            ->assertOk()
            ->assertSee('Minimalist Studio Look');

        $this->get(route('stylehint.show', $look->slug))
            ->assertOk()
            ->assertSee('Minimalist Studio Look')
            ->assertSee('Bima');

        $this->actingAs($admin)->put(route('admin.stylehint.update', $look), [
            'title' => 'Minimalist Studio Look Edited',
            'slug' => 'minimalist-studio-look',
            'eyebrow' => 'StyleHint · Look 07',
            'category' => 'pria',
            'stylist_name' => 'Bima',
            'model_height' => '179 cm',
            'occasion' => 'Ngantor santai',
            'description' => 'Deskripsi diperbarui.',
            'image' => 'images/lookbook.jpg',
            'image_position' => 'object-[50%_22%]',
            'items' => [
                [
                    'role' => 'Atasan',
                    'slug' => $product->slug,
                    'sku' => $sku,
                    'model_size' => 'L',
                    'x' => 45,
                    'y' => 40,
                ],
            ],
        ])->assertRedirect(route('admin.stylehint.edit', $look));

        $this->assertFalse($look->fresh()->is_active);
        $this->get(route('stylehint.show', $look->slug))->assertNotFound();

        $this->actingAs($admin)
            ->delete(route('admin.stylehint.destroy', $look))
            ->assertRedirect(route('admin.stylehint.index'));

        $this->assertDatabaseMissing('style_hints', ['id' => $look->id]);
    }

    public function test_admin_can_upload_replace_and_delete_stylehint_image_file(): void
    {
        Storage::fake('public');
        Catalog::ensureDatabaseSeeded();
        $admin = User::factory()->create(['is_admin' => true]);

        $product = Product::query()->where('slug', 'oversized-cotton-tee')->with('variants')->firstOrFail();
        $sku = $product->variants->firstOrFail()->sku;

        $photo = UploadedFile::fake()->image('ootd-look.webp', 900, 1200);

        $this->actingAs($admin)->post(route('admin.stylehint.store'), [
            'title' => 'Uploaded Studio OOTD',
            'slug' => 'uploaded-studio-ootd',
            'eyebrow' => 'StyleHint · Look 08',
            'category' => 'pria',
            'stylist_name' => 'Bima',
            'description' => 'Look dengan unggahan foto OOTD asli.',
            'image_file' => $photo,
            'image_position' => 'object-[50%_22%]',
            'is_active' => '1',
            'items' => [
                [
                    'role' => 'Atasan',
                    'slug' => $product->slug,
                    'sku' => $sku,
                    'model_size' => 'L',
                    'x' => 50,
                    'y' => 45,
                ],
            ],
        ])->assertRedirect();

        $look = StyleHintLook::query()->where('slug', 'uploaded-studio-ootd')->firstOrFail();
        $this->assertStringStartsWith('storage/stylehint/', $look->image);
        $firstRelative = substr($look->image, strlen('storage/'));
        Storage::disk('public')->assertExists($firstRelative);

        $this->get(route('stylehint.show', $look->slug))
            ->assertOk()
            ->assertSee($look->image);

        // Replace image on update
        $newPhoto = UploadedFile::fake()->image('ootd-look-v2.jpg', 900, 1200);

        $this->actingAs($admin)->put(route('admin.stylehint.update', $look), [
            'title' => 'Uploaded Studio OOTD v2',
            'slug' => 'uploaded-studio-ootd',
            'eyebrow' => 'StyleHint · Look 08',
            'category' => 'pria',
            'stylist_name' => 'Bima',
            'description' => 'Foto diperbarui.',
            'image_file' => $newPhoto,
            'image_position' => 'object-[50%_18%]',
            'is_active' => '1',
            'items' => [
                [
                    'role' => 'Atasan',
                    'slug' => $product->slug,
                    'sku' => $sku,
                    'model_size' => 'L',
                    'x' => 50,
                    'y' => 45,
                ],
            ],
        ])->assertRedirect(route('admin.stylehint.edit', $look));

        $look->refresh();
        $secondRelative = substr($look->image, strlen('storage/'));
        $this->assertNotSame($firstRelative, $secondRelative);
        Storage::disk('public')->assertMissing($firstRelative);
        Storage::disk('public')->assertExists($secondRelative);

        // Delete removes uploaded image too
        $this->actingAs($admin)
            ->delete(route('admin.stylehint.destroy', $look))
            ->assertRedirect(route('admin.stylehint.index'));

        Storage::disk('public')->assertMissing($secondRelative);

        // Reject when neither image_file nor image path is supplied
        $this->actingAs($admin)
            ->from(route('admin.stylehint.create'))
            ->post(route('admin.stylehint.store'), [
                'title' => 'Tanpa Foto',
                'eyebrow' => 'StyleHint · Look 09',
                'category' => 'pria',
                'stylist_name' => 'Bima',
                'description' => 'Tanpa foto.',
                'items' => [
                    [
                        'role' => 'Atasan',
                        'slug' => $product->slug,
                        'sku' => $sku,
                        'model_size' => 'L',
                        'x' => 50,
                        'y' => 45,
                    ],
                ],
            ])
            ->assertSessionHasErrors('image');
    }

    public function test_admin_can_schedule_and_stop_flash_sale_limited_offer(): void
    {
        Catalog::ensureDatabaseSeeded();
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::query()->where('slug', 'oversized-cotton-tee')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.flash-sale.index'))
            ->assertOk()
            ->assertSee('Kelola Flash Sale');

        // Reject promo price >= normal price
        $this->actingAs($admin)
            ->post(route('admin.flash-sale.store'), [
                'product_id' => $product->id,
                'limited_offer_price' => $product->price + 10000,
                'limited_offer_ends_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('limited_offer_price');

        // Activate valid flash sale
        $promoPrice = (int) floor($product->price * 0.7);
        $this->actingAs($admin)
            ->post(route('admin.flash-sale.store'), [
                'product_id' => $product->id,
                'limited_offer_price' => $promoPrice,
                'limited_offer_ends_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('admin.flash-sale.index'));

        $product->refresh();
        $this->assertTrue($product->hasActiveLimitedOffer());
        $this->assertSame($promoPrice, $product->effectivePrice());

        $this->actingAs($admin)
            ->get(route('admin.flash-sale.index'))
            ->assertOk()
            ->assertSee($product->name);

        // Stop flash sale
        $this->actingAs($admin)
            ->delete(route('admin.flash-sale.destroy', $product))
            ->assertRedirect(route('admin.flash-sale.index'));

        $product->refresh();
        $this->assertFalse($product->hasActiveLimitedOffer());
        $this->assertNull($product->limited_offer_price);
    }
}

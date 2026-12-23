<?php

namespace Tests\Feature;

use App\Mail\ProductRestockedMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RestockNotification;
use App\Models\User;
use App\Support\Cart;
use App\Support\Catalog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RestockNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Catalog::clearStockOverrides();

        parent::tearDown();
    }

    public function test_out_of_stock_variant_displays_restock_button_instead_of_active_cart_button(): void
    {
        $soldOutPage = $this->get(route('products.show', [
            'slug' => 'structured-mini-bag',
            'warna' => 'BV-BAG-BLK',
        ]));

        $soldOutPage->assertOk();
        $soldOutPage->assertSee('Stok habis · 0 pcs');
        $soldOutPage->assertSee('Ingatkan Saya Jika Tersedia');
        $soldOutPage->assertSee('id="restock-notify-modal"', false);
        $soldOutPage->assertSeeInOrder(['data-cart-cta-group', 'hidden'], false);

        $inStockPage = $this->get(route('products.show', [
            'slug' => 'structured-mini-bag',
            'warna' => 'BV-BAG-TNG',
        ]));

        $inStockPage->assertOk();
        $inStockPage->assertSee('Stok terbatas · tersisa 4 pcs');
        $inStockPage->assertSeeInOrder(['data-restock-cta-group', 'hidden'], false);
    }

    public function test_cart_rejects_out_of_stock_size_color_combination_while_allowing_in_stock_color(): void
    {
        $this->from(route('products.show', 'oversized-cotton-tee'))
            ->post(route('cart.add'), [
                'slug' => 'oversized-cotton-tee',
                'sku' => 'BV-TEE-BLK',
                'size' => 'XL',
                'quantity' => 1,
            ])
            ->assertRedirect(route('products.show', 'oversized-cotton-tee'))
            ->assertSessionHasErrors([
                'size' => 'Stok untuk kombinasi warna dan ukuran ini sedang habis. Gunakan pengingat restock via email.',
            ]);

        $this->assertSame(0, app(Cart::class)->count());

        $this->from(route('products.show', 'oversized-cotton-tee'))
            ->post(route('cart.add'), [
                'slug' => 'oversized-cotton-tee',
                'sku' => 'BV-TEE-WHT',
                'size' => 'XL',
                'quantity' => 1,
            ])
            ->assertRedirect(route('products.show', 'oversized-cotton-tee'))
            ->assertSessionHas('status', 'Produk ditambahkan ke keranjang.');

        $this->assertSame(1, app(Cart::class)->count());
    }

    public function test_guest_can_subscribe_to_restock_email_and_duplicate_request_is_idempotent(): void
    {
        $this->postJson(route('restock.store', 'oversized-cotton-tee'), [
            'email' => ' Rina@Example.com ',
            'sku' => 'BV-TEE-BLK',
            'size' => 'XL',
        ])
            ->assertOk()
            ->assertJsonPath('subscribed', true)
            ->assertJsonPath('already_subscribed', false)
            ->assertJsonPath('key', 'oversized-cotton-tee|BV-TEE-BLK|XL');

        $alert = RestockNotification::firstOrFail();

        $this->assertNull($alert->user_id);
        $this->assertSame('rina@example.com', $alert->email);
        $this->assertSame('oversized-cotton-tee', $alert->product_slug);
        $this->assertSame('BV-TEE-BLK', $alert->sku);
        $this->assertSame('Black', $alert->color);
        $this->assertSame('XL', $alert->size);
        $this->assertNull($alert->notified_at);

        $this->postJson(route('restock.store', 'oversized-cotton-tee'), [
            'email' => 'rina@example.com',
            'sku' => 'BV-TEE-BLK',
            'size' => 'XL',
        ])
            ->assertOk()
            ->assertJsonPath('subscribed', true)
            ->assertJsonPath('already_subscribed', true);

        $this->assertSame(1, RestockNotification::count());
    }

    public function test_authenticated_user_subscription_links_account_and_displays_active_badge(): void
    {
        $user = User::factory()->create([
            'email' => 'dimas@example.com',
        ]);

        $this->actingAs($user)
            ->post(route('restock.store', 'structured-mini-bag'), [
                'email' => 'dimas@example.com',
                'sku' => 'BV-BAG-BLK',
                'size' => 'All Size',
            ])
            ->assertRedirect(route('products.show', [
                'slug' => 'structured-mini-bag',
                'warna' => 'BV-BAG-BLK',
            ]));

        $alert = RestockNotification::firstOrFail();

        $this->assertSame($user->id, $alert->user_id);

        $this->actingAs($user)
            ->get(route('products.show', [
                'slug' => 'structured-mini-bag',
                'warna' => 'BV-BAG-BLK',
            ]))
            ->assertOk()
            ->assertSee('Pengingat Email Aktif');
    }

    public function test_restock_subscription_rejects_in_stock_combination_and_invalid_inputs(): void
    {
        $this->postJson(route('restock.store', 'oversized-cotton-tee'), [
            'email' => 'rina@example.com',
            'sku' => 'BV-TEE-WHT',
            'size' => 'M',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'Kombinasi warna dan ukuran ini masih tersedia dan dapat langsung ditambahkan ke keranjang.',
            );

        $this->postJson(route('restock.store', 'oversized-cotton-tee'), [
            'email' => 'bukan-email',
            'sku' => 'BV-TEE-BLK',
            'size' => 'XXL',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Masukkan alamat email yang valid.')
            ->assertJsonPath('errors.size.0', 'Ukuran yang dipilih tidak tersedia untuk produk ini.');

        $this->postJson(route('restock.store', 'oversized-cotton-tee'), [
            'email' => 'rina@example.com',
            'sku' => 'SKU-PALSU',
            'size' => 'XL',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.sku.0', 'Warna yang dipilih tidak tersedia untuk produk ini.');

        $this->assertSame(0, RestockNotification::count());

        $this->postJson(route('restock.store', 'produk-tidak-ada'), [
            'email' => 'rina@example.com',
            'sku' => 'BV-TEE-BLK',
            'size' => 'XL',
        ])->assertNotFound();
    }

    public function test_notify_restocked_command_queues_emails_only_for_restocked_pending_alerts(): void
    {
        Mail::fake();

        $restockedAlert = RestockNotification::factory()
            ->forVariant('oversized-cotton-tee', 'BV-TEE-BLK', 'Black', 'XL')
            ->create(['email' => 'rina@example.com']);

        $stillOutOfStockAlert = RestockNotification::factory()
            ->forVariant('button-down-midi-dress', 'BV-DRS-RED', 'Red', 'L')
            ->create(['email' => 'sinta@example.com']);

        RestockNotification::factory()
            ->forVariant('oversized-cotton-tee', 'BV-TEE-BLK', 'Black', 'XL')
            ->notified()
            ->create(['email' => 'sudah@example.com']);

        Catalog::overrideStock('oversized-cotton-tee', 'BV-TEE-BLK', 'XL', 5);

        $this->artisan('catalog:notify-restocked')
            ->expectsOutput('Berhasil mengirim 1 notifikasi email restock.')
            ->assertSuccessful();

        Mail::assertQueued(ProductRestockedMail::class, 1);
        Mail::assertQueued(
            ProductRestockedMail::class,
            fn (ProductRestockedMail $mail): bool => $mail->hasTo('rina@example.com')
                && $mail->alert->is($restockedAlert),
        );

        $this->assertNotNull($restockedAlert->fresh()->notified_at);
        $this->assertNull($stillOutOfStockAlert->fresh()->notified_at);

        $this->artisan('catalog:notify-restocked')
            ->expectsOutput('Berhasil mengirim 0 notifikasi email restock.')
            ->assertSuccessful();
    }

    public function test_product_restocked_mail_renders_product_details_and_cta_link(): void
    {
        Catalog::overrideStock('oversized-cotton-tee', 'BV-TEE-BLK', 'XL', 5);

        $product = Catalog::find('oversized-cotton-tee');
        $this->assertNotNull($product);

        $alert = RestockNotification::factory()
            ->forVariant('oversized-cotton-tee', 'BV-TEE-BLK', 'Black', 'XL')
            ->make(['email' => 'rina@example.com']);

        $mailable = new ProductRestockedMail($alert, $product);

        $mailable->assertHasSubject('Tersedia Kembali: Oversized Cotton Tee (Black · XL) — B&V');
        $mailable->assertSeeInHtml('Oversized Cotton Tee');
        $mailable->assertSeeInHtml('Black');
        $mailable->assertSeeInHtml('BV-TEE-BLK');
        $mailable->assertSeeInHtml('XL');
        $mailable->assertSeeInHtml('Rp 149.000');
        $mailable->assertSeeInText('Lihat & Pesan Sekarang');
    }

    public function test_catalog_notify_restocked_command_is_scheduled_in_console_routes(): void
    {
        $events = collect(app(Schedule::class)->events());

        $event = $events->first(
            fn ($item): bool => is_string($item->command) && str_contains($item->command, 'catalog:notify-restocked'),
        );

        $this->assertNotNull($event);
        $this->assertSame('*/5 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }

    public function test_admin_saving_increased_stock_automatically_dispatches_restock_notifications(): void
    {
        Mail::fake();
        Catalog::syncDefaultDefinitionsToDatabase();

        $admin = User::factory()->admin()->create();
        $product = Product::where('slug', 'oversized-cotton-tee')->with('variants')->firstOrFail();
        $white = $product->variants->firstWhere('sku', 'BV-TEE-WHT');
        $black = $product->variants->firstWhere('sku', 'BV-TEE-BLK');

        $matchingAlert = RestockNotification::factory()
            ->forVariant('oversized-cotton-tee', 'BV-TEE-BLK', 'Black', 'XL')
            ->create(['email' => 'rina@example.com']);

        $otherProductAlert = RestockNotification::factory()
            ->forVariant('button-down-midi-dress', 'BV-DRS-RED', 'Red', 'L')
            ->create(['email' => 'sinta@example.com']);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'is_active' => '1',
                'variants' => [
                    $white->id => ['size_stock' => $white->size_stock],
                    $black->id => ['size_stock' => ['S' => 3, 'M' => 6, 'L' => 5, 'XL' => 4]],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas(
                'status',
                "Produk {$product->name} berhasil diperbarui. 1 email notifikasi restock otomatis dikirim.",
            );

        Mail::assertQueued(ProductRestockedMail::class, 1);
        Mail::assertQueued(
            ProductRestockedMail::class,
            fn (ProductRestockedMail $mail): bool => $mail->hasTo('rina@example.com')
                && $mail->alert->is($matchingAlert),
        );

        $this->assertNotNull($matchingAlert->fresh()->notified_at);
        $this->assertNull($otherProductAlert->fresh()->notified_at);

        // Re-running manual dispatch or scheduled command does not send duplicates.
        $this->actingAs($admin)
            ->post(route('admin.restock.dispatch'))
            ->assertRedirect(route('admin.restock.index'))
            ->assertSessionHas('status', 'Belum ada langganan restock yang stoknya kembali tersedia.');

        Mail::assertQueued(ProductRestockedMail::class, 1);
    }

    public function test_admin_activating_inactive_product_with_stock_dispatches_restock_notifications(): void
    {
        Mail::fake();
        Catalog::syncDefaultDefinitionsToDatabase();

        $admin = User::factory()->admin()->create();
        $product = Product::where('slug', 'structured-mini-bag')->with('variants')->firstOrFail();
        $product->update(['is_active' => false]);

        $black = $product->variants->firstWhere('sku', 'BV-BAG-BLK');
        $black->syncSizeStock(['All Size' => 3]);

        $alert = RestockNotification::factory()
            ->forVariant('structured-mini-bag', 'BV-BAG-BLK', 'Black', 'All Size')
            ->create(['email' => 'maya@example.com']);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'is_active' => '1',
                'variants' => [
                    $black->id => ['size_stock' => ['All Size' => 3]],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        Mail::assertQueued(ProductRestockedMail::class, 1);
        $this->assertNotNull($alert->fresh()->notified_at);
    }

    public function test_cancelling_order_restoring_sold_out_stock_dispatches_restock_notifications(): void
    {
        Mail::fake();
        Catalog::syncDefaultDefinitionsToDatabase();

        $variant = ProductVariant::where('sku', 'BV-BAG-TNG')->firstOrFail();
        $variant->decrementSizeStock('All Size', 4);
        $this->assertSame(0, $variant->fresh()->stockForSize('All Size'));

        $alert = RestockNotification::factory()
            ->forVariant('structured-mini-bag', 'BV-BAG-TNG', 'Tangerine', 'All Size')
            ->create(['email' => 'tina@example.com']);

        $order = Order::create([
            'order_number' => 'BV-20261223-RST01',
            'customer_name' => 'Budi',
            'customer_phone' => '0812',
            'shipping_address' => 'Jl. Mawar',
            'city' => 'Jakarta',
            'postal_code' => '12110',
            'payment_method' => 'cod',
            'subtotal' => 449000,
            'shipping_cost' => 0,
            'total' => 449000,
            'status' => 'pending',
        ]);
        $order->items()->create([
            'product_slug' => 'structured-mini-bag',
            'product_name' => 'Structured Mini Bag',
            'color' => 'Tangerine',
            'sku' => 'BV-BAG-TNG',
            'size' => 'All Size',
            'unit_price' => 449000,
            'quantity' => 4,
            'line_total' => 449000,
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])
            ->assertRedirect(route('admin.orders.show', $order));

        Mail::assertQueued(ProductRestockedMail::class, 1);
        Mail::assertQueued(
            ProductRestockedMail::class,
            fn (ProductRestockedMail $mail): bool => $mail->hasTo('tina@example.com')
                && $mail->alert->is($alert),
        );
        $this->assertNotNull($alert->fresh()->notified_at);
    }
}

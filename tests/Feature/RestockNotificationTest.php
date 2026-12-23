<?php

namespace Tests\Feature;

use App\Mail\ProductRestockedMail;
use App\Models\RestockNotification;
use App\Models\User;
use App\Support\Cart;
use App\Support\Catalog;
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
}

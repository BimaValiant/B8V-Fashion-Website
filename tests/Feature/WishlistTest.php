<?php

namespace Tests\Feature;

use App\Support\Wishlist;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    public function test_wishlist_page_shows_empty_state_when_no_favorites(): void
    {
        $response = $this->get(route('wishlist.show'));

        $response->assertOk();
        $response->assertSee('Produk Tersimpan');
        $response->assertSee('Belum ada favorit');
        $response->assertSee('Favorit · 0 produk');
    }

    public function test_customer_can_add_product_to_wishlist_and_see_it_on_page(): void
    {
        $response = $this->from(route('home'))
            ->post(route('wishlist.toggle'), [
                'slug' => 'button-down-midi-dress',
            ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('status', 'Produk ditambahkan ke favorit.');

        $wishlist = app(Wishlist::class);

        $this->assertSame(1, $wishlist->count());
        $this->assertTrue($wishlist->has('button-down-midi-dress'));

        $this->get(route('wishlist.show'))
            ->assertOk()
            ->assertSee('Favorit · 1 produk')
            ->assertSee('Button-Down Midi Dress')
            ->assertSee('Rp 349.000')
            ->assertSee('Hapus Button-Down Midi Dress dari favorit', false);
    }

    public function test_customer_can_toggle_product_out_of_wishlist(): void
    {
        $wishlist = app(Wishlist::class);
        $wishlist->toggle('oversized-cotton-tee');

        $response = $this->from(route('wishlist.show'))
            ->post(route('wishlist.toggle'), [
                'slug' => 'oversized-cotton-tee',
            ]);

        $response->assertRedirect(route('wishlist.show'));
        $response->assertSessionHas('status', 'Produk dihapus dari favorit.');
        $this->assertSame(0, app(Wishlist::class)->count());

        $this->get(route('wishlist.show'))
            ->assertOk()
            ->assertSee('Belum ada favorit');
    }

    public function test_toggle_rejects_unknown_product(): void
    {
        $this->from(route('home'))
            ->post(route('wishlist.toggle'), ['slug' => 'tidak-ada'])
            ->assertNotFound();

        $this->assertSame(0, app(Wishlist::class)->count());
    }

    public function test_toggle_requires_slug(): void
    {
        $this->from(route('home'))
            ->post(route('wishlist.toggle'), [])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('slug');
    }

    public function test_header_shows_wishlist_link_and_count_badge(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('wishlist.show').'"', false)
            ->assertSee('aria-label="Daftar favorit"', false)
            ->assertDontSee('data-wishlist-badge', false);

        app(Wishlist::class)->toggle('straight-leg-jeans');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Daftar favorit, 1 produk"', false)
            ->assertSee('data-wishlist-badge', false);
    }

    public function test_product_card_and_detail_show_wishlist_button_with_active_state(): void
    {
        app(Wishlist::class)->toggle('rust-bomber-jacket');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Tambah Button-Down Midi Dress ke favorit', false)
            ->assertSee('Hapus Rust Bomber Jacket dari favorit', false);

        $this->get(route('products.show', 'rust-bomber-jacket'))
            ->assertOk()
            ->assertSee('Hapus Rust Bomber Jacket dari favorit', false)
            ->assertSee('aria-pressed="true"', false);
    }

    public function test_wishlist_toggle_supports_json_heart_pop_response(): void
    {
        $this->postJson(route('wishlist.toggle'), ['slug' => 'button-down-midi-dress'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'slug' => 'button-down-midi-dress',
                'added' => true,
                'count' => 1,
            ]);

        $this->postJson(route('wishlist.toggle'), ['slug' => 'button-down-midi-dress'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'slug' => 'button-down-midi-dress',
                'added' => false,
                'count' => 0,
            ]);
    }
}

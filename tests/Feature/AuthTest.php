<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_and_register_pages(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Selamat datang kembali.')
            ->assertSee('Daftar sekarang');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Buat akun baru.')
            ->assertSee('Sudah punya akun?');
    }

    public function test_user_can_register_and_is_logged_in(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Rina Wijaya',
            'email' => 'Rina@Example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('status', 'Akun berhasil dibuat. Selamat datang, Rina Wijaya!');
        $this->assertAuthenticated();

        $user = User::where('email', 'rina@example.com')->firstOrFail();
        $this->assertSame('Rina Wijaya', $user->name);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_validates_input(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => '',
            'email' => 'bukan-email',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'terdaftar@example.com']);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'TERDAFTAR@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'pelanggan@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post(route('login.attempt'), [
            'email' => 'Pelanggan@Example.com',
            'password' => 'password123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('status', 'Selamat datang kembali, '.$user->name.'!');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'salah-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('status', 'Kamu telah keluar dari akun.');
        $this->assertGuest();
    }

    public function test_guest_cannot_logout(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_is_redirected_away_from_auth_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('login'))->assertRedirect(route('home'));
        $this->actingAs($user)->get(route('register'))->assertRedirect(route('home'));
    }

    public function test_header_shows_auth_links_for_guest_and_account_menu_for_authenticated_user(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('aria-label="Masuk atau daftar akun"', false)
            ->assertSee('href="'.route('register').'"', false);

        $user = User::factory()->create(['name' => 'Dimas Prakoso']);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Akun Dimas Prakoso"', false)
            ->assertSee('Masuk sebagai')
            ->assertSee('action="'.route('logout').'"', false);
    }

    public function test_checkout_prefills_contact_fields_for_authenticated_user(): void
    {
        $user = User::factory()->create([
            'name' => 'Dimas Prakoso',
            'email' => 'dimas@example.com',
        ]);

        app(Cart::class)->add('classic-baseball-cap', 'All Size', 1);

        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('value="Dimas Prakoso"', false)
            ->assertSee('value="dimas@example.com"', false);
    }
}

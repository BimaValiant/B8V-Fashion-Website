<?php

namespace Tests\Feature;

use App\Support\MySizeAssist;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MySizeAssistTest extends TestCase
{
    public function test_sized_product_pages_display_mysize_assist_while_all_size_accessories_do_not(): void
    {
        foreach (['oversized-cotton-tee', 'straight-leg-jeans', 'kids-denim-jacket'] as $slug) {
            $this->get(route('products.show', $slug))
                ->assertOk()
                ->assertSee('MySize Assist · Cek ukuranmu')
                ->assertSee('id="mysize-assist-modal"', false);
        }

        $this->get(route('products.show', 'structured-mini-bag'))
            ->assertOk()
            ->assertDontSee('MySize Assist')
            ->assertDontSee('id="mysize-assist-modal"', false);
    }

    public function test_submitting_adult_profile_recommends_top_size_and_preselects_it_on_product_page(): void
    {
        $response = $this->from(route('products.show', 'oversized-cotton-tee'))
            ->post(route('mysize.store', 'oversized-cotton-tee'), [
                'height' => 170,
                'weight' => 64,
                'body_type' => 'proporsional',
                'fit_preference' => 'standar',
            ]);

        $response->assertRedirect(route('products.show', 'oversized-cotton-tee'));
        $response->assertSessionHas('status', 'MySize Assist merekomendasikan ukuran M untukmu.');

        $this->assertSame([
            'height' => 170,
            'weight' => 64,
            'body_type' => 'proporsional',
            'fit_preference' => 'standar',
        ], app(MySizeAssist::class)->profile('adult'));

        $page = $this->get(route('products.show', 'oversized-cotton-tee'));

        $page->assertOk();
        $page->assertSee('MySize: M · Ubah');
        $page->assertSee('170 cm · 64 kg · Proporsional · Potongan standar');
        $page->assertSeeInOrder(['value="M"', 'data-size-radio', 'checked'], false);
    }

    public function test_saved_adult_profile_adapts_across_tops_pants_and_does_not_leak_to_kids(): void
    {
        $this->postJson(route('mysize.store', 'oversized-cotton-tee'), [
            'height' => 170,
            'weight' => 70,
            'body_type' => 'proporsional',
            'fit_preference' => 'standar',
        ])
            ->assertOk()
            ->assertJsonPath('recommendation.size', 'L')
            ->assertJsonPath('recommendation.match_status', 'ideal');

        $this->get(route('products.show', 'straight-leg-jeans'))
            ->assertOk()
            ->assertSee('MySize: 32 · Ubah');

        $this->get(route('products.show', 'pleated-wide-pants'))
            ->assertOk()
            ->assertSee('MySize: XL · Ubah');

        $this->assertNull(app(MySizeAssist::class)->profile('kids'));

        $this->get(route('products.show', 'kids-denim-jacket'))
            ->assertOk()
            ->assertSee('MySize Assist · Cek ukuranmu');
    }

    #[TestWith(['proporsional', 'pas', 'S'])]
    #[TestWith(['proporsional', 'standar', 'M'])]
    #[TestWith(['proporsional', 'longgar', 'L'])]
    #[TestWith(['berisi', 'standar', 'L'])]
    public function test_fit_preference_and_body_type_adjust_recommended_size(
        string $bodyType,
        string $fitPreference,
        string $expectedSize,
    ): void {
        $this->postJson(route('mysize.store', 'oversized-cotton-tee'), [
            'height' => 170,
            'weight' => 64,
            'body_type' => $bodyType,
            'fit_preference' => $fitPreference,
        ])
            ->assertOk()
            ->assertJsonPath('recommendation.size', $expectedSize);
    }

    public function test_upper_bound_product_warns_when_measurements_exceed_largest_available_size(): void
    {
        $this->postJson(route('mysize.store', 'button-down-midi-dress'), [
            'height' => 185,
            'weight' => 92,
            'body_type' => 'berisi',
            'fit_preference' => 'standar',
        ])
            ->assertOk()
            ->assertJsonPath('recommendation.size', 'L')
            ->assertJsonPath('recommendation.match_status', 'upper_bound')
            ->assertJsonPath('recommendation.badge_label', 'Ukuran terbesar tersedia');
    }

    public function test_kids_mysize_assist_recommends_age_size_and_supports_growth_room(): void
    {
        $this->postJson(route('mysize.store', 'kids-denim-jacket'), [
            'height' => 122,
            'weight' => 23,
            'fit_preference' => 'standar',
        ])
            ->assertOk()
            ->assertJsonPath('recommendation.size', '6-7 th')
            ->assertJsonPath('recommendation.scope', 'kids');

        $this->postJson(route('mysize.store', 'kids-denim-jacket'), [
            'height' => 122,
            'weight' => 23,
            'fit_preference' => 'longgar',
        ])
            ->assertOk()
            ->assertJsonPath('recommendation.size', '8-9 th');
    }

    public function test_store_validates_required_fields_and_bounds_with_indonesian_messages(): void
    {
        $this->postJson(route('mysize.store', 'oversized-cotton-tee'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.height.0', 'Tinggi badan wajib diisi.')
            ->assertJsonPath('errors.weight.0', 'Berat badan wajib diisi.')
            ->assertJsonPath('errors.body_type.0', 'Pilih bentuk tubuh terlebih dahulu.')
            ->assertJsonPath('errors.fit_preference.0', 'Pilih preferensi potongan terlebih dahulu.');

        $this->postJson(route('mysize.store', 'oversized-cotton-tee'), [
            'height' => 110,
            'weight' => 200,
            'body_type' => 'atletis',
            'fit_preference' => 'oversized',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.height.0', 'Tinggi badan minimal 140 cm.')
            ->assertJsonPath('errors.weight.0', 'Berat badan maksimal 150 kg.')
            ->assertJsonPath('errors.body_type.0', 'Pilihan bentuk tubuh tidak valid.')
            ->assertJsonPath('errors.fit_preference.0', 'Pilihan preferensi potongan tidak valid.');
    }

    public function test_store_rejects_unknown_product_and_all_size_accessory(): void
    {
        $this->postJson(route('mysize.store', 'tidak-ada'), [
            'height' => 170,
            'weight' => 64,
            'body_type' => 'proporsional',
            'fit_preference' => 'standar',
        ])->assertNotFound();

        $this->postJson(route('mysize.store', 'structured-mini-bag'), [
            'height' => 170,
            'weight' => 64,
            'body_type' => 'proporsional',
            'fit_preference' => 'standar',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'Produk ini menggunakan satu ukuran (All Size) dan tidak memerlukan MySize Assist.',
            );
    }

    public function test_destroy_clears_saved_profile_by_scope_or_completely(): void
    {
        $assist = app(MySizeAssist::class);
        $assist->saveProfile('adult', [
            'height' => 172,
            'weight' => 66,
            'body_type' => 'proporsional',
            'fit_preference' => 'standar',
        ]);
        $assist->saveProfile('kids', [
            'height' => 120,
            'weight' => 22,
            'fit_preference' => 'standar',
        ]);

        $this->deleteJson(route('mysize.destroy'), ['scope' => 'adult'])
            ->assertOk()
            ->assertJsonPath('cleared', true);

        $this->assertNull(app(MySizeAssist::class)->profile('adult'));
        $this->assertNotNull(app(MySizeAssist::class)->profile('kids'));

        $this->from(route('products.show', 'kids-denim-jacket'))
            ->delete(route('mysize.destroy'))
            ->assertRedirect(route('products.show', 'kids-denim-jacket'))
            ->assertSessionHas('status', 'Profil MySize Assist dihapus.');

        $this->assertNull(app(MySizeAssist::class)->profile('kids'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalStylistTest extends TestCase
{
    use RefreshDatabase;

    public function test_stylist_page_renders_without_floating_ai_widget(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('AI Personal Stylist')
            ->assertDontSee('Tanya Stylist B&V');

        $this->get(route('stylist.index'))
            ->assertOk()
            ->assertSee('Konsultasi Padu Padan B&amp;V', false)
            ->assertDontSee('AI Personal Stylist');
    }

    public function test_stylist_ask_validates_prompt(): void
    {
        $this->postJson(route('stylist.ask'), ['prompt' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('prompt');
    }

    public function test_stylist_ask_filters_by_budget_and_category_with_real_stock(): void
    {
        Catalog::ensureDatabaseSeeded();

        $response = $this->postJson(route('stylist.ask'), [
            'prompt' => 'outfit pria santai di bawah 300rb',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'reply',
                'intent_tags',
                'products' => [
                    '*' => ['slug', 'name', 'price', 'price_formatted', 'sku', 'color', 'size', 'size_source', 'url'],
                ],
                'looks',
                'quick_prompts',
            ]);

        $products = $response->json('products');
        $this->assertNotEmpty($products);

        foreach ($products as $product) {
            $this->assertLessThanOrEqual(300000, $product['price']);
            $this->assertNotEmpty($product['sku']);
            $this->assertNotEmpty($product['size']);
        }
    }

    public function test_stylist_ask_highlights_active_limited_offer_for_promo_queries(): void
    {
        Catalog::ensureDatabaseSeeded();

        $product = Product::query()->where('slug', 'oversized-cotton-tee')->firstOrFail();
        $product->update([
            'limited_offer_price' => 119000,
            'limited_offer_ends_at' => now()->addDays(2),
        ]);
        Catalog::flushCache();

        $response = $this->postJson(route('stylist.ask'), [
            'prompt' => 'Produk Flash Sale & diskon hari ini',
        ]);

        $response->assertOk();
        $slugs = collect($response->json('products'))->pluck('slug')->all();
        $this->assertContains('oversized-cotton-tee', $slugs);
    }
}

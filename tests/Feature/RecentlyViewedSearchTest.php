<?php

namespace Tests\Feature;

use Tests\TestCase;

class RecentlyViewedSearchTest extends TestCase
{
    public function test_product_page_records_history_and_shows_previously_viewed_products(): void
    {
        $this->get(route('products.show', 'oversized-cotton-tee'))
            ->assertOk()
            ->assertDontSee('Terakhir dilihat.');

        $this->get(route('products.show', 'rust-bomber-jacket'))->assertOk();

        $this->get(route('products.show', 'heavyweight-hoodie'))
            ->assertOk()
            ->assertSee('Terakhir dilihat.')
            ->assertSeeInOrder(['Terakhir dilihat.', 'Rust Bomber Jacket', 'Oversized Cotton Tee']);
    }

    public function test_viewing_same_product_again_does_not_duplicate_history(): void
    {
        $this->get(route('products.show', 'oversized-cotton-tee'));
        $this->get(route('products.show', 'oversized-cotton-tee'));

        $this->assertSame(['oversized-cotton-tee'], session('recently_viewed'));
    }

    public function test_home_page_and_search_index_expose_recent_history_and_slugs(): void
    {
        $this->get(route('products.show', 'classic-baseball-cap'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Terakhir dilihat.')
            ->assertSee('id="recently-viewed-slugs"', false)
            ->assertSee('classic-baseball-cap')
            ->assertSee('id="search-autocomplete"', false)
            ->assertSee('id="search-recent"', false)
            ->assertSee('"slug":"oversized-cotton-tee"', false);
    }
}

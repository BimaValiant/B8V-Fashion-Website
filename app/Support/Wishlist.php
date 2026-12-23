<?php

namespace App\Support;

use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class Wishlist
{
    private const SESSION_KEY = 'wishlist';

    /**
     * @return array<int, string>
     */
    public function slugs(): array
    {
        $user = Auth::user();

        if ($user instanceof User && self::tableAvailable()) {
            $slugs = $user->wishlistItems()
                ->orderBy('id')
                ->pluck('product_slug')
                ->all();

            return array_values(array_filter(
                $slugs,
                fn (mixed $slug): bool => is_string($slug) && Catalog::find($slug) !== null,
            ));
        }

        return $this->sessionSlugs();
    }

    public function has(string $slug): bool
    {
        return in_array($slug, $this->slugs(), true);
    }

    /**
     * Add the product when absent, remove it when present.
     *
     * @return bool True when the product was added, false when it was removed.
     */
    public function toggle(string $slug): bool
    {
        if (Catalog::find($slug) === null) {
            return false;
        }

        if ($this->has($slug)) {
            $this->remove($slug);

            return false;
        }

        $user = Auth::user();

        if ($user instanceof User && self::tableAvailable()) {
            WishlistItem::firstOrCreate([
                'user_id' => $user->id,
                'product_slug' => $slug,
            ]);

            return true;
        }

        $slugs = $this->sessionSlugs();
        $slugs[] = $slug;

        session()->put(self::SESSION_KEY, array_values(array_unique($slugs)));

        return true;
    }

    public function remove(string $slug): void
    {
        $user = Auth::user();

        if ($user instanceof User && self::tableAvailable()) {
            $user->wishlistItems()->where('product_slug', $slug)->delete();

            return;
        }

        $slugs = array_values(array_filter(
            $this->sessionSlugs(),
            fn (string $item): bool => $item !== $slug,
        ));

        if ($slugs === []) {
            session()->forget(self::SESSION_KEY);

            return;
        }

        session()->put(self::SESSION_KEY, $slugs);
    }

    public function clear(): void
    {
        $user = Auth::user();

        if ($user instanceof User && self::tableAvailable()) {
            $user->wishlistItems()->delete();
        }

        session()->forget(self::SESSION_KEY);
    }

    public function count(): int
    {
        return count($this->slugs());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function products(): array
    {
        $products = [];

        foreach ($this->slugs() as $slug) {
            $product = Catalog::find($slug);

            if ($product !== null) {
                $products[] = $product;
            }
        }

        return $products;
    }

    public function syncSessionToUser(User $user): void
    {
        if (! self::tableAvailable()) {
            return;
        }

        foreach ($this->sessionSlugs() as $slug) {
            WishlistItem::firstOrCreate([
                'user_id' => $user->id,
                'product_slug' => $slug,
            ]);
        }

        session()->forget(self::SESSION_KEY);
    }

    /**
     * @return array<int, string>
     */
    private function sessionSlugs(): array
    {
        $slugs = session()->get(self::SESSION_KEY, []);

        if (! is_array($slugs)) {
            return [];
        }

        return array_values(array_filter(
            $slugs,
            fn (mixed $slug): bool => is_string($slug) && Catalog::find($slug) !== null,
        ));
    }

    private static function tableAvailable(): bool
    {
        if (! app()->runningUnitTests()) {
            return true;
        }

        return Schema::hasTable('wishlist_items');
    }
}

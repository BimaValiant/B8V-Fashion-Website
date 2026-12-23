<?php

namespace App\Support;

class Wishlist
{
    private const SESSION_KEY = 'wishlist';

    /**
     * @return array<int, string>
     */
    public function slugs(): array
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

        $slugs = $this->slugs();
        $slugs[] = $slug;

        session()->put(self::SESSION_KEY, array_values(array_unique($slugs)));

        return true;
    }

    public function remove(string $slug): void
    {
        $slugs = array_values(array_filter(
            $this->slugs(),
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
}

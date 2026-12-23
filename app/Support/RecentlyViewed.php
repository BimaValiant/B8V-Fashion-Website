<?php

namespace App\Support;

class RecentlyViewed
{
    private const SESSION_KEY = 'recently_viewed';

    private const LIMIT = 8;

    public function record(string $slug): void
    {
        if (Catalog::find($slug) === null) {
            return;
        }

        $slugs = array_values(array_filter($this->slugs(), fn (string $item): bool => $item !== $slug));
        array_unshift($slugs, $slug);

        session()->put(self::SESSION_KEY, array_slice($slugs, 0, self::LIMIT));
    }

    /**
     * @return array<int, string>
     */
    public function slugs(): array
    {
        $stored = session()->get(self::SESSION_KEY, []);

        if (! is_array($stored)) {
            return [];
        }

        return array_values(array_filter(
            $stored,
            fn (mixed $slug): bool => is_string($slug) && Catalog::find($slug) !== null,
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function products(?string $excludeSlug = null, int $limit = 4): array
    {
        $products = [];

        foreach ($this->slugs() as $slug) {
            if ($slug === $excludeSlug) {
                continue;
            }

            $product = Catalog::find($slug);

            if ($product !== null) {
                $products[] = $product;
            }
        }

        return array_slice($products, 0, $limit);
    }
}

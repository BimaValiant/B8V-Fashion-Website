<?php

namespace App\Support;

class Cart
{
    private const SESSION_KEY = 'cart';

    /**
     * @return array<string, array{slug: string, size: string, sku?: string, quantity: int}>
     */
    public function raw(): array
    {
        $cart = session()->get(self::SESSION_KEY, []);

        return is_array($cart) ? $cart : [];
    }

    /**
     * @return array<int, array{key: string, product: array<string, mixed>, variant: array<string, mixed>, color: string, sku: string, image: string, size: string, quantity: int, line_total: int}>
     */
    public function items(): array
    {
        $items = [];

        foreach ($this->raw() as $key => $line) {
            $product = Catalog::find((string) ($line['slug'] ?? ''));

            if ($product === null) {
                continue;
            }

            $variant = self::resolveVariant($product, $line['sku'] ?? null);

            if ($variant === null) {
                continue;
            }

            $size = (string) ($line['size'] ?? '');
            $availableStock = Catalog::stockFor($product, $variant['sku'], $size);

            if ($availableStock <= 0) {
                continue;
            }

            $quantity = max(1, min((int) ($line['quantity'] ?? 1), $availableStock));

            $items[] = [
                'key' => (string) $key,
                'product' => $product,
                'variant' => $variant,
                'color' => (string) $variant['color'],
                'sku' => (string) $variant['sku'],
                'image' => (string) $variant['image'],
                'size' => $size,
                'quantity' => $quantity,
                'line_total' => $product['price'] * $quantity,
            ];
        }

        return $items;
    }

    public function add(string $slug, string $size, int $quantity = 1, ?string $sku = null): bool
    {
        $product = Catalog::find($slug);

        if ($product === null || ! in_array($size, $product['sizes'], true)) {
            return false;
        }

        $variant = self::resolveVariant($product, $sku);

        if ($variant === null) {
            return false;
        }

        $stock = Catalog::stockFor($product, $variant['sku'], $size);

        if ($stock <= 0) {
            return false;
        }

        $quantity = max(1, min($quantity, $stock));
        $key = $this->key($slug, $size, $variant['sku']);
        $cart = $this->raw();
        $current = (int) ($cart[$key]['quantity'] ?? 0);

        $cart[$key] = [
            'slug' => $slug,
            'size' => $size,
            'sku' => $variant['sku'],
            'quantity' => min($current + $quantity, $stock),
        ];

        session()->put(self::SESSION_KEY, $cart);

        return true;
    }

    public function update(string $key, int $quantity): void
    {
        $cart = $this->raw();

        if (! isset($cart[$key])) {
            return;
        }

        if ($quantity <= 0) {
            $this->remove($key);

            return;
        }

        $product = Catalog::find((string) ($cart[$key]['slug'] ?? ''));
        $variant = $product !== null ? self::resolveVariant($product, $cart[$key]['sku'] ?? null) : null;
        $size = (string) ($cart[$key]['size'] ?? '');
        $max = $product !== null && $variant !== null
            ? Catalog::stockFor($product, $variant['sku'], $size)
            : ($product !== null ? (int) $product['stock'] : $quantity);

        if ($max <= 0) {
            $this->remove($key);

            return;
        }

        $cart[$key]['quantity'] = min($quantity, $max);
        session()->put(self::SESSION_KEY, $cart);
    }

    public function remove(string $key): void
    {
        $cart = $this->raw();
        unset($cart[$key]);
        session()->put(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function count(): int
    {
        return array_sum(array_map(
            fn (array $line): int => (int) ($line['quantity'] ?? 0),
            $this->raw(),
        ));
    }

    public function subtotal(): int
    {
        return array_sum(array_column($this->items(), 'line_total'));
    }

    public function shipping(): int
    {
        $subtotal = $this->subtotal();

        if ($subtotal === 0 || $subtotal >= Catalog::FREE_SHIPPING_THRESHOLD) {
            return 0;
        }

        return Catalog::SHIPPING_COST;
    }

    public function total(): int
    {
        return $this->subtotal() + $this->shipping();
    }

    public function key(string $slug, string $size, ?string $sku = null): string
    {
        if ($sku === null || $sku === '') {
            $product = Catalog::find($slug);
            $defaultVariant = $product !== null ? self::resolveVariant($product, null) : null;
            $sku = $defaultVariant['sku'] ?? null;
        }

        return $sku !== null && $sku !== ''
            ? $slug.'|'.$size.'|'.$sku
            : $slug.'|'.$size;
    }

    /**
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>|null
     */
    private static function resolveVariant(array $product, mixed $sku): ?array
    {
        if ($sku !== null && $sku !== '') {
            return Catalog::variant($product, (string) $sku);
        }

        return $product['variants'][0] ?? null;
    }
}

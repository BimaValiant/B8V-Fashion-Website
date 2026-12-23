<?php

namespace App\Support;

use Illuminate\Support\Str;

class PersonalStylist
{
    public function __construct(
        private readonly MySizeAssist $mySizeAssist,
    ) {}

    /**
     * Analyze a natural-language Indonesian fashion prompt and return curated
     * products (with MySize & live stock) and StyleHint looks.
     *
     * @return array{
     *     reply: string,
     *     intent_tags: array<int, string>,
     *     products: array<int, array<string, mixed>>,
     *     looks: array<int, array<string, mixed>>,
     *     quick_prompts: array<int, string>
     * }
     */
    public function respond(string $prompt): array
    {
        $normalized = Str::lower(trim($prompt));
        $budget = $this->extractBudget($normalized);
        $category = $this->extractCategory($normalized);
        $promoOnly = $this->wantsPromo($normalized);
        $pairingMode = $this->wantsPairing($normalized);
        $keywords = $this->extractStyleKeywords($normalized);

        $allProducts = Catalog::products();
        $scoredProducts = [];

        foreach ($allProducts as $product) {
            $score = 0;

            if ($category !== null) {
                if ($product['category'] === $category) {
                    $score += 35;
                } elseif (! $pairingMode) {
                    $score -= 10;
                }
            }

            if ($promoOnly) {
                if (! empty($product['is_limited_offer']) || ! empty($product['compare_price'])) {
                    $score += 40;
                } else {
                    $score -= 15;
                }
            }

            if ($budget !== null) {
                if ((int) $product['price'] <= $budget) {
                    $score += 20;
                } else {
                    continue;
                }
            }

            $haystack = Str::lower(
                $product['name'].' '.
                $product['category_label'].' '.
                ($product['keywords'] ?? '').' '.
                $product['description'].' '.
                collect($product['variants'])->pluck('color')->implode(' ')
            );

            foreach ($keywords as $kw) {
                if (str_contains($haystack, $kw)) {
                    $score += 18;
                }
            }

            // Slight boost for in-stock products
            $pick = $this->pickBestVariantAndSize($product, $keywords);
            if ($pick === null) {
                continue;
            }

            if ($score > 0 || ($keywords === [] && $category === null && ! $promoOnly)) {
                $scoredProducts[] = [
                    'product' => $product,
                    'pick' => $pick,
                    'score' => $score,
                ];
            }
        }

        usort($scoredProducts, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        // If user asked for pairing/mix-and-match, diversify categories so they get an outfit set
        if ($pairingMode && count($scoredProducts) > 1) {
            $scoredProducts = $this->diversifyOutfit($scoredProducts);
        }

        $topProducts = array_slice($scoredProducts, 0, 3);
        $formattedProducts = array_map(
            fn (array $entry): array => $this->formatProductRecommendation($entry['product'], $entry['pick'], $keywords),
            $topProducts,
        );

        $looks = $this->matchStyleHintLooks($category, $keywords, $budget);

        $intentTags = $this->buildIntentTags($category, $budget, $promoOnly, $keywords);
        $reply = $this->composeReply($prompt, $formattedProducts, $looks, $category, $budget, $promoOnly, $pairingMode);

        return [
            'reply' => $reply,
            'intent_tags' => $intentTags,
            'products' => $formattedProducts,
            'looks' => $looks,
            'quick_prompts' => $this->followUpPrompts($category, $promoOnly),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function defaultPrompts(): array
    {
        return [
            'Outfit ngantor santai di bawah 400rb',
            'Padu padan kaos putih oversized',
            'Rekomendasi jaket atau hoodie pria',
            'Produk Flash Sale & diskon hari ini',
        ];
    }

    private function extractBudget(string $text): ?int
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(rb|ribu|k)\b/u', $text, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);

            return (int) round($num * 1000);
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(jt|juta)\b/u', $text, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);

            return (int) round($num * 1000000);
        }

        if (preg_match('/(?:rp|budget|bawah|maks|under)\s*\.?\s*(\d{5,8})\b/u', $text, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    private function extractCategory(string $text): ?string
    {
        $map = [
            'wanita' => ['wanita', 'cewek', 'perempuan', 'dress', 'kulot', 'midi'],
            'pria' => ['pria', 'cowok', 'laki', 'kemeja', 'bomber'],
            'anak' => ['anak', 'kids', 'bocah', 'kecil'],
            'aksesori' => ['aksesori', 'aksesoris', 'tas', 'topi', 'cap', 'jam'],
        ];

        foreach ($map as $category => $triggers) {
            foreach ($triggers as $trigger) {
                if (str_contains($text, $trigger)) {
                    return $category;
                }
            }
        }

        return null;
    }

    private function wantsPromo(string $text): bool
    {
        foreach (['promo', 'diskon', 'sale', 'flash', 'hemat', 'murah', 'potongan'] as $word) {
            if (str_contains($text, $word)) {
                return true;
            }
        }

        return false;
    }

    private function wantsPairing(string $text): bool
    {
        foreach (['padu', 'padan', 'cocok', 'pair', 'mix', 'match', 'outfit', 'ootd', 'setelan', 'kombinasi'] as $word) {
            if (str_contains($text, $word)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function extractStyleKeywords(string $text): array
    {
        $dictionary = [
            'ngantor' => ['kemeja', 'pleated', 'blazer', 'midi', 'minimalist', 'rapi'],
            'kantor' => ['kemeja', 'pleated', 'dress', 'minimalist'],
            'kerja' => ['kemeja', 'pleated', 'dress', 'minimalist'],
            'formal' => ['pleated', 'dress', 'minimalist', 'kemeja'],
            'santai' => ['kaos', 'tee', 'oversized', 'hoodie', 'jeans', 'cap'],
            'kasual' => ['kaos', 'tee', 'denim', 'jeans', 'hoodie', 'bomber'],
            'hujan' => ['rain', 'jaket', 'bomber', 'hoodie'],
            'dingin' => ['hoodie', 'bomber', 'jaket'],
            'kaos' => ['tee', 'kaos', 'oversized', 'katun'],
            'putih' => ['putih', 'white', 'ivory'],
            'hitam' => ['hitam', 'black'],
            'biru' => ['biru', 'blue', 'denim'],
            'burgundy' => ['burgundy', 'merah'],
            'merah' => ['burgundy', 'merah', 'red'],
            'jeans' => ['jeans', 'denim', 'straight'],
            'celana' => ['pants', 'jeans', 'kulot', 'wide'],
            'jaket' => ['jacket', 'bomber', 'jaket', 'denim'],
            'hoodie' => ['hoodie'],
            'dress' => ['dress', 'midi'],
            'tas' => ['bag', 'tas'],
            'topi' => ['cap', 'topi'],
            'jam' => ['watch', 'jam'],
        ];

        $collected = [];
        foreach ($dictionary as $trigger => $mapped) {
            if (str_contains($text, $trigger)) {
                foreach ($mapped as $word) {
                    $collected[] = $word;
                }
            }
        }

        // Also include raw meaningful words >= 4 chars
        foreach (preg_split('/\s+/', preg_replace('/[^a-z0-9\s]/', ' ', $text) ?? '') ?: [] as $token) {
            if (strlen($token) >= 4 && ! in_array($token, ['buat', 'yang', 'untuk', 'bawah', 'sama', 'dengan', 'budget', 'cariin', 'dong', 'rekomendasi'], true)) {
                $collected[] = $token;
            }
        }

        return array_values(array_unique($collected));
    }

    /**
     * @param  array<int, string>  $keywords
     * @return array{variant: array<string, mixed>, size: string, size_source: string}|null
     */
    private function pickBestVariantAndSize(array $product, array $keywords): ?array
    {
        $recommendation = $this->mySizeAssist->recommend($product);
        $recommendedSize = $recommendation['size'] ?? null;

        // Prefer variant whose color matches query keywords
        $variants = $product['variants'];
        usort($variants, function (array $a, array $b) use ($keywords): int {
            $aMatch = 0;
            $bMatch = 0;
            foreach ($keywords as $kw) {
                if (str_contains(Str::lower($a['color']), $kw)) {
                    $aMatch++;
                }
                if (str_contains(Str::lower($b['color']), $kw)) {
                    $bMatch++;
                }
            }

            return $bMatch <=> $aMatch;
        });

        foreach ($variants as $variant) {
            if (
                $recommendedSize !== null
                && in_array($recommendedSize, $product['sizes'], true)
                && Catalog::stockFor($product, $variant['sku'], $recommendedSize) > 0
            ) {
                return [
                    'variant' => $variant,
                    'size' => $recommendedSize,
                    'size_source' => 'MySize Assist',
                ];
            }

            foreach ($product['sizes'] as $size) {
                if (Catalog::stockFor($product, $variant['sku'], $size) > 0) {
                    return [
                        'variant' => $variant,
                        'size' => $size,
                        'size_source' => 'Tersedia',
                    ];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{product: array<string, mixed>, pick: array<string, mixed>, score: int}>  $scored
     * @return array<int, array{product: array<string, mixed>, pick: array<string, mixed>, score: int}>
     */
    private function diversifyOutfit(array $scored): array
    {
        $selected = [];
        $seenCategories = [];
        $remaining = [];

        foreach ($scored as $entry) {
            $cat = $entry['product']['category'];
            if (! in_array($cat, $seenCategories, true)) {
                $selected[] = $entry;
                $seenCategories[] = $cat;
            } else {
                $remaining[] = $entry;
            }
        }

        return array_merge($selected, $remaining);
    }

    /**
     * @param  array<string, mixed>  $product
     * @param  array{variant: array<string, mixed>, size: string, size_source: string}  $pick
     * @param  array<int, string>  $keywords
     * @return array<string, mixed>
     */
    private function formatProductRecommendation(array $product, array $pick, array $keywords): array
    {
        $variant = $pick['variant'];

        return [
            'slug' => $product['slug'],
            'name' => $product['name'],
            'category_label' => $product['category_label'],
            'price' => (int) $product['price'],
            'price_formatted' => Catalog::rupiah((int) $product['price']),
            'compare_formatted' => $product['compare_price'] ? Catalog::rupiah((int) $product['compare_price']) : null,
            'is_limited_offer' => ! empty($product['is_limited_offer']),
            'sku' => $variant['sku'],
            'color' => $variant['color'],
            'size' => $pick['size'],
            'size_source' => $pick['size_source'],
            'image_url' => $variant['image_url'],
            'url' => route('products.show', $product['slug']),
            'reason' => $this->reasonForProduct($product, $keywords),
        ];
    }

    /**
     * @param  array<string, mixed>  $product
     * @param  array<int, string>  $keywords
     */
    private function reasonForProduct(array $product, array $keywords): string
    {
        if (! empty($product['is_limited_offer'])) {
            return 'Sedang dalam promo Limited Offer dengan stok siap kirim.';
        }

        foreach ($keywords as $kw) {
            if (str_contains(Str::lower($product['name'].' '.$product['description']), $kw)) {
                return "Cocok dengan gaya \"{$kw}\" dan mudah dipadupadankan.";
            }
        }

        return 'Siluet bersih dan nyaman untuk pemakaian harian.';
    }

    /**
     * @param  array<int, string>  $keywords
     * @return array<int, array<string, mixed>>
     */
    private function matchStyleHintLooks(?string $category, array $keywords, ?int $budget): array
    {
        $looks = $category !== null
            ? StyleHint::filter($category, $this->mySizeAssist)
            : StyleHint::looks($this->mySizeAssist);

        $scored = [];

        foreach ($looks as $look) {
            $score = 0;
            $haystack = Str::lower($look['title'].' '.$look['occasion'].' '.$look['description']);

            foreach ($keywords as $kw) {
                if (str_contains($haystack, $kw)) {
                    $score += 10;
                }
            }

            if ($budget !== null && (int) $look['total_price'] <= $budget * 2) {
                $score += 5;
            }

            $scored[] = ['look' => $look, 'score' => $score];
        }

        usort($scored, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_map(fn (array $entry): array => [
            'slug' => $entry['look']['slug'],
            'title' => $entry['look']['title'],
            'eyebrow' => $entry['look']['eyebrow'],
            'occasion' => $entry['look']['occasion'],
            'stylist_name' => $entry['look']['stylist_name'],
            'image_url' => $entry['look']['image_url'],
            'total_price_formatted' => $entry['look']['total_price_formatted'],
            'item_count' => $entry['look']['item_count'],
            'url' => route('stylehint.show', $entry['look']['slug']),
        ], array_slice($scored, 0, 2));
    }

    /**
     * @param  array<int, string>  $keywords
     * @return array<int, string>
     */
    private function buildIntentTags(?string $category, ?int $budget, bool $promoOnly, array $keywords): array
    {
        $tags = [];

        if ($category !== null) {
            $tags[] = 'Kategori: '.ucfirst($category);
        }

        if ($budget !== null) {
            $tags[] = 'Maks '.Catalog::rupiah($budget);
        }

        if ($promoOnly) {
            $tags[] = 'Promo & Diskon';
        }

        if ($this->hasMySizeProfile()) {
            $tags[] = 'Ukuran MySize aktif';
        }

        if ($tags === [] && $keywords !== []) {
            $tags[] = 'Gaya: '.ucfirst($keywords[0]);
        }

        return $tags;
    }

    /**
     * @param  array<int, array<string, mixed>>  $products
     * @param  array<int, array<string, mixed>>  $looks
     */
    private function composeReply(
        string $prompt,
        array $products,
        array $looks,
        ?string $category,
        ?int $budget,
        bool $promoOnly,
        bool $pairingMode,
    ): string {
        if ($products === []) {
            $budgetNote = $budget !== null ? ' di bawah '.Catalog::rupiah($budget) : '';

            return "Belum ada produk yang persis cocok{$budgetNote} dengan stok tersedia saat ini. Coba naikkan batas anggaran atau cek inspirasi StyleHint di bawah ya.";
        }

        $parts = [];

        if ($promoOnly) {
            $parts[] = 'Ini pilihan item promo dan diskon yang masih tersedia';
        } elseif ($pairingMode) {
            $parts[] = 'Berikut kombinasi padu padan yang paling serasi';
        } elseif ($category !== null) {
            $parts[] = 'Ini rekomendasi pilihan untuk kategori '.ucfirst($category);
        } else {
            $parts[] = 'Berikut rekomendasi esensial B&V untuk kebutuhanmu';
        }

        if ($budget !== null) {
            $parts[] = 'dengan anggaran maksimal '.Catalog::rupiah($budget);
        }

        $hasMySize = $this->hasMySizeProfile();
        $sizeNote = $hasMySize
            ? ' Ukuran sudah disesuaikan dengan profil MySize kamu.'
            : '';

        $lookNote = $looks !== [] ? ' Lihat juga inspirasi StyleHint di bawah.' : '';

        return implode(' ', $parts).'.'.$sizeNote.$lookNote;
    }

    private function hasMySizeProfile(): bool
    {
        return $this->mySizeAssist->profile('top') !== null
            || $this->mySizeAssist->profile('pants') !== null
            || $this->mySizeAssist->profile('kids') !== null;
    }

    /**
     * @return array<int, string>
     */
    private function followUpPrompts(?string $category, bool $promoOnly): array
    {
        if ($promoOnly) {
            return [
                'Tampilkan kaos atau atasan di bawah 250rb',
                'Padu padan outfit wanita ngantor',
            ];
        }

        if ($category === 'pria') {
            return [
                'Aksesori yang cocok untuk outfit pria',
                'Promo pria yang lagi diskon',
            ];
        }

        return [
            'Ada yang lagi Flash Sale?',
            'Outfit kasual untuk akhir pekan',
        ];
    }
}

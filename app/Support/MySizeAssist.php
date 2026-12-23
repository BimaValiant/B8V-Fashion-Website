<?php

namespace App\Support;

use App\Models\User;
use App\Models\UserSizeProfile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class MySizeAssist
{
    private const SESSION_KEY = 'mysize_assist';

    /**
     * Determine the MySize profile scope for a catalog product.
     *
     * @param  array<string, mixed>  $product
     */
    public function scopeForProduct(array $product): ?string
    {
        $chart = $product['chart'] ?? null;

        if ($chart === 'kids') {
            return 'kids';
        }

        if (in_array($chart, ['top', 'pants'], true)) {
            return 'adult';
        }

        return null;
    }

    /**
     * @return array{height_min: int, height_max: int, weight_min: int, weight_max: int}
     */
    public function limits(string $scope): array
    {
        if ($scope === 'kids') {
            return [
                'height_min' => 95,
                'height_max' => 165,
                'weight_min' => 12,
                'weight_max' => 65,
            ];
        }

        return [
            'height_min' => 140,
            'height_max' => 210,
            'weight_min' => 35,
            'weight_max' => 150,
        ];
    }

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public function bodyTypes(): array
    {
        return [
            'ramping' => [
                'label' => 'Ramping',
                'description' => 'Bahu & lingkar tubuh lebih ramping',
            ],
            'proporsional' => [
                'label' => 'Proporsional',
                'description' => 'Proporsi bahu, dada & pinggang seimbang',
            ],
            'berisi' => [
                'label' => 'Berisi',
                'description' => 'Dada atau pinggang lebih bidang',
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public function fitPreferences(string $scope = 'adult'): array
    {
        if ($scope === 'kids') {
            return [
                'pas' => [
                    'label' => 'Pas sekarang',
                    'description' => 'Rapi mengikuti tinggi anak saat ini',
                ],
                'standar' => [
                    'label' => 'Standar',
                    'description' => 'Nyaman untuk bergerak & bermain',
                ],
                'longgar' => [
                    'label' => 'Ruang tumbuh',
                    'description' => 'Sedikit lebih longgar agar awet dipakai',
                ],
            ];
        }

        return [
            'pas' => [
                'label' => 'Pas di badan',
                'description' => 'Siluet rapi mengikuti garis tubuh',
            ],
            'standar' => [
                'label' => 'Standar',
                'description' => 'Jatuh natural sesuai potongan produk',
            ],
            'longgar' => [
                'label' => 'Longgar',
                'description' => 'Ruang ekstra untuk gaya santai / layering',
            ],
        ];
    }

    /**
     * @return array{height: int, weight: int, body_type: string, fit_preference: string}|null
     */
    public function profile(string $scope): ?array
    {
        $user = Auth::user();

        if ($user instanceof User && self::tableAvailable()) {
            $record = $user->sizeProfiles()->where('scope', $scope)->first();

            if ($record !== null) {
                return $this->normalizeProfile($scope, [
                    'height' => $record->height,
                    'weight' => $record->weight,
                    'body_type' => $record->body_type,
                    'fit_preference' => $record->fit_preference,
                ]);
            }

            return null;
        }

        return $this->sessionProfile($scope);
    }

    /**
     * @param  array{height: int|string, weight: int|string, body_type?: string|null, fit_preference?: string|null}  $input
     * @return array{height: int, weight: int, body_type: string, fit_preference: string}
     */
    public function saveProfile(string $scope, array $input): array
    {
        $bodyType = (string) ($input['body_type'] ?? 'proporsional');
        $fitPreference = (string) ($input['fit_preference'] ?? 'standar');

        if (! array_key_exists($bodyType, $this->bodyTypes())) {
            $bodyType = 'proporsional';
        }

        if (! array_key_exists($fitPreference, $this->fitPreferences($scope))) {
            $fitPreference = 'standar';
        }

        $profile = [
            'height' => (int) $input['height'],
            'weight' => (int) $input['weight'],
            'body_type' => $scope === 'kids' ? 'proporsional' : $bodyType,
            'fit_preference' => $fitPreference,
        ];

        $user = Auth::user();

        if ($user instanceof User && self::tableAvailable()) {
            UserSizeProfile::updateOrCreate(
                ['user_id' => $user->id, 'scope' => $scope],
                $profile,
            );

            return $profile;
        }

        $stored = session(self::SESSION_KEY, []);
        $stored = is_array($stored) ? $stored : [];
        $stored[$scope] = $profile;

        session()->put(self::SESSION_KEY, $stored);

        return $profile;
    }

    public function forgetProfile(?string $scope = null): void
    {
        $user = Auth::user();

        if ($user instanceof User && self::tableAvailable()) {
            $query = $user->sizeProfiles();

            if ($scope !== null) {
                $query->where('scope', $scope);
            }

            $query->delete();
        }

        if ($scope === null) {
            session()->forget(self::SESSION_KEY);

            return;
        }

        $stored = session(self::SESSION_KEY, []);

        if (! is_array($stored)) {
            session()->forget(self::SESSION_KEY);

            return;
        }

        unset($stored[$scope]);

        if ($stored === []) {
            session()->forget(self::SESSION_KEY);

            return;
        }

        session()->put(self::SESSION_KEY, $stored);
    }

    public function syncSessionToUser(User $user): void
    {
        if (! self::tableAvailable()) {
            return;
        }

        foreach (['adult', 'kids'] as $scope) {
            $sessionProfile = $this->sessionProfile($scope);

            if ($sessionProfile === null) {
                continue;
            }

            $alreadySaved = $user->sizeProfiles()->where('scope', $scope)->exists();

            if (! $alreadySaved) {
                UserSizeProfile::create([
                    'user_id' => $user->id,
                    'scope' => $scope,
                    ...$sessionProfile,
                ]);
            }
        }

        session()->forget(self::SESSION_KEY);
    }

    /**
     * @return array{height: int, weight: int, body_type: string, fit_preference: string}|null
     */
    private function sessionProfile(string $scope): ?array
    {
        $stored = session(self::SESSION_KEY, []);

        if (! is_array($stored) || ! isset($stored[$scope]) || ! is_array($stored[$scope])) {
            return null;
        }

        return $this->normalizeProfile($scope, $stored[$scope]);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{height: int, weight: int, body_type: string, fit_preference: string}|null
     */
    private function normalizeProfile(string $scope, array $raw): ?array
    {
        $limits = $this->limits($scope);
        $height = filter_var($raw['height'] ?? null, FILTER_VALIDATE_INT);
        $weight = filter_var($raw['weight'] ?? null, FILTER_VALIDATE_INT);
        $bodyType = (string) ($raw['body_type'] ?? 'proporsional');
        $fitPreference = (string) ($raw['fit_preference'] ?? 'standar');

        if ($height === false || $weight === false) {
            return null;
        }

        if ($height < $limits['height_min'] || $height > $limits['height_max']) {
            return null;
        }

        if ($weight < $limits['weight_min'] || $weight > $limits['weight_max']) {
            return null;
        }

        if (! array_key_exists($bodyType, $this->bodyTypes())) {
            $bodyType = 'proporsional';
        }

        if (! array_key_exists($fitPreference, $this->fitPreferences($scope))) {
            $fitPreference = 'standar';
        }

        return [
            'height' => $height,
            'weight' => $weight,
            'body_type' => $bodyType,
            'fit_preference' => $fitPreference,
        ];
    }

    private static function tableAvailable(): bool
    {
        if (! app()->runningUnitTests()) {
            return true;
        }

        return Schema::hasTable('user_size_profiles');
    }

    /**
     * Compute a size recommendation for a product from explicit or session profile data.
     *
     * @param  array<string, mixed>  $product
     * @param  array{height: int, weight: int, body_type?: string, fit_preference?: string}|null  $profile
     * @return array{
     *     size: string,
     *     scope: string,
     *     height: int,
     *     weight: int,
     *     body_type: string,
     *     body_type_label: string,
     *     fit_preference: string,
     *     fit_label: string,
     *     measurement_label: string,
     *     measurement_value: string,
     *     chart_reference: string,
     *     match_status: string,
     *     badge_label: string,
     *     profile_summary: string,
     *     summary: string,
     *     alternative: string|null
     * }|null
     */
    public function recommend(array $product, ?array $profile = null): ?array
    {
        $scope = $this->scopeForProduct($product);

        if ($scope === null || empty($product['size_chart'])) {
            return null;
        }

        $resolvedProfile = $profile !== null
            ? [
                'height' => (int) $profile['height'],
                'weight' => (int) $profile['weight'],
                'body_type' => (string) ($profile['body_type'] ?? 'proporsional'),
                'fit_preference' => (string) ($profile['fit_preference'] ?? 'standar'),
            ]
            : $this->profile($scope);

        if ($resolvedProfile === null) {
            return null;
        }

        return match ($product['chart']) {
            'top' => $this->recommendTop($product, $resolvedProfile),
            'pants' => $this->recommendPants($product, $resolvedProfile),
            'kids' => $this->recommendKids($product, $resolvedProfile),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $product
     * @param  array{height: int, weight: int, body_type: string, fit_preference: string}  $profile
     * @return array<string, mixed>|null
     */
    private function recommendTop(array $product, array $profile): ?array
    {
        $rows = $this->parseChartColumn($product['size_chart'], 'chest');

        if ($rows === []) {
            return null;
        }

        $buildOffset = match ($profile['body_type']) {
            'ramping' => -2.5,
            'berisi' => 3.0,
            default => 0.0,
        };

        $estimatedChest = (int) round(0.22 * $profile['height'] + 0.50 * $profile['weight'] + 26.0 + $buildOffset);

        $fitOffset = match ($profile['fit_preference']) {
            'pas' => -4.5,
            'longgar' => 4.5,
            default => 0.0,
        };

        $targetChest = $estimatedChest + $fitOffset;

        if ($profile['fit_preference'] !== 'pas') {
            if ($profile['height'] >= 184) {
                $targetChest = max($targetChest, 100.0);
            } elseif ($profile['height'] >= 176) {
                $targetChest = max($targetChest, 93.0);
            }
        }

        $selectedIndex = $this->closestRowIndex($rows, $targetChest, $profile['fit_preference'] === 'pas');
        $selectedRow = $rows[$selectedIndex];
        $matchStatus = $this->resolveMatchStatus($estimatedChest, $rows);

        return $this->formatRecommendation(
            scope: 'adult',
            profile: $profile,
            rows: $rows,
            selectedIndex: $selectedIndex,
            measurementLabel: 'Estimasi lingkar dada',
            measurementValue: $estimatedChest.' cm',
            chartColumnLabel: 'lingkar dada',
            chartReference: $selectedRow['raw'],
            matchStatus: $matchStatus,
        );
    }

    /**
     * @param  array<string, mixed>  $product
     * @param  array{height: int, weight: int, body_type: string, fit_preference: string}  $profile
     * @return array<string, mixed>|null
     */
    private function recommendPants(array $product, array $profile): ?array
    {
        $rows = $this->parseChartColumn($product['size_chart'], 'waist');

        if ($rows === []) {
            return null;
        }

        $buildOffset = match ($profile['body_type']) {
            'ramping' => -2.5,
            'berisi' => 3.0,
            default => 0.0,
        };

        $estimatedWaist = (int) round(0.14 * $profile['height'] + 0.58 * $profile['weight'] + 16.0 + $buildOffset);

        $fitOffset = match ($profile['fit_preference']) {
            'pas' => -3.5,
            'longgar' => 3.5,
            default => 0.0,
        };

        $targetWaist = $estimatedWaist + $fitOffset;
        $selectedIndex = $this->closestRowIndex($rows, $targetWaist, $profile['fit_preference'] === 'pas');
        $selectedRow = $rows[$selectedIndex];
        $matchStatus = $this->resolveMatchStatus($estimatedWaist, $rows);

        return $this->formatRecommendation(
            scope: 'adult',
            profile: $profile,
            rows: $rows,
            selectedIndex: $selectedIndex,
            measurementLabel: 'Estimasi lingkar pinggang',
            measurementValue: $estimatedWaist.' cm',
            chartColumnLabel: 'lingkar pinggang',
            chartReference: $selectedRow['raw'],
            matchStatus: $matchStatus,
        );
    }

    /**
     * @param  array<string, mixed>  $product
     * @param  array{height: int, weight: int, body_type: string, fit_preference: string}  $profile
     * @return array<string, mixed>|null
     */
    private function recommendKids(array $product, array $profile): ?array
    {
        $heightRows = $this->parseChartColumn($product['size_chart'], 'height');
        $chestRows = $this->parseChartColumn($product['size_chart'], 'chest');

        if ($heightRows === []) {
            return null;
        }

        $estimatedChest = (int) round(0.22 * $profile['height'] + 0.65 * $profile['weight'] + 19.0);

        $heightOffset = match ($profile['fit_preference']) {
            'pas' => -4.0,
            'longgar' => 6.0,
            default => 0.0,
        };

        $chestOffset = match ($profile['fit_preference']) {
            'pas' => -1.5,
            'longgar' => 2.5,
            default => 0.0,
        };

        $preferTighter = $profile['fit_preference'] === 'pas';
        $heightIndex = $this->closestRowIndex($heightRows, $profile['height'] + $heightOffset, $preferTighter);
        $chestIndex = $chestRows !== []
            ? $this->closestRowIndex($chestRows, $estimatedChest + $chestOffset, $preferTighter)
            : $heightIndex;

        $selectedIndex = max($heightIndex, $chestIndex);
        $selectedRow = $heightRows[$selectedIndex];
        $matchStatus = $this->resolveMatchStatus($profile['height'], $heightRows, upperSlack: 5, lowerSlack: 6);

        return $this->formatRecommendation(
            scope: 'kids',
            profile: $profile,
            rows: $heightRows,
            selectedIndex: $selectedIndex,
            measurementLabel: 'Tinggi & estimasi dada',
            measurementValue: $profile['height'].' cm · ~'.$estimatedChest.' cm',
            chartColumnLabel: 'rentang tinggi',
            chartReference: $selectedRow['raw'],
            matchStatus: $matchStatus,
        );
    }

    /**
     * @param  array<int, array<string, string>>  $sizeChart
     * @return array<int, array{size: string, raw: string, min: float, max: float, mid: float}>
     */
    private function parseChartColumn(array $sizeChart, string $column): array
    {
        $parsed = [];

        foreach ($sizeChart as $row) {
            $size = (string) ($row['size'] ?? '');
            $raw = (string) ($row[$column] ?? '');

            if ($size === '' || $raw === '' || ! preg_match('/(\d+(?:\.\d+)?)(?:\D+(\d+(?:\.\d+)?))?/', $raw, $matches)) {
                continue;
            }

            $min = (float) $matches[1];
            $max = isset($matches[2]) && $matches[2] !== '' ? (float) $matches[2] : $min;

            $parsed[] = [
                'size' => $size,
                'raw' => $raw,
                'min' => $min,
                'max' => $max,
                'mid' => ($min + $max) / 2,
            ];
        }

        return $parsed;
    }

    /**
     * @param  array<int, array{size: string, raw: string, min: float, max: float, mid: float}>  $rows
     */
    private function closestRowIndex(array $rows, float $target, bool $preferSmallerOnTie = false): int
    {
        $bestIndex = 0;
        $bestDistance = PHP_FLOAT_MAX;

        foreach ($rows as $index => $row) {
            $distance = abs($target - $row['mid']);

            if ($distance < $bestDistance - 0.001) {
                $bestDistance = $distance;
                $bestIndex = $index;
            } elseif (abs($distance - $bestDistance) <= 0.001 && ! $preferSmallerOnTie) {
                $bestIndex = $index;
            }
        }

        return $bestIndex;
    }

    /**
     * @param  array<int, array{size: string, raw: string, min: float, max: float, mid: float}>  $rows
     */
    private function resolveMatchStatus(int $measurement, array $rows, int $upperSlack = 3, int $lowerSlack = 4): string
    {
        $first = $rows[0];
        $last = $rows[count($rows) - 1];

        if ($measurement > $last['max'] + $upperSlack) {
            return 'upper_bound';
        }

        if ($measurement < $first['min'] - $lowerSlack) {
            return 'lower_bound';
        }

        return 'ideal';
    }

    /**
     * @param  array{height: int, weight: int, body_type: string, fit_preference: string}  $profile
     * @param  array<int, array{size: string, raw: string, min: float, max: float, mid: float}>  $rows
     * @return array{
     *     size: string,
     *     scope: string,
     *     height: int,
     *     weight: int,
     *     body_type: string,
     *     body_type_label: string,
     *     fit_preference: string,
     *     fit_label: string,
     *     measurement_label: string,
     *     measurement_value: string,
     *     chart_reference: string,
     *     match_status: string,
     *     badge_label: string,
     *     profile_summary: string,
     *     summary: string,
     *     alternative: string|null
     * }
     */
    private function formatRecommendation(
        string $scope,
        array $profile,
        array $rows,
        int $selectedIndex,
        string $measurementLabel,
        string $measurementValue,
        string $chartColumnLabel,
        string $chartReference,
        string $matchStatus,
    ): array {
        $selectedSize = $rows[$selectedIndex]['size'];
        $bodyTypes = $this->bodyTypes();
        $fitPreferences = $this->fitPreferences($scope);
        $bodyTypeLabel = $bodyTypes[$profile['body_type']]['label'] ?? 'Proporsional';
        $fitLabel = $fitPreferences[$profile['fit_preference']]['label'] ?? 'Standar';

        $badgeLabel = match ($matchStatus) {
            'upper_bound' => 'Ukuran terbesar tersedia',
            'lower_bound' => 'Ukuran terkecil tersedia',
            default => 'Cocok untuk profilmu',
        };

        $profileParts = [
            $profile['height'].' cm',
            $profile['weight'].' kg',
        ];

        if ($scope === 'adult') {
            $profileParts[] = $bodyTypeLabel;
        }

        $profileParts[] = 'Potongan '.mb_strtolower($fitLabel);
        $profileSummary = implode(' · ', $profileParts);

        if ($matchStatus === 'upper_bound') {
            $summary = "Ukuran terbesar untuk produk ini adalah {$selectedSize} ({$chartColumnLabel} {$chartReference}). Periksa tabel panduan ukuran untuk memastikan kenyamanan.";
        } elseif ($matchStatus === 'lower_bound') {
            $summary = "Ukuran terkecil untuk produk ini adalah {$selectedSize} ({$chartColumnLabel} {$chartReference}), sehingga potongan mungkin terasa sedikit lebih longgar.";
        } elseif ($scope === 'kids') {
            $summary = "Untuk anak dengan tinggi {$profile['height']} cm dan berat {$profile['weight']} kg, ukuran {$selectedSize} ({$chartColumnLabel} {$chartReference}) paling sesuai untuk preferensi ".mb_strtolower($fitLabel).'.';
        } else {
            $summary = 'Berdasarkan '.mb_strtolower($measurementLabel)." ~{$measurementValue} dan preferensi potongan ".mb_strtolower($fitLabel).", ukuran {$selectedSize} ({$chartColumnLabel} {$chartReference}) paling pas untukmu.";
        }

        $alternative = null;

        if ($matchStatus === 'ideal') {
            if ($profile['fit_preference'] !== 'longgar' && isset($rows[$selectedIndex + 1])) {
                $nextSize = $rows[$selectedIndex + 1]['size'];
                $alternative = "Ingin ruang ekstra yang lebih santai? Pertimbangkan ukuran {$nextSize}.";
            } elseif ($profile['fit_preference'] === 'longgar' && isset($rows[$selectedIndex - 1])) {
                $prevSize = $rows[$selectedIndex - 1]['size'];
                $alternative = "Ingin siluet yang lebih rapi di badan? Pertimbangkan ukuran {$prevSize}.";
            } elseif (isset($rows[$selectedIndex - 1])) {
                $prevSize = $rows[$selectedIndex - 1]['size'];
                $alternative = "Untuk potongan yang lebih ringkas, tersedia ukuran {$prevSize}.";
            }
        }

        return [
            'size' => $selectedSize,
            'scope' => $scope,
            'height' => $profile['height'],
            'weight' => $profile['weight'],
            'body_type' => $profile['body_type'],
            'body_type_label' => $bodyTypeLabel,
            'fit_preference' => $profile['fit_preference'],
            'fit_label' => $fitLabel,
            'measurement_label' => $measurementLabel,
            'measurement_value' => $measurementValue,
            'chart_reference' => $chartReference,
            'match_status' => $matchStatus,
            'badge_label' => $badgeLabel,
            'profile_summary' => $profileSummary,
            'summary' => $summary,
            'alternative' => $alternative,
        ];
    }
}

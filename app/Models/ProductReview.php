<?php

namespace App\Models;

use Database\Factories\ProductReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'user_id',
    'product_slug',
    'reviewer_name',
    'rating',
    'fit_score',
    'purchased_size',
    'purchased_color',
    'reviewer_height',
    'reviewer_weight',
    'title',
    'comment',
    'is_verified_purchase',
])]
class ProductReview extends Model
{
    /** @use HasFactory<ProductReviewFactory> */
    use HasFactory;

    public const FIT_TOO_SMALL = 1;

    public const FIT_SLIGHTLY_SMALL = 2;

    public const FIT_TRUE_TO_SIZE = 3;

    public const FIT_SLIGHTLY_LARGE = 4;

    public const FIT_TOO_LARGE = 5;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<int, string>
     */
    public static function fitLabels(): array
    {
        return [
            self::FIT_TOO_SMALL => 'Terlalu Kecil',
            self::FIT_SLIGHTLY_SMALL => 'Agak Kecil',
            self::FIT_TRUE_TO_SIZE => 'Pas',
            self::FIT_SLIGHTLY_LARGE => 'Agak Besar',
            self::FIT_TOO_LARGE => 'Terlalu Besar',
        ];
    }

    public static function fitLabel(?int $score): ?string
    {
        if ($score === null) {
            return null;
        }

        return self::fitLabels()[$score] ?? null;
    }

    public static function fitVerdictFromAverage(float $average): string
    {
        if ($average < 1.75) {
            return 'Terlalu Kecil';
        }

        if ($average <= 2.60) {
            return 'Agak Kecil';
        }

        if ($average < 3.40) {
            return 'Pas';
        }

        if ($average <= 4.25) {
            return 'Agak Besar';
        }

        return 'Terlalu Besar';
    }

    /**
     * @return array<string, array{label: string, min: int|null, max: int|null}>
     */
    public static function heightRanges(string $scope = 'adult'): array
    {
        if ($scope === 'kids') {
            return [
                'semua' => ['label' => 'Semua tinggi anak', 'min' => null, 'max' => null],
                'under_115' => ['label' => '< 115 cm', 'min' => null, 'max' => 114],
                '115_124' => ['label' => '115–124 cm', 'min' => 115, 'max' => 124],
                '125_134' => ['label' => '125–134 cm', 'min' => 125, 'max' => 134],
                '135_up' => ['label' => '≥ 135 cm', 'min' => 135, 'max' => null],
            ];
        }

        return [
            'semua' => ['label' => 'Semua tinggi badan', 'min' => null, 'max' => null],
            'under_160' => ['label' => '< 160 cm', 'min' => null, 'max' => 159],
            '160_169' => ['label' => '160–169 cm', 'min' => 160, 'max' => 169],
            '170_179' => ['label' => '170–179 cm', 'min' => 170, 'max' => 179],
            '180_up' => ['label' => '≥ 180 cm', 'min' => 180, 'max' => null],
        ];
    }

    /**
     * @return array<string, array{label: string, min: int|null, max: int|null}>
     */
    public static function weightRanges(string $scope = 'adult'): array
    {
        if ($scope === 'kids') {
            return [
                'semua' => ['label' => 'Semua berat anak', 'min' => null, 'max' => null],
                'under_20' => ['label' => '< 20 kg', 'min' => null, 'max' => 19],
                '20_25' => ['label' => '20–25 kg', 'min' => 20, 'max' => 25],
                '26_32' => ['label' => '26–32 kg', 'min' => 26, 'max' => 32],
                '33_up' => ['label' => '≥ 33 kg', 'min' => 33, 'max' => null],
            ];
        }

        return [
            'semua' => ['label' => 'Semua berat badan', 'min' => null, 'max' => null],
            'under_55' => ['label' => '< 55 kg', 'min' => null, 'max' => 54],
            '55_64' => ['label' => '55–64 kg', 'min' => 55, 'max' => 64],
            '65_74' => ['label' => '65–74 kg', 'min' => 65, 'max' => 74],
            '75_up' => ['label' => '≥ 75 kg', 'min' => 75, 'max' => null],
        ];
    }

    public static function heightRangeKeyForValue(int $height, string $scope = 'adult'): string
    {
        foreach (self::heightRanges($scope) as $key => $range) {
            if ($key === 'semua') {
                continue;
            }

            $aboveMin = $range['min'] === null || $height >= $range['min'];
            $belowMax = $range['max'] === null || $height <= $range['max'];

            if ($aboveMin && $belowMax) {
                return $key;
            }
        }

        return 'semua';
    }

    public static function weightRangeKeyForValue(int $weight, string $scope = 'adult'): string
    {
        foreach (self::weightRanges($scope) as $key => $range) {
            if ($key === 'semua') {
                continue;
            }

            $aboveMin = $range['min'] === null || $weight >= $range['min'];
            $belowMax = $range['max'] === null || $weight <= $range['max'];

            if ($aboveMin && $belowMax) {
                return $key;
            }
        }

        return 'semua';
    }

    /**
     * @return array<string, string>
     */
    public static function fitFilterOptions(): array
    {
        return [
            'semua' => 'Semua kesesuaian',
            'kecil' => 'Terasa kecil',
            'pas' => 'Terasa pas',
            'besar' => 'Terasa besar',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function sortOptions(): array
    {
        return [
            'terbaru' => 'Terbaru',
            'rating_tinggi' => 'Rating tertinggi',
            'rating_rendah' => 'Rating terendah',
        ];
    }

    public static function tableAvailable(): bool
    {
        if (! app()->runningUnitTests()) {
            return true;
        }

        return Schema::hasTable('product_reviews');
    }

    /**
     * @return array{
     *     total_count: int,
     *     average_rating: float,
     *     rating_counts: array<int, int>,
     *     rating_percentages: array<int, int>,
     *     fit_count: int,
     *     fit_average: float|null,
     *     fit_label: string|null,
     *     fit_marker_percent: float,
     *     fit_breakdown: array{
     *         kecil: array{count: int, percent: int},
     *         pas: array{count: int, percent: int},
     *         besar: array{count: int, percent: int}
     *     }
     * }
     */
    public static function summaryForProduct(string $slug): array
    {
        if (! self::tableAvailable()) {
            return self::emptySummary();
        }

        $row = self::query()
            ->where('product_slug', $slug)
            ->selectRaw('
                COUNT(*) as total_count,
                AVG(rating) as avg_rating,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as star_5,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as star_4,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as star_3,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as star_2,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as star_1,
                COUNT(fit_score) as fit_count,
                AVG(fit_score) as avg_fit,
                SUM(CASE WHEN fit_score IN (1, 2) THEN 1 ELSE 0 END) as fit_small,
                SUM(CASE WHEN fit_score = 3 THEN 1 ELSE 0 END) as fit_true,
                SUM(CASE WHEN fit_score IN (4, 5) THEN 1 ELSE 0 END) as fit_large
            ')
            ->first();

        $totalCount = (int) ($row?->total_count ?? 0);

        if ($totalCount === 0) {
            return self::emptySummary();
        }

        $ratingCounts = [
            5 => (int) ($row->star_5 ?? 0),
            4 => (int) ($row->star_4 ?? 0),
            3 => (int) ($row->star_3 ?? 0),
            2 => (int) ($row->star_2 ?? 0),
            1 => (int) ($row->star_1 ?? 0),
        ];

        $ratingPercentages = [];

        foreach ($ratingCounts as $star => $count) {
            $ratingPercentages[$star] = (int) round(($count / $totalCount) * 100);
        }

        $fitCount = (int) ($row->fit_count ?? 0);
        $fitAverage = $fitCount > 0 ? round((float) $row->avg_fit, 2) : null;
        $fitLabel = $fitAverage !== null ? self::fitVerdictFromAverage($fitAverage) : null;
        $fitMarkerPercent = $fitAverage !== null
            ? round(max(0.0, min(100.0, (($fitAverage - 1.0) / 4.0) * 100.0)), 1)
            : 50.0;

        $fitSmall = (int) ($row->fit_small ?? 0);
        $fitTrue = (int) ($row->fit_true ?? 0);
        $fitLarge = (int) ($row->fit_large ?? 0);

        return [
            'total_count' => $totalCount,
            'average_rating' => round((float) $row->avg_rating, 1),
            'rating_counts' => $ratingCounts,
            'rating_percentages' => $ratingPercentages,
            'fit_count' => $fitCount,
            'fit_average' => $fitAverage,
            'fit_label' => $fitLabel,
            'fit_marker_percent' => $fitMarkerPercent,
            'fit_breakdown' => [
                'kecil' => [
                    'count' => $fitSmall,
                    'percent' => $fitCount > 0 ? (int) round(($fitSmall / $fitCount) * 100) : 0,
                ],
                'pas' => [
                    'count' => $fitTrue,
                    'percent' => $fitCount > 0 ? (int) round(($fitTrue / $fitCount) * 100) : 0,
                ],
                'besar' => [
                    'count' => $fitLarge,
                    'percent' => $fitCount > 0 ? (int) round(($fitLarge / $fitCount) * 100) : 0,
                ],
            ],
        ];
    }

    /**
     * @return array{
     *     total_count: int,
     *     average_rating: float,
     *     rating_counts: array<int, int>,
     *     rating_percentages: array<int, int>,
     *     fit_count: int,
     *     fit_average: float|null,
     *     fit_label: string|null,
     *     fit_marker_percent: float,
     *     fit_breakdown: array{
     *         kecil: array{count: int, percent: int},
     *         pas: array{count: int, percent: int},
     *         besar: array{count: int, percent: int}
     *     }
     * }
     */
    public static function emptySummary(): array
    {
        return [
            'total_count' => 0,
            'average_rating' => 0.0,
            'rating_counts' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
            'rating_percentages' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
            'fit_count' => 0,
            'fit_average' => null,
            'fit_label' => null,
            'fit_marker_percent' => 50.0,
            'fit_breakdown' => [
                'kecil' => ['count' => 0, 'percent' => 0],
                'pas' => ['count' => 0, 'percent' => 0],
                'besar' => ['count' => 0, 'percent' => 0],
            ],
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function forProduct(Builder $query, string $slug): Builder
    {
        return $query->where('product_slug', $slug);
    }

    /**
     * @param  Builder<self>  $query
     * @param  array{size?: string, height?: string, weight?: string, fit?: string, sort?: string}  $filters
     * @return Builder<self>
     */
    #[Scope]
    protected function applyFilters(Builder $query, array $filters, string $scope = 'adult'): Builder
    {
        $size = (string) ($filters['size'] ?? 'semua');
        $heightKey = (string) ($filters['height'] ?? 'semua');
        $weightKey = (string) ($filters['weight'] ?? 'semua');
        $fit = (string) ($filters['fit'] ?? 'semua');
        $sort = (string) ($filters['sort'] ?? 'terbaru');

        if ($size !== 'semua' && $size !== '') {
            $query->where('purchased_size', $size);
        }

        $heightRanges = self::heightRanges($scope);

        if ($heightKey !== 'semua' && isset($heightRanges[$heightKey])) {
            $range = $heightRanges[$heightKey];
            $query->whereNotNull('reviewer_height');

            if ($range['min'] !== null) {
                $query->where('reviewer_height', '>=', $range['min']);
            }

            if ($range['max'] !== null) {
                $query->where('reviewer_height', '<=', $range['max']);
            }
        }

        $weightRanges = self::weightRanges($scope);

        if ($weightKey !== 'semua' && isset($weightRanges[$weightKey])) {
            $range = $weightRanges[$weightKey];
            $query->whereNotNull('reviewer_weight');

            if ($range['min'] !== null) {
                $query->where('reviewer_weight', '>=', $range['min']);
            }

            if ($range['max'] !== null) {
                $query->where('reviewer_weight', '<=', $range['max']);
            }
        }

        if ($fit === 'kecil') {
            $query->whereIn('fit_score', [self::FIT_TOO_SMALL, self::FIT_SLIGHTLY_SMALL]);
        } elseif ($fit === 'pas') {
            $query->where('fit_score', self::FIT_TRUE_TO_SIZE);
        } elseif ($fit === 'besar') {
            $query->whereIn('fit_score', [self::FIT_SLIGHTLY_LARGE, self::FIT_TOO_LARGE]);
        }

        if ($sort === 'rating_tinggi') {
            return $query->orderByDesc('rating')->orderByDesc('id');
        }

        if ($sort === 'rating_rendah') {
            return $query->orderBy('rating')->orderByDesc('id');
        }

        return $query->latest()->orderByDesc('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'fit_score' => 'integer',
            'reviewer_height' => 'integer',
            'reviewer_weight' => 'integer',
            'is_verified_purchase' => 'boolean',
        ];
    }
}

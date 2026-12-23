<?php

namespace App\Models;

use App\Mail\ProductRestockedMail;
use App\Support\Catalog;
use Database\Factories\RestockNotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'user_id',
    'product_slug',
    'sku',
    'color',
    'size',
    'email',
    'notified_at',
])]
class RestockNotification extends Model
{
    /** @use HasFactory<RestockNotificationFactory> */
    use HasFactory;

    public const SESSION_KEY = 'restock_subscriptions';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function subscriptionKey(string $slug, string $sku, string $size): string
    {
        return "{$slug}|{$sku}|{$size}";
    }

    public static function tableAvailable(): bool
    {
        if (! app()->runningUnitTests()) {
            return true;
        }

        return Schema::hasTable('restock_notifications');
    }

    /**
     * Return all subscribed keys (`slug|sku|size`) active for the current session or authenticated user.
     *
     * @return array<int, string>
     */
    public static function activeKeysForProduct(string $slug, ?User $user = null): array
    {
        $sessionStored = session(self::SESSION_KEY, []);
        $keys = [];

        if (is_array($sessionStored)) {
            foreach ($sessionStored as $key) {
                if (is_string($key) && str_starts_with($key, $slug.'|')) {
                    $keys[] = $key;
                }
            }
        }

        if ($user !== null && $user->email !== '' && self::tableAvailable()) {
            $dbAlerts = self::query()
                ->pending()
                ->where('product_slug', $slug)
                ->where('email', mb_strtolower($user->email))
                ->get(['product_slug', 'sku', 'size']);

            foreach ($dbAlerts as $alert) {
                $keys[] = self::subscriptionKey($alert->product_slug, $alert->sku, $alert->size);
            }
        }

        return array_values(array_unique($keys));
    }

    public static function rememberInSession(string $slug, string $sku, string $size): void
    {
        $stored = session(self::SESSION_KEY, []);
        $stored = is_array($stored) ? $stored : [];
        $stored[] = self::subscriptionKey($slug, $sku, $size);

        session()->put(self::SESSION_KEY, array_values(array_unique($stored)));
    }

    /**
     * Queue restock emails for pending alerts whose variant and size now have stock available.
     *
     * @param  string|array<int, string>|null  $productSlugs
     */
    public static function dispatchAvailableAlerts(string|array|null $productSlugs = null): int
    {
        if (! self::tableAvailable()) {
            return 0;
        }

        if (is_array($productSlugs)) {
            $productSlugs = array_values(array_unique(array_filter(
                $productSlugs,
                fn (mixed $slug): bool => is_string($slug) && $slug !== '',
            )));

            if ($productSlugs === []) {
                return 0;
            }
        }

        Catalog::flushCache();

        $dispatched = 0;

        self::query()
            ->pending()
            ->when(
                is_string($productSlugs),
                fn (Builder $query) => $query->where('product_slug', $productSlugs),
            )
            ->when(
                is_array($productSlugs),
                fn (Builder $query) => $query->whereIn('product_slug', $productSlugs),
            )
            ->chunkById(100, function ($alerts) use (&$dispatched): void {
                foreach ($alerts as $alert) {
                    $product = Catalog::find($alert->product_slug);

                    if ($product === null) {
                        continue;
                    }

                    if (Catalog::stockFor($product, $alert->sku, $alert->size) <= 0) {
                        continue;
                    }

                    DB::transaction(function () use ($alert, $product, &$dispatched): void {
                        $claimed = self::query()
                            ->whereKey($alert->id)
                            ->whereNull('notified_at')
                            ->update(['notified_at' => now()]);

                        if ($claimed === 0) {
                            return;
                        }

                        Mail::to($alert->email)->send(
                            (new ProductRestockedMail($alert, $product))->afterCommit(),
                        );

                        $dispatched++;
                    });
                }
            });

        return $dispatched;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->whereNull('notified_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'notified_at' => 'datetime',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    public const TYPE_READY_STOCK = 'ready_stock';

    public const TYPE_PRE_ORDER = 'pre_order';

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'base_price',
        'weight_grams',
        'type',
        'pre_order_close_at',
        'minimum_dp_percentage',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'weight_grams' => 'integer',
            'is_active' => 'boolean',
            'pre_order_close_at' => 'datetime',
            'minimum_dp_percentage' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name);
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_product')
            ->withPivot(['promo_price', 'discount_percent'])
            ->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeReadyStock(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_READY_STOCK);
    }

    public function scopePreOrder(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_PRE_ORDER);
    }

    public function scopeOpenPreOrder(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_PRE_ORDER)
            ->where(function ($q) {
                $q->whereNull('pre_order_close_at')
                    ->orWhere('pre_order_close_at', '>', now());
            });
    }

    /**
     * Check if product is currently open for pre-order
     */
    public function isPreOrderOpen(): bool
    {
        if ($this->type !== self::TYPE_PRE_ORDER) {
            return false;
        }

        if (! $this->pre_order_close_at) {
            return true;
        }

        return $this->pre_order_close_at->isFuture();
    }

    /**
     * Check if pre-order has been closed (past the close time)
     */
    public function isPreOrderClosed(): bool
    {
        if ($this->type !== self::TYPE_PRE_ORDER) {
            return false;
        }

        if (! $this->pre_order_close_at) {
            return false;
        }

        return now()->greaterThanOrEqualTo($this->pre_order_close_at);
    }

    /**
     * Check if this product can be ordered right now
     */
    public function canBeOrdered(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->type === self::TYPE_PRE_ORDER && $this->isPreOrderClosed()) {
            return false;
        }

        return true;
    }

    /**
     * Get base/original price of this product or variant before discount
     */
    public function getOriginalPrice(?ProductVariant $variant = null): float
    {
        if ($variant && $variant->price !== null && (float) $variant->price > 0) {
            return (float) $variant->price;
        }

        return (float) $this->base_price;
    }

    /**
     * Calculate the public price for a product, including any active event discount.
     *
     * Quantity discounts are applied to the selected checkout as a whole,
     * so account roles never change a product's unit price.
     */
    public function getPriceForUser(?User $user, ?ProductVariant $variant = null): float
    {
        $originalPrice = $this->getOriginalPrice($variant);
        $finalPrice = $originalPrice;

        $eventDiscount = $this->getBestEventDiscount($variant);
        if ($eventDiscount !== null) {
            $finalPrice = min($finalPrice, $eventDiscount['price']);
        }

        return $finalPrice;
    }

    /**
     * Harga publik untuk tampilan storefront (kartu produk & detail produk).
     *
     * Diskon jumlah pesanan baru dihitung saat checkout.
     */
    public function getPublicPrice(?ProductVariant $variant = null): float
    {
        return $this->getPriceForUser(null, $variant);
    }

    /**
     * Best price and event info from every ongoing event this product joins.
     *
     * The event price resolution per event:
     * - promo_price wins when only one scheme is filled,
     * - when both are filled the cheaper result is used,
     * - results at or above the original price are ignored (no real discount).
     *
     * @return array{event: Event, price: float, percent: int}|null
     */
    public function getBestEventDiscount(?ProductVariant $variant = null): ?array
    {
        $originalPrice = $this->getOriginalPrice($variant);

        if ($originalPrice <= 0) {
            return null;
        }

        $ongoingEvents = $this->events->filter(fn (Event $event) => $event->isOngoing());

        $best = null;

        foreach ($ongoingEvents as $event) {
            $pivot = $event->pivot;
            $eventPrice = null;

            if ($pivot->promo_price !== null) {
                $eventPrice = (float) $pivot->promo_price;
            }

            if ($pivot->discount_percent) {
                $percentPrice = round($originalPrice * (1 - ($pivot->discount_percent / 100)));
                $eventPrice = $eventPrice === null ? $percentPrice : min($eventPrice, $percentPrice);
            }

            if ($eventPrice === null || $eventPrice >= $originalPrice || $eventPrice <= 0) {
                continue;
            }

            if ($best === null || $eventPrice < $best['price']) {
                $best = [
                    'event' => $event,
                    'price' => $eventPrice,
                    'percent' => (int) round((1 - ($eventPrice / $originalPrice)) * 100),
                ];
            }
        }

        return $best;
    }

    /**
     * Total stock across all variants
     */
    public function getTotalStockAttribute(): int
    {
        return (int) $this->variants()->sum('stock');
    }

    /**
     * Get main image url or fallback
     */
    public function getPrimaryImageUrlAttribute(): string
    {
        $primary = $this->primaryImage ?: $this->images()->first();

        if ($primary) {
            return ProductImage::resolveUrl($primary->image_path);
        }

        return $this->local_image_urls[0] ?? ProductImage::resolveUrl(null);
    }

    /**
     * Get product images from a public folder whose name matches the product slug.
     *
     * @return list<string>
     */
    public function getLocalImageUrlsAttribute(): array
    {
        $productImageDirectory = public_path('images/product_images');

        if (! is_dir($productImageDirectory)) {
            return [];
        }

        $productTokens = array_unique(explode('-', Str::slug($this->slug)));
        $matchingDirectories = [];

        foreach (glob($productImageDirectory.'/*', GLOB_ONLYDIR) ?: [] as $directory) {
            $folderTokens = array_values(array_filter(explode('-', Str::slug(basename($directory)))));

            if ($folderTokens === [] || array_diff($folderTokens, $productTokens) !== []) {
                continue;
            }

            $matchingDirectories[] = [
                'path' => $directory,
                'specificity' => count($folderTokens),
            ];
        }

        usort(
            $matchingDirectories,
            fn (array $first, array $second) => $second['specificity'] <=> $first['specificity'],
        );

        if (
            $matchingDirectories === []
            || (isset($matchingDirectories[1]) && $matchingDirectories[0]['specificity'] === $matchingDirectories[1]['specificity'])
        ) {
            return [];
        }

        $directory = $matchingDirectories[0]['path'];
        $imagePaths = array_filter(
            glob($directory.'/*.{jpg,jpeg,png,gif,webp,avif}', GLOB_BRACE) ?: [],
            'is_file',
        );
        sort($imagePaths, SORT_NATURAL | SORT_FLAG_CASE);

        $relativeDirectory = 'images/product_images/'.basename($directory);

        return array_map(
            fn (string $imagePath) => ProductImage::resolveUrl($relativeDirectory.'/'.basename($imagePath)),
            $imagePaths,
        );
    }
}

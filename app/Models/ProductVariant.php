<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'color',
        'size',
        'sku',
        'price',
        'mitra_price',
        'wholesale_price',
        'party_price',
        'stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'mitra_price' => 'decimal:2',
            'wholesale_price' => 'decimal:2',
            'party_price' => 'decimal:2',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Get effective price: specific variant price or fallback to product base price
     */
    public function getEffectivePriceAttribute(): float
    {
        if ($this->price !== null && (float) $this->price > 0) {
            return (float) $this->price;
        }

        return (float) ($this->product?->base_price ?? 0);
    }

    /**
     * Combined variant display name e.g. "Hitam - XL" or "Sage Green"
     */
    public function getVariantLabelAttribute(): string
    {
        $parts = array_filter([$this->color, $this->size]);

        return count($parts) > 0 ? implode(' - ', $parts) : 'Standar';
    }
}

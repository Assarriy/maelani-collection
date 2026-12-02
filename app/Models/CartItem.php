<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
        'product_variant_id',
        'quantity',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Harga unit sesuai role akun, kuantitas produk, dan diskon event.
     */
    public function getUnitPriceAttribute(): float
    {
        if (! $this->product) {
            return 0.0;
        }

        return $this->product->getPriceForUser($this->user, $this->productVariant, $this->pricing_quantity);
    }

    /**
     * Subtotal for this line item
     */
    public function getSubtotalAttribute(): float
    {
        return $this->unit_price * $this->quantity;
    }

    /**
     * Harga Best Price/Grosir/Partai untuk pembeli umum sesuai jumlah produk.
     */
    public function getPublicUnitPriceAttribute(): float
    {
        if (! $this->product) {
            return 0.0;
        }

        return $this->product->getPublicPrice($this->productVariant, $this->pricing_quantity);
    }

    /**
     * Subtotal sesuai harga publik dan jumlah produk.
     */
    public function getPublicSubtotalAttribute(): float
    {
        return $this->public_unit_price * $this->quantity;
    }

    /**
     * The selected tier and price label used by the current cart line.
     *
     * @return array{unit_price: float, reference_price: float, price_tier: string, price_label: string}
     */
    public function getPriceDetailsAttribute(): array
    {
        if (! $this->product) {
            return [
                'unit_price' => 0.0,
                'reference_price' => 0.0,
                'price_tier' => 'best_price',
                'price_label' => 'Best Price',
            ];
        }

        return $this->product->getPriceQuote($this->user, $this->productVariant, $this->pricing_quantity);
    }

    public function getPricingQuantityAttribute(): int
    {
        return (int) ($this->attributes['pricing_quantity'] ?? $this->quantity);
    }
}

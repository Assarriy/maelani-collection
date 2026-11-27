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
     * Harga dasar item keranjang, termasuk diskon event yang berlaku umum.
     */
    public function getUnitPriceAttribute(): float
    {
        if (! $this->product) {
            return 0.0;
        }

        return $this->product->getPriceForUser($this->user, $this->productVariant);
    }

    /**
     * Subtotal for this line item
     */
    public function getSubtotalAttribute(): float
    {
        return $this->unit_price * $this->quantity;
    }

    /**
     * Unit price yang boleh tampil sebelum masuk ke halaman checkout.
     *
     * Diskon jumlah pesanan baru dihitung saat checkout.
     */
    public function getPublicUnitPriceAttribute(): float
    {
        if (! $this->product) {
            return 0.0;
        }

        return $this->product->getPublicPrice($this->productVariant);
    }

    /**
     * Subtotal sebelum diskon jumlah pesanan untuk ditampilkan di keranjang.
     */
    public function getPublicSubtotalAttribute(): float
    {
        return $this->public_unit_price * $this->quantity;
    }
}

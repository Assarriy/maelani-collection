<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_DP_PAID = 'dp_paid';

    public const STATUS_PAID = 'paid';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SHIPPED = 'shipped';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_READY_STOCK = 'ready_stock';

    public const TYPE_PRE_ORDER = 'pre_order';

    /**
     * Biaya tambahan saat pembeli mengirim pesanan atas nama dropshipper.
     */
    public const DROPSHIP_FEE = 1000;

    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'customer_phone',
        'customer_address',
        'user_role',
        'type',
        'status',
        'reconfirmed_at',
        'reconfirm_note',
        'subtotal',
        'discount_percentage',
        'discount_amount',
        'total',
        'dp_amount',
        'settlement_amount',
        'remaining_amount',
        'courier',
        'courier_service',
        'shipping_cost',
        'notes',
        'admin_notes',
        'billing_notes',
        // Dropship fields
        'is_dropship',
        'dropshipper_name',
        'dropshipper_phone',
        'dropship_fee',
    ];

    protected function casts(): array
    {
        return [
            'reconfirmed_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_percentage' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'dp_amount' => 'decimal:2',
            'settlement_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'is_dropship' => 'boolean',
            'dropship_fee' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Order $order): void {
            $order->setAttribute(
                'remaining_amount',
                max((float) $order->total - (float) $order->dp_amount - (float) $order->settlement_amount, 0),
            );
        });

        static::updating(function (Order $order) {
            if ($order->isFullyPaid()) {
                $order->setAttribute('remaining_amount', 0);
            }

            if (! $order->isDirty('status')) {
                return;
            }

            // Pesanan dibatalkan -> kembalikan stok; dibatalkan lalu diaktifkan
            // kembali -> potong stok lagi.
            $originalStatus = $order->getOriginal('status');

            if ($order->status === self::STATUS_CANCELLED && $originalStatus !== self::STATUS_CANCELLED) {
                $order->restoreStock();
            }

            if ($order->status !== self::STATUS_CANCELLED && $originalStatus === self::STATUS_CANCELLED) {
                $order->deductStock();
            }

            // Penanda konfirmasi ulang pelanggan hanya berlaku selama status
            // belum diperbarui admin, sehingga hilang begitu admin bertindak.
            $order->reconfirmed_at = null;
            $order->reconfirm_note = null;
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Satu pesanan bisa dikirim ke beberapa alamat sekaligus (kebutuhan
     * reseller/agen), sehingga setiap tujuan pengiriman punya barisnya sendiri.
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /**
     * Indonesian readable label for order status
     */
    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Konfirmasi',
            self::STATUS_CONFIRMED => $this->type === self::TYPE_PRE_ORDER ? 'Menunggu DP' : 'Menunggu Pembayaran',
            self::STATUS_DP_PAID => 'Sudah DP',
            self::STATUS_PAID => 'Lunas',
            self::STATUS_PROCESSING => 'Diproduksi / Diproses',
            self::STATUS_SHIPPED => 'Sedang Dikirim',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public function getBillingStatusLabel(): string
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return 'Dibatalkan';
        }

        if ($this->isFullyPaid() || $this->getOutstandingAmount() <= 0) {
            return 'Lunas';
        }

        if (
            (float) $this->dp_amount > 0
            || \in_array($this->status, [self::STATUS_DP_PAID], true)
            || ($this->type === self::TYPE_PRE_ORDER && $this->status === self::STATUS_PROCESSING)
        ) {
            return 'Sudah DP';
        }

        return $this->type === self::TYPE_PRE_ORDER ? 'Menunggu DP' : 'Belum Dibayar';
    }

    public function getGoodsStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_DP_PAID => 'Belum Diproses',
            self::STATUS_PROCESSING => 'Sedang Diproses',
            self::STATUS_PAID => $this->type === self::TYPE_PRE_ORDER ? 'Sedang Diproses' : 'Belum Diproses',
            self::STATUS_SHIPPED => 'Dikirim',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => 'Belum Diproses',
        };
    }

    public function getOutstandingAmount(): float
    {
        if ($this->isFullyPaid()) {
            return 0;
        }

        return max(
            (float) $this->total - (float) $this->dp_amount - (float) $this->settlement_amount,
            0,
        );
    }

    public function isFullyPaid(): bool
    {
        return \in_array($this->status, [self::STATUS_PAID, self::STATUS_SHIPPED, self::STATUS_COMPLETED], true)
            || ($this->type === self::TYPE_READY_STOCK && $this->status === self::STATUS_PROCESSING);
    }

    public function getMinimumDpAmount(): float
    {
        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->with('product')->get();

        return (float) $items->sum(function (OrderItem $item): float {
            $percentage = $item->minimum_dp_percentage;

            if ($percentage === null && $item->product?->type === self::TYPE_PRE_ORDER) {
                $percentage = $item->product->minimum_dp_percentage;
            }

            if ($percentage === null) {
                return 0;
            }

            $lineTotal = (float) $item->unit_price * $item->quantity;

            return round($lineTotal * ((float) $percentage / 100), 0);
        });
    }

    public function getMinimumDpPercentage(): float
    {
        if ((float) $this->total <= 0) {
            return 0;
        }

        return round(($this->getMinimumDpAmount() / (float) $this->total) * 100, 2);
    }

    /**
     * All order status options in the intended workflow order.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Menunggu Konfirmasi',
            self::STATUS_CONFIRMED => 'Menunggu Pembayaran / Menunggu DP',
            self::STATUS_DP_PAID => 'Sudah DP',
            self::STATUS_PAID => 'Lunas',
            self::STATUS_PROCESSING => 'Diproduksi / Diproses',
            self::STATUS_SHIPPED => 'Sedang Dikirim',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function customerStatusFilterOptions(): array
    {
        return [
            'waiting_payment' => 'Menunggu Pembayaran',
            'dp' => 'DP',
            'paid' => 'Lunas',
            'shipped' => 'Dikirim',
            'completed' => 'Selesai',
        ];
    }

    public function scopeFilterByCustomerStatus(Builder $query, string $filter): Builder
    {
        return match ($filter) {
            'waiting_payment' => $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_CONFIRMED]),
            'dp' => $query->where(function (Builder $query): void {
                $query->where('status', self::STATUS_DP_PAID)
                    ->orWhere(function (Builder $query): void {
                        $query->where('status', self::STATUS_PROCESSING)
                            ->where('type', self::TYPE_PRE_ORDER);
                    });
            }),
            'paid' => $query->where(function (Builder $query): void {
                $query->where('status', self::STATUS_PAID)
                    ->orWhere(function (Builder $query): void {
                        $query->where('status', self::STATUS_PROCESSING)
                            ->where('type', self::TYPE_READY_STOCK);
                    });
            }),
            'shipped' => $query->where('status', self::STATUS_SHIPPED),
            'completed' => $query->where('status', self::STATUS_COMPLETED),
        };
    }

    /**
     * Next statuses reachable from the current status, mapped to the
     * quick-action button label shown in the admin panel.
     *
     * Ready stock: Menunggu Konfirmasi -> Lunas -> Diproses -> Dikirim -> Selesai
     * Pre-Order:   Menunggu Konfirmasi -> Sudah DP -> Diproses -> Lunas -> Dikirim -> Selesai
     *
     * @return array<string, string>
     */
    public function availableStatusTransitions(): array
    {
        return match ($this->status) {
            self::STATUS_PENDING => [
                self::STATUS_CONFIRMED => 'Konfirmasi Pesanan',
            ],
            self::STATUS_CONFIRMED => $this->type === self::TYPE_PRE_ORDER
                ? [
                    self::STATUS_DP_PAID => 'Tandai Sudah DP',
                ]
                : [
                    self::STATUS_PAID => 'Tandai Sudah Dibayar',
                ],
            self::STATUS_DP_PAID => [
                self::STATUS_PROCESSING => 'Mulai Diproses',
            ],
            self::STATUS_PROCESSING => $this->type === self::TYPE_PRE_ORDER
                ? [
                    self::STATUS_PAID => 'Tandai Pelunasan',
                ]
                : [
                    self::STATUS_SHIPPED => 'Kirim Pesanan',
                ],
            self::STATUS_PAID => $this->type === self::TYPE_PRE_ORDER
                ? [
                    self::STATUS_SHIPPED => 'Kirim Pesanan',
                ]
                : [
                    self::STATUS_PROCESSING => 'Mulai Diproses',
                ],
            self::STATUS_SHIPPED => [
                self::STATUS_COMPLETED => 'Tandai Selesai',
            ],
            default => [],
        };
    }

    /**
     * Whether the order may still be moved to the cancelled status.
     */
    public function canBeCancelled(): bool
    {
        return ! in_array($this->status, [self::STATUS_SHIPPED, self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
    }

    /**
     * Potong stok variasi untuk item pesanan yang melacak stok.
     * Dipanggil saat pesanan dibuat dan saat pesanan dibatalkan diaktifkan kembali.
     */
    public function deductStock(): void
    {
        $items = $this->items()
            ->whereHas('product', fn (Builder $query) => $query->where('type', Product::TYPE_READY_STOCK))
            ->get();

        foreach ($items as $item) {
            if ($item->product_variant_id === null) {
                continue;
            }

            $variant = ProductVariant::find($item->product_variant_id);

            if ($variant) {
                $variant->stock = max(0, $variant->stock - $item->quantity);
                $variant->save();
            }
        }
    }

    /**
     * Kembalikan stok variasi untuk item pesanan.
     * Dipanggil saat pesanan dipindah ke status Dibatalkan.
     */
    public function restoreStock(): void
    {
        $items = $this->items()
            ->whereHas('product', fn (Builder $query) => $query->where('type', Product::TYPE_READY_STOCK))
            ->get();

        foreach ($items as $item) {
            if ($item->product_variant_id === null) {
                continue;
            }

            ProductVariant::whereKey($item->product_variant_id)->increment('stock', $item->quantity);
        }
    }

    /**
     * Naikkan status pesanan ke "Sedang Dikirim" begitu seluruh pengiriman
     * pesanan ini sudah diserahkan ke kurir. Status sengaja tidak pernah
     * diturunkan otomatis agar aksi manual admin tetap dihormati.
     */
    public function syncShipmentsStatus(): void
    {
        $shipments = $this->shipments()->get();

        if ($shipments->isEmpty()) {
            return;
        }

        $allShipped = $shipments->every(fn (Shipment $shipment) => in_array(
            $shipment->status,
            [Shipment::STATUS_SHIPPED, Shipment::STATUS_DELIVERED],
            true,
        ));

        if (! $allShipped) {
            return;
        }

        if (in_array($this->status, [self::STATUS_DP_PAID, self::STATUS_PAID, self::STATUS_PROCESSING], true)) {
            $this->update(['status' => self::STATUS_SHIPPED]);
        }
    }

    /**
     * Filament badge color for status
     */
    public function getStatusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'warning',
            self::STATUS_CONFIRMED => 'info',
            self::STATUS_DP_PAID => 'primary',
            self::STATUS_PAID => 'success',
            self::STATUS_PROCESSING => 'purple',
            self::STATUS_SHIPPED => 'cyan',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_CANCELLED => 'danger',
            default => 'gray',
        };
    }

    /**
     * Generate next order number
     */
    public static function generateOrderNumber(): string
    {
        $prefix = 'RGL-'.now()->format('Ymd').'-';
        $latest = static::where('order_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->first();

        if ($latest) {
            $lastNumber = (int) substr($latest->order_number, -4);
            $nextNumber = str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
        } else {
            $nextNumber = '0001';
        }

        return $prefix.$nextNumber;
    }
}

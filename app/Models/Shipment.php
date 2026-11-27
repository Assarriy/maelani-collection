<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Shipment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SHIPPED = 'shipped';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'order_id',
        'recipient_name',
        'phone',
        'full_address',
        'shipping_cost',
        'destination_district_id',
        'destination_subdistrict_id',
        'tracking_number',
        'tracking_proof',
        'status',
        'shipped_at',
    ];

    protected function casts(): array
    {
        return [
            'shipped_at' => 'datetime',
            'shipping_cost' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Shipment $shipment) {
            $hasProof = filled($shipment->tracking_number) || filled($shipment->tracking_proof);

            if ($hasProof) {
                if ($shipment->status === self::STATUS_PENDING) {
                    $shipment->status = self::STATUS_SHIPPED;
                }

                $shipment->shipped_at ??= now();

                return;
            }

            // Resi dikosongkan kembali oleh admin -> kembalikan ke belum dikirim.
            if ($shipment->status === self::STATUS_SHIPPED) {
                $shipment->status = self::STATUS_PENDING;
                $shipment->shipped_at = null;
            }
        });

        static::saved(function (Shipment $shipment) {
            $shipment->order?->syncShipmentsStatus();
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /**
     * Total kuantitas produk yang dikirim pada pengiriman ini.
     */
    public function getTotalQuantityAttribute(): int
    {
        return (int) $this->items->sum('quantity');
    }

    /**
     * Ringkasan kuantitas untuk ditampilkan di form admin.
     */
    public function getItemsSummaryAttribute(): string
    {
        return $this->total_quantity.' pcs';
    }

    /**
     * URL publik gambar bukti resi, null bila belum diunggah.
     */
    public function getTrackingProofUrlAttribute(): ?string
    {
        if (empty($this->tracking_proof)) {
            return null;
        }

        if (str_starts_with($this->tracking_proof, 'http://') || str_starts_with($this->tracking_proof, 'https://')) {
            return $this->tracking_proof;
        }

        $publicDiskDriver = config('filesystems.disks.public.driver') ?? config('filesystems.default');

        if ($publicDiskDriver === 's3') {
            try {
                return Storage::disk('public')->url($this->tracking_proof);
            } catch (\Throwable $e) {
                // Fallback
            }
        }

        try {
            return Storage::disk('public')->url($this->tracking_proof);
        } catch (\Throwable $e) {
            return asset('storage/'.$this->tracking_proof);
        }
    }

    /**
     * Label status pengiriman dalam bahasa Indonesia.
     */
    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Belum Dikirim',
            self::STATUS_SHIPPED => 'Sudah Dikirim',
            self::STATUS_DELIVERED => 'Sudah Diterima',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    /**
     * Filament / Tailwind friendly badge color for the shipment status.
     */
    public function getStatusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'warning',
            self::STATUS_SHIPPED => 'cyan',
            self::STATUS_DELIVERED => 'success',
            self::STATUS_CANCELLED => 'danger',
            default => 'gray',
        };
    }
}

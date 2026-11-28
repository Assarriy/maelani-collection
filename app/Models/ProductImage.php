<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'image_path',
        'sort_order',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getUrlAttribute(): string
    {
        return self::resolveUrl($this->image_path);
    }

    /**
     * Resolve an image path into a public URL.
     *
     * Supports absolute URLs, files placed directly under the public directory
     * (e.g. "images/product_images/..."), and files stored on the public disk
     * (e.g. "products/..."). Falls back to the store logo when empty.
     */
    public static function resolveUrl(?string $path): string
    {
        if (empty($path)) {
            return asset('images/logo.png');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $publicDiskDriver = config('filesystems.disks.public.driver') ?? config('filesystems.default');

        $isLegacyProductImage = str_starts_with($path, 'images/product_images/');

        if ($isLegacyProductImage && $publicDiskDriver === 's3') {
            // Legacy images may live in R2, in public/, or nowhere at all.
            if (Storage::disk('public')->exists($path)) {
                return Storage::disk('public')->url($path);
            }

            if (is_file(public_path($path))) {
                return asset($path);
            }

            return asset('images/logo.png');
        }

        if (
            $isLegacyProductImage
            && ! is_file(public_path($path))
            && ! Storage::disk('public')->exists($path)
        ) {
            return asset('images/logo.png');
        }

        // Files placed directly in public/ (legacy images)
        if (is_file(public_path($path))) {
            return asset($path);
        }

        try {
            return Storage::disk('public')->url($path);
        } catch (\Throwable $exception) {
            return asset('images/logo.png');
        }
    }
}

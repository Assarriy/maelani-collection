<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    private const QUANTITY_DISCOUNT_DEFAULTS = [
        'quantity_discount_tier_1_min_quantity' => '5',
        'quantity_discount_tier_1_percentage' => '10',
        'quantity_discount_tier_2_min_quantity' => '20',
        'quantity_discount_tier_2_percentage' => '15',
    ];

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Retrieve a setting value by key with fallback
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    /**
     * Set/update a setting value
     */
    public static function set(string $key, ?string $value): static
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * @return array<int, array{minimum_quantity: int, percentage: float}>
     */
    public static function getQuantityDiscountTiers(): array
    {
        $values = static::query()
            ->whereIn('key', array_keys(self::QUANTITY_DISCOUNT_DEFAULTS))
            ->pluck('value', 'key')
            ->all();

        return [
            [
                'minimum_quantity' => (int) ($values['quantity_discount_tier_1_min_quantity']
                    ?? self::QUANTITY_DISCOUNT_DEFAULTS['quantity_discount_tier_1_min_quantity']),
                'percentage' => (float) ($values['quantity_discount_tier_1_percentage']
                    ?? self::QUANTITY_DISCOUNT_DEFAULTS['quantity_discount_tier_1_percentage']),
            ],
            [
                'minimum_quantity' => (int) ($values['quantity_discount_tier_2_min_quantity']
                    ?? self::QUANTITY_DISCOUNT_DEFAULTS['quantity_discount_tier_2_min_quantity']),
                'percentage' => (float) ($values['quantity_discount_tier_2_percentage']
                    ?? self::QUANTITY_DISCOUNT_DEFAULTS['quantity_discount_tier_2_percentage']),
            ],
        ];
    }

    public static function getQuantityDiscountPercentage(int $quantity): float
    {
        if ($quantity < 1) {
            return 0.0;
        }

        $tiers = collect(self::getQuantityDiscountTiers())
            ->sortByDesc('minimum_quantity');

        foreach ($tiers as $tier) {
            if ($quantity >= $tier['minimum_quantity']) {
                return $tier['percentage'];
            }
        }

        return 0.0;
    }

    /**
     * Retrieve WhatsApp admin number formatted for wa.me URL (628xxx)
     */
    public static function getWhatsAppFormatted(): string
    {
        $raw = static::get('whatsapp_number', config('app.whatsapp_admin_number', '081249781394'));
        $digits = preg_replace('/[^0-9]/', '', (string) $raw);
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits ?: '6281249781394';
    }
}

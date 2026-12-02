<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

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

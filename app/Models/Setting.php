<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'restaurant_name' => 'Spice Garden',
        'restaurant_tagline' => 'Order from your table',
        'currency' => 'Rs',
        'tax_percent' => '5',
        'wifi_name' => 'SpiceGarden_Guest',
        'wifi_password' => 'welcome123',
        'google_review_url' => 'https://www.google.com/maps',
        'low_stock_threshold' => '5',
        'owner_whatsapp' => '',
        'public_url' => '', // address printed inside the QR codes (empty = the address you opened the admin with)
    ];

    public static function get(string $key, $default = null)
    {
        $all = Cache::rememberForever('settings.all', fn () => static::query()->pluck('value', 'key')->all());

        $value = $all[$key] ?? null;

        return ($value === null || $value === '') ? ($default ?? (self::DEFAULTS[$key] ?? null)) : $value;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings.all');
    }

    public static function money($amount): string
    {
        return static::get('currency').' '.number_format((float) $amount, 2);
    }
}

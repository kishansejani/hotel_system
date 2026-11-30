<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuItem extends Model
{
    protected $fillable = [
        'category_id', 'name', 'description', 'price', 'image', 'prep_time',
        'spice_level', 'is_veg', 'is_available', 'stock', 'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_veg' => 'boolean',
        'is_available' => 'boolean',
        'stock' => 'integer',
    ];

    public const SPICE_LEVELS = ['Not spicy', 'Mild', 'Medium spicy', 'Hot', 'Extra hot'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return Str::startsWith($this->image, ['http://', 'https://'])
            ? $this->image
            : Storage::disk('public')->url($this->image);
    }

    /** Available to order right now (toggle ON and not out of stock). */
    public function isOrderable(): bool
    {
        return $this->is_available && ($this->stock === null || $this->stock > 0);
    }

    public function isLowStock(): bool
    {
        return $this->stock !== null && $this->stock <= (int) Setting::get('low_stock_threshold');
    }
}

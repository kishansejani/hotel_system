<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = [
        'dining_table_id', 'provider', 'provider_order_id', 'provider_payment_id',
        'amount', 'currency', 'status', 'order_ids', 'method', 'error', 'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'order_ids' => 'array',
        'paid_at' => 'datetime',
    ];

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}

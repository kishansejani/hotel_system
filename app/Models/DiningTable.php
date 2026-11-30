<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiningTable extends Model
{
    protected $fillable = ['code', 'name', 'seats', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    /** Orders that belong to the current (unpaid) bill of this table. */
    public function openOrders(): HasMany
    {
        return $this->orders()->where('payment_status', '!=', 'paid')->where('status', '!=', 'cancelled');
    }

    public function getUrlAttribute(): string
    {
        return route('customer.welcome', $this);
    }
}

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
        // The URL inside the QR code: /t/05. Phones must be able to open it, so the owner
        // can set a public address in Admin → Settings (a live domain, or the PC's WiFi IP).
        $base = rtrim((string) Setting::get('public_url'), '/');

        return $base !== ''
            ? $base.route('customer.scan', $this, false)
            : route('customer.scan', $this);
    }
}

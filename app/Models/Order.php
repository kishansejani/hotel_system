<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'received' => 'Order received',
        'preparing' => 'Preparing',
        'ready' => 'Ready',
        'served' => 'Served',
        'cancelled' => 'Cancelled',
    ];

    public const FLOW = ['received', 'preparing', 'ready', 'served'];

    public const PAYMENT_METHODS = [
        'online' => 'Online Payment',
        'cash' => 'Cash at Table',
        'counter' => 'Pay at Counter',
    ];

    protected $fillable = [
        'order_number', 'dining_table_id', 'status', 'subtotal', 'tax', 'total',
        'payment_status', 'payment_method', 'payment_id', 'notes',
        'preparing_at', 'ready_at', 'served_at', 'paid_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'preparing_at' => 'datetime',
        'ready_at' => 'datetime',
        'served_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public static function nextNumber(): int
    {
        $max = static::max('order_number');

        return $max ? ((int) $max + 1) : 101;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function nextStatus(): ?string
    {
        $i = array_search($this->status, self::FLOW, true);

        return $i === false ? null : (self::FLOW[$i + 1] ?? null);
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $stamp = ['preparing' => 'preparing_at', 'ready' => 'ready_at', 'served' => 'served_at'][$status] ?? null;
        if ($stamp && ! $this->{$stamp}) {
            $this->{$stamp} = now();
        }
        $this->save();
    }

    /** Compact array for JSON polling endpoints (KDS, status tracker, waiter). */
    public function toLiveArray(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->order_number,
            'table' => $this->diningTable?->name,
            'table_code' => $this->diningTable?->code,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'total' => (float) $this->total,
            'notes' => $this->notes,
            'payment_status' => $this->payment_status,
            'created_at' => $this->created_at->toIso8601String(),
            'items' => $this->items->map(fn ($i) => [
                'name' => $i->name,
                'qty' => $i->quantity,
                'notes' => $i->notes,
            ])->values(),
        ];
    }
}

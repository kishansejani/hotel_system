<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'owner' => 'Owner',
        'kitchen' => 'Kitchen Staff',
        'waiter' => 'Waiter',
    ];

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'orders_seen_at' => 'datetime',
            'payments_seen_at' => 'datetime',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    /** Where to land after login. */
    public function homeRoute(): string
    {
        return match ($this->role) {
            'owner' => route('admin.dashboard'),
            'kitchen' => route('kitchen.index'),
            default => route('waiter.index'),
        };
    }
}

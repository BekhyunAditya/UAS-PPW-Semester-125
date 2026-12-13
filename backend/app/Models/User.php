<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function customer()
    {
        return $this->hasOne(Customer::class);
    }

    public function partner()
    {
        return $this->hasOne(Partner::class);
    }

    public function isAdmin(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        $this->loadMissing('role');
        $roleName = $this->role?->role_name;
        return in_array($roleName, ['Admin', 'Super_Admin'], true);
    }

    public function isInternalStaff(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        $this->loadMissing('role');
        $roleName = $this->role?->role_name;
        return in_array($roleName, ['Admin', 'Super_Admin', 'Customer_Support'], true);
    }

    public function isPartner(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        $this->loadMissing('role');
        return $this->role?->role_name === 'Partner';
    }
}

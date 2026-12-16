<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Users extends Authenticatable
{
    protected $table = 'users';
    protected $primaryKey = 'id_user';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_user',
        'name',
        'email',
        'password',
        'role',
        'no_phone',
        'address',
        'birth_date',
        'gender',
        'photo',
    ];

    protected $hidden = ['password'];

    public function orders(): HasMany
    {
        return $this->hasMany(Orders::class, 'id_user', 'id_user');
    }
}
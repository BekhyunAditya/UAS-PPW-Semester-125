<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Admin extends Model
{
    protected $table = 'admin';

    protected $primaryKey = 'id_admin';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_admin',
        'nama_admin',
        'username',
        'email',
        'password',
        'telp',
    ];

    protected $hidden = ['password'];
}

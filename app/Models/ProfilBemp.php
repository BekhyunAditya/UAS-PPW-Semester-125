<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'nama_organisasi',
    'deskripsi',
    'visi',
    'misi',
    'gambar',
    'email',
    'alamat',
    'instagram',
    'tiktok',
    'youtube',
])]
class ProfilBemp extends Model
{
    protected $table = 'profil_bemp';

    protected $primaryKey = 'id_profil';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $attributes = [
        'id_profil' => 1,
    ];
}

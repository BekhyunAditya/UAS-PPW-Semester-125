<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriKas extends Model
{
    protected $table = 'kategori_kas';

    protected $primaryKey = 'id_kategori';

    protected $fillable = [
        'nama_kategori',
        'jenis',
    ];

    public function kas(): HasMany
    {
        return $this->hasMany(Kas::class, 'id_kategori', 'id_kategori');
    }
}
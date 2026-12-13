<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisOlahraga extends Model
{
    use HasFactory;

    protected $table = 'jenis_olahraga';

    protected $primaryKey = 'id_jenis';
    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_jenis',
        'nama_jenis',
        'deskripsi',
    ];

    public function lapangan(): HasMany
    {
        return $this->hasMany(Lapangan::class, 'id_jenis', 'id_jenis');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'id_divisi',
    'dibuat_oleh',
    'agenda',
    'deskripsi',
    'lokasi',
    'mulai',
    'selesai',
    'status',
    'kode_absensi_hash',
    'absensi_dibuka_pada',
    'absensi_ditutup_pada',
    'sesi_absensi_aktif',
])]
#[Hidden(['kode_absensi_hash'])]
class Rapat extends Model
{
    protected $table = 'rapat';

    protected $primaryKey = 'id_rapat';

    protected function casts(): array
    {
        return [
            'mulai' => 'datetime',
            'selesai' => 'datetime',
            'absensi_dibuka_pada' => 'datetime',
            'absensi_ditutup_pada' => 'datetime',
            'sesi_absensi_aktif' => 'boolean',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'id_divisi');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Absensi::class, 'id_rapat');
    }
}

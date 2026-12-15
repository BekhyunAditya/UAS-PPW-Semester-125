<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'id_periode',
    'id_divisi_1',
    'id_divisi_2',
    'id_user',
    'nama',
    'nim',
    'email',
    'no_whatsapp',
    'angkatan',
    'alasan',
    'tautan_berkas',
    'berkas_krs',
    'berkas_cv',
    'status',
    'catatan_seleksi',
    'id_divisi_diterima',
])]
class Pendaftaran extends Model
{
    protected $table = 'pendaftaran';

    protected $primaryKey = 'id_pendaftaran';

    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PeriodeOprec::class, 'id_periode');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function firstChoiceDivision(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'id_divisi_1', 'id_divisi');
    }

    public function secondChoiceDivision(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'id_divisi_2', 'id_divisi');
    }

    public function acceptedDivision(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'id_divisi_diterima', 'id_divisi');
    }
}

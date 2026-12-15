<?php

namespace App\Models;

use App\Enums\KategoriPengumuman;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'dibuat_oleh',
    'judul',
    'isi',
    'kategori',
    'status',
    'visibilitas',
    'gambar',
    'tanggal_publikasi',
])]
class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected $primaryKey = 'id_pengumuman';

    protected function casts(): array
    {
        return [
            'kategori' => KategoriPengumuman::class,
            'tanggal_publikasi' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}

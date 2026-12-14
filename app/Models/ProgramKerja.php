<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'dibuat_oleh',
    'judul',
    'ringkasan',
    'deskripsi',
    'gambar',
    'kategori',
    'status',
    'tanggal_pelaksanaan',
])]
class ProgramKerja extends Model
{
    protected $table = 'program_kerja';

    protected $primaryKey = 'id_program_kerja';

    protected function casts(): array
    {
        return [
            'tanggal_pelaksanaan' => 'date',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public static function gambarUnggahan(?string $path): bool
    {
        return preg_match('#^proker/[a-zA-Z0-9]{40}\.(?:jpe?g|png)$#D', $path ?? '') === 1;
    }
}

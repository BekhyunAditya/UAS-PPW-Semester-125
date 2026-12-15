<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_periode', 'tanggal_buka', 'tanggal_tutup', 'status', 'persyaratan'])]
class PeriodeOprec extends Model
{
    protected $table = 'periode_oprec';

    protected $primaryKey = 'id_periode';

    protected function casts(): array
    {
        return [
            'tanggal_buka' => 'datetime',
            'tanggal_tutup' => 'datetime',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'id_periode');
    }
}

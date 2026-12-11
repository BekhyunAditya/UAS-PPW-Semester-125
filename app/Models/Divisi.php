<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_divisi', 'deskripsi', 'aktif'])]
class Divisi extends Model
{
    protected $table = 'divisi';

    protected $primaryKey = 'id_divisi';

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'id_divisi');
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(Rapat::class, 'id_divisi');
    }

    public function firstChoiceApplications(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'id_divisi_1');
    }

    public function secondChoiceApplications(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'id_divisi_2');
    }

    public function acceptedApplications(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'id_divisi_diterima');
    }
}

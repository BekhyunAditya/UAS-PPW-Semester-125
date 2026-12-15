<?php

namespace App\Models;

use App\Enums\JabatanStruktur;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nama', 'jabatan', 'foto', 'urutan'])]
class Struktur extends Model
{
    protected $table = 'struktur';

    protected $primaryKey = 'id_struktur';

    protected function casts(): array
    {
        return [
            'jabatan' => JabatanStruktur::class,
            'urutan' => 'integer',
        ];
    }
}

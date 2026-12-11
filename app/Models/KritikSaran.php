<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nama', 'email', 'subjek', 'kategori', 'pesan', 'status'])]
class KritikSaran extends Model
{
    protected $table = 'kritik_saran';

    protected $primaryKey = 'id_kritik_saran';
}

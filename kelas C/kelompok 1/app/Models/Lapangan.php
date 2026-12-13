<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lapangan extends Model
{
    use HasFactory;

    protected $table = 'lapangan';

    protected $primaryKey = 'id_lapangan';
    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_lapangan',
        'id_jenis',
        'nama_lapangan',
        'harga_per_jam',
        'lokasi',
        'status',
    ];

    public function jenisOlahraga(): BelongsTo
    {
        return $this->belongsTo(JenisOlahraga::class, 'id_jenis', 'id_jenis');
    }

    public function booking(): HasMany
    {
        return $this->hasMany(Booking::class, 'id_lapangan', 'id_lapangan');
    }
}

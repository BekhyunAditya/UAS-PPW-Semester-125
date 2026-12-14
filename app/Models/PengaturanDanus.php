<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengaturanDanus extends Model
{
    protected $table = 'pengaturan_danus';
    protected $primaryKey = 'id_event';

    protected $fillable = [
        'dibuat_oleh',
        'nama_event',
        'pemesanan_mulai',
        'pemesanan_tutup',
        'pengambilan_mulai',
        'pengambilan_selesai',
        'lokasi_pengambilan',
        'gambar_qris',
        'status',
    ];

    protected $casts = [
        'pemesanan_mulai'     => 'datetime',
        'pemesanan_tutup'     => 'datetime',
        'pengambilan_mulai'   => 'datetime',
        'pengambilan_selesai' => 'datetime',
    ];

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function menu(): HasMany
    {
        return $this->hasMany(MenuDanus::class, 'id_event', 'id_event');
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(PesananDanus::class, 'id_event', 'id_event');
    }
}

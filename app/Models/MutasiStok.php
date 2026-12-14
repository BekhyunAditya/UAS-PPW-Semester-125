<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';
    protected $primaryKey = 'id_mutasi';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_menu',
        'id_pesanan',
        'dicatat_oleh',
        'jenis',
        'aktivitas',
        'jumlah',
        'stok_sebelum',
        'stok_sesudah',
        'keterangan',
        'created_at',
    ];

    protected $casts = [
        'jumlah'       => 'integer',
        'stok_sebelum' => 'integer',
        'stok_sesudah' => 'integer',
        'created_at'   => 'datetime',
    ];

    public function menu(): BelongsTo
    {
        return $this->belongsTo(MenuDanus::class, 'id_menu', 'id_menu');
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(PesananDanus::class, 'id_pesanan', 'id_pesanan');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}

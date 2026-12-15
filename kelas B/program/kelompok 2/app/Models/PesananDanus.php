<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PesananDanus extends Model
{
    protected $table = 'pesanan_danus';
    protected $primaryKey = 'id_pesanan';

    protected $fillable = [
        'id_event',
        'kode_pesanan',
        'nama_pembeli',
        'no_whatsapp',
        'total',
        'metode_pembayaran',
        'metode_penerimaan',
        'jam_penerimaan',
        'lokasi_pengantaran',
        'status_pembayaran',
        'status_pesanan',
        'bukti_pembayaran',
        'batas_waktu_bayar',
        'diverifikasi_oleh',
        'waktu_verifikasi',
        'diambil_pada',
        'dibatalkan_pada',
        'catatan',
    ];

    protected $casts = [
        'total'             => 'float',
        'batas_waktu_bayar' => 'datetime',
        'waktu_verifikasi'  => 'datetime',
        'diambil_pada'      => 'datetime',
        'dibatalkan_pada'   => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(PengaturanDanus::class, 'id_event', 'id_event');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function kas(): HasOne
    {
        return $this->hasOne(Kas::class, 'id_pesanan', 'id_pesanan');
    }
}

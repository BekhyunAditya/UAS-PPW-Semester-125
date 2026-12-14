<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuDanus extends Model
{
    protected $table = 'menu_danus';
    protected $primaryKey = 'id_menu';

    protected $fillable = [
        'id_event',
        'nama_produk',
        'kategori',
        'deskripsi',
        'harga',
        'stok',
        'satuan',
        'foto',
        'aktif',
    ];

    protected $casts = [
        'harga' => 'float',
        'stok'  => 'integer',
        'aktif' => 'boolean',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(PengaturanDanus::class, 'id_event', 'id_event');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemPesanan::class, 'id_menu', 'id_menu');
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'id_menu', 'id_menu');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemPesanan extends Model
{
    protected $table = 'item_pesanan';
    protected $primaryKey = 'id_item';

    protected $fillable = [
        'id_pesanan',
        'id_menu',
        'jumlah',
        'harga_satuan',
    ];

    protected $casts = [
        'jumlah'       => 'integer',
        'harga_satuan' => 'float',
    ];

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(PesananDanus::class, 'id_pesanan', 'id_pesanan');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(MenuDanus::class, 'id_menu', 'id_menu');
    }
}

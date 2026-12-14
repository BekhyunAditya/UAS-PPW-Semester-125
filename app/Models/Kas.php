<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kas extends Model
{
    protected $table = 'kas';

    protected $primaryKey = 'id_kas';

    protected $fillable = [
        'id_pesanan',
        'dicatat_oleh',
        'tanggal',
        'jenis',
        'keterangan',
        'jumlah',
        'id_kategori',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'jumlah'  => 'float',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriKas::class, 'id_kategori', 'id_kategori');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh', 'id');
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(PesananDanus::class, 'id_pesanan', 'id_pesanan');
    }
}

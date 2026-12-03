<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model OrderItem (Layer Model dalam arsitektur MVC).
 * Menyimpan rincian menu yang dipesan beserta snapshot harga satuan saat transaksi.
 */
class OrderItem extends Model
{
    use HasFactory;

    /**
     * Atribut yang diizinkan untuk mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'menu_id',
        'qty',
        'harga_satuan',
        'subtotal',
    ];

    /**
     * Konversi tipe atribut numerik.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'harga_satuan' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    /**
     * Relasi Many-to-One: setiap item merujuk ke satu header pesanan (Order).
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi Many-to-One: setiap item merujuk ke satu entri katalog Menu.
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }
}

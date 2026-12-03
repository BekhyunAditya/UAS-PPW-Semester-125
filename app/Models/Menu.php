<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Menu (Layer Model dalam arsitektur MVC).
 * Merepresentasikan katalog makanan, minuman, dan snack yang dikelola Admin/Dapur.
 */
class Menu extends Model
{
    use HasFactory;

    public const KATEGORI_MAKANAN = 'Makanan';

    public const KATEGORI_MINUMAN = 'Minuman';

    public const KATEGORI_SNACK = 'Snack';

    public const KATEGORI_LIST = [
        self::KATEGORI_MAKANAN,
        self::KATEGORI_MINUMAN,
        self::KATEGORI_SNACK,
    ];

    /**
     * Atribut yang diizinkan untuk mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_menu',
        'kategori',
        'deskripsi',
        'harga',
        'rating',
        'gambar',
        'is_tersedia',
    ];

    /**
     * Konversi tipe data atribut saat diakses atau diserialisasi ke JSON.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'rating' => 'decimal:1',
            'is_tersedia' => 'boolean',
        ];
    }

    /**
     * Relasi One-to-Many: satu menu dapat muncul di banyak baris detail pesanan.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Query scope: menyaring hanya menu yang sedang tersedia.
     */
    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('is_tersedia', true);
    }

    /**
     * Query scope: menyaring menu berdasarkan kategori (Makanan/Minuman/Snack).
     */
    public function scopeKategori(Builder $query, ?string $kategori): Builder
    {
        if (filled($kategori) && $kategori !== 'Semua') {
            $query->where('kategori', $kategori);
        }

        return $query;
    }

    /**
     * Query scope: pencarian real-time berdasarkan nama menu atau deskripsi.
     */
    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        if (filled($keyword)) {
            $query->where(function (Builder $subQuery) use ($keyword): void {
                $subQuery->where('nama_menu', 'like', "%{$keyword}%")
                    ->orWhere('deskripsi', 'like', "%{$keyword}%");
            });
        }

        return $query;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Model Order (Layer Model dalam arsitektur MVC).
 * Menyimpan transaksi preorder, status antrean harian, dan aturan transisi status.
 *
 * @property int $id
 * @property int $user_id
 * @property string $kode_antrean
 * @property string $pickup_time
 * @property string|null $catatan
 * @property int $total_harga
 * @property string $status
 * @property Carbon|null $tanggal_pesan
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 * @property-read Collection<int, OrderItem> $items
 */
class Order extends Model
{
    use HasFactory;

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_DISIAPKAN = 'disiapkan';

    public const STATUS_SIAP_DIAMBIL = 'siap_diambil';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    /**
     * Pilihan waktu pengambilan pesanan (pickup time) resmi kantin.
     */
    public const PICKUP_TIMES = [
        'Istirahat 1 (10:00 - 10:15 WIB)',
        'Istirahat 2 (12:00 - 12:30 WIB)',
        'Jam Pulang (15:00 WIB)',
    ];

    /**
     * Peta transisi status berurutan (maju satu tahap, tidak bisa mundur).
     *
     * @var array<string, string>
     */
    public const STATUS_TRANSITIONS = [
        self::STATUS_DITERIMA => self::STATUS_DISIAPKAN,
        self::STATUS_DISIAPKAN => self::STATUS_SIAP_DIAMBIL,
        self::STATUS_SIAP_DIAMBIL => self::STATUS_SELESAI,
    ];

    /**
     * Atribut yang diizinkan untuk mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'kode_antrean',
        'pickup_time',
        'catatan',
        'total_harga',
        'status',
        'tanggal_pesan',
    ];

    /**
     * Konversi tipe atribut otomatis.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_harga' => 'integer',
            'tanggal_pesan' => 'date:Y-m-d',
        ];
    }

    /**
     * Relasi Many-to-One: setiap pesanan dimiliki oleh satu pembeli (User).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi One-to-Many: satu pesanan memiliki satu atau lebih item menu.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Aturan bisnis pembatalan: pembeli HANYA boleh membatalkan saat status masih 'diterima'.
     */
    public function canBeCancelled(): bool
    {
        return $this->status === self::STATUS_DITERIMA;
    }

    /**
     * Mengembalikan status berikutnya dalam alur dapur, atau null jika sudah selesai/dibatalkan.
     */
    public function nextStatus(): ?string
    {
        return self::STATUS_TRANSITIONS[$this->status] ?? null;
    }

    /**
     * Memvalidasi agar transisi status selalu maju berurutan dan tidak mengubah pesanan final.
     */
    public function canTransitionTo(string $targetStatus): bool
    {
        return $this->nextStatus() === $targetStatus;
    }

    /**
     * Menghasilkan kode antrean harian berurutan (#A001, #A002, dst.).
     * Panggil method ini di dalam DB::transaction() agar aman dari race condition.
     */
    public static function generateKodeAntrean(string $tanggalPesan): string
    {
        // Baris counter dibuat secara idempoten. Setelah itu baris tanggal tersebut
        // dikunci sehingga checkout bersamaan memperoleh nomor berbeda.
        DB::table('daily_queue_counters')->insertOrIgnore([
            'tanggal' => $tanggalPesan,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $counter = DB::table('daily_queue_counters')
            ->where('tanggal', $tanggalPesan)
            ->lockForUpdate()
            ->first();

        if (! $counter) {
            throw new \RuntimeException('Counter antrean harian gagal dibuat.');
        }

        $nextNumber = ((int) $counter->last_number) + 1;

        DB::table('daily_queue_counters')
            ->where('tanggal', $tanggalPesan)
            ->update([
                'last_number' => $nextNumber,
                'updated_at' => now(),
            ]);

        return sprintf('#A%03d', $nextNumber);
    }
}

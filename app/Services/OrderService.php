<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service Layer untuk logika transaksi pesanan & antrean KantinKuy.
 *
 * Memusatkan aturan bisnis (checkout transaksional, kalkulasi harga di server,
 * generator kode antrean harian, transisi status berurutan, dan pembatalan)
 * agar digunakan secara konsisten oleh REST API (Fase 3) dan Web Controller (Fase 4).
 */
class OrderService
{
    /**
     * Membuat pesanan preorder baru di dalam DB::transaction().
     *
     * Aturan keamanan & bisnis:
     * 1. Selalu membaca harga asli dari tabel `menus` (mengabaikan harga dari klien).
     * 2. Menolak pesanan jika salah satu menu sedang tidak tersedia (is_tersedia = false).
     * 3. Menghasilkan kode_antrean berurutan per hari (#A001, #A002, dst.) secara atomik.
     *
     * @param  array{pickup_time: string, catatan?: string|null, items: array<int, array{menu_id: int, qty: int}>}  $payload
     *
     * @throws ValidationException
     */
    public function createOrder(User $pembeli, array $payload): Order
    {
        return DB::transaction(function () use ($pembeli, $payload): Order {
            $menuIds = collect($payload['items'])->pluck('menu_id')->all();

            // Ambil menu asli dari database dengan lock agar status & harga konsisten selama transaksi
            $menus = Menu::query()
                ->whereIn('id', $menuIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $orderItemsData = [];
            $totalHarga = 0;

            foreach ($payload['items'] as $index => $item) {
                $menu = $menus->get((int) $item['menu_id']);

                if (! $menu) {
                    throw ValidationException::withMessages([
                        "items.{$index}.menu_id" => ['Menu yang dipilih tidak ditemukan.'],
                    ]);
                }

                if (! $menu->is_tersedia) {
                    throw ValidationException::withMessages([
                        "items.{$index}.menu_id" => ["Menu \"{$menu->nama_menu}\" sedang tidak tersedia."],
                    ]);
                }

                $qty = (int) $item['qty'];
                $hargaSatuan = (int) $menu->harga; // Sumber kebenaran mutlak dari tabel menus
                $subtotal = $hargaSatuan * $qty;

                $totalHarga += $subtotal;

                $orderItemsData[] = [
                    'menu_id' => $menu->id,
                    'qty' => $qty,
                    'harga_satuan' => $hargaSatuan,
                    'subtotal' => $subtotal,
                ];
            }

            $tanggalPesan = now()->toDateString();
            $kodeAntrean = Order::generateKodeAntrean($tanggalPesan);

            $order = $pembeli->orders()->create([
                'kode_antrean' => $kodeAntrean,
                'pickup_time' => $payload['pickup_time'],
                'catatan' => isset($payload['catatan']) ? trim((string) $payload['catatan']) ?: null : null,
                'total_harga' => $totalHarga,
                'status' => Order::STATUS_DITERIMA,
                'tanggal_pesan' => $tanggalPesan,
            ]);

            $order->items()->createMany($orderItemsData);

            return $order->load([
                'user:id,nama,email,nomor_induk,role',
                'items.menu:id,nama_menu,kategori,harga,gambar',
            ]);
        });
    }

    /**
     * Mencari pesanan berdasarkan kode antrean (mendukung format 'A001', '#A001', maupun '%23A001').
     * Jika tanggal tidak ditentukan, memprioritaskan pesanan hari ini lalu fallback ke pesanan terbaru.
     */
    public function findByKode(string $rawKode, ?string $tanggal = null): ?Order
    {
        $normalized = '#' . strtoupper(ltrim(trim(urldecode($rawKode)), '#'));

        $baseQuery = Order::query()
            ->with([
                'user:id,nama,email,nomor_induk,role',
                'items.menu:id,nama_menu,kategori,harga,gambar',
            ])
            ->where('kode_antrean', $normalized);

        if (filled($tanggal)) {
            return (clone $baseQuery)->whereDate('tanggal_pesan', $tanggal)->first();
        }

        // Prioritaskan antrean hari ini terlebih dahulu
        $todayOrder = (clone $baseQuery)
            ->whereDate('tanggal_pesan', now()->toDateString())
            ->first();

        return $todayOrder ?? $baseQuery->orderByDesc('tanggal_pesan')->orderByDesc('id')->first();
    }

    /**
     * Memperbarui status pesanan secara berurutan (diterima -> disiapkan -> siap_diambil -> selesai).
     * Menolak transisi mundur, melompat, atau mengubah pesanan yang sudah selesai/dibatalkan.
     *
     * @throws DomainException
     */
    public function updateStatus(Order $order, string $targetStatus): Order
    {
        return DB::transaction(function () use ($order, $targetStatus): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $lockedOrder->canTransitionTo($targetStatus)) {
                $nextAllowed = $lockedOrder->nextStatus();

                if ($nextAllowed === null) {
                    throw new DomainException(
                        "Pesanan {$lockedOrder->kode_antrean} sudah berstatus '{$lockedOrder->status}' dan tidak dapat diubah lagi."
                    );
                }

                throw new DomainException(
                    "Transisi status tidak valid untuk pesanan {$lockedOrder->kode_antrean}. "
                    ."Status saat ini '{$lockedOrder->status}', tahap selanjutnya yang diizinkan adalah '{$nextAllowed}'."
                );
            }

            $lockedOrder->update(['status' => $targetStatus]);

            return $lockedOrder->load([
                'user:id,nama,email,nomor_induk,role',
                'items.menu:id,nama_menu,kategori,harga,gambar',
            ]);
        });
    }

    /**
     * Membatalkan pesanan pembeli HANYA jika status masih 'diterima'.
     *
     * @throws DomainException
     */
    public function cancelOrder(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $lockedOrder->canBeCancelled()) {
                throw new DomainException(
                    "Pesanan {$lockedOrder->kode_antrean} tidak dapat dibatalkan karena status saat ini sudah '{$lockedOrder->status}'. "
                    ."Pembatalan hanya diperbolehkan saat status masih 'diterima'."
                );
            }

            $lockedOrder->update(['status' => Order::STATUS_DIBATALKAN]);

            return $lockedOrder->load([
                'user:id,nama,email,nomor_induk,role',
                'items.menu:id,nama_menu,kategori,harga,gambar',
            ]);
        });
    }

    /**
     * Menyusun struktur timeline antrean untuk respons API dan UI Live Queue.
     *
     * @return array<string, mixed>
     */
    public function buildTimeline(Order $order): array
    {
        $steps = [
            Order::STATUS_DITERIMA => 'Pesanan Diterima',
            Order::STATUS_DISIAPKAN => 'Sedang Disiapkan',
            Order::STATUS_SIAP_DIAMBIL => 'Siap Diambil',
            Order::STATUS_SELESAI => 'Selesai',
        ];

        $keys = array_keys($steps);
        $isCancelled = $order->status === Order::STATUS_DIBATALKAN;
        $currentIndex = $isCancelled ? -1 : (int) array_search($order->status, $keys, true);

        $timeline = [];
        foreach ($keys as $index => $key) {
            $timeline[] = [
                'status' => $key,
                'label' => $steps[$key],
                'completed' => ! $isCancelled && $index <= $currentIndex,
                'current' => ! $isCancelled && $index === $currentIndex,
            ];
        }

        return [
            'current_status' => $order->status,
            'next_status' => $order->nextStatus(),
            'can_be_cancelled' => $order->canBeCancelled(),
            'is_cancelled' => $isCancelled,
            'steps' => $timeline,
        ];
    }
}

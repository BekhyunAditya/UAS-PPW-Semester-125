<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * AdminDashboardController (Layer Controller - Dashboard Antrean Dapur).
 *
 * Seluruh route controller ini diproteksi middleware `auth` + `role:admin`
 * sehingga mengembalikan 403 Forbidden jika diakses oleh Pembeli.
 */
class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    /**
     * GET /admin/dashboard - Menampilkan daftar antrean harian & ringkasan status dapur.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tanggal' => ['sometimes', 'date_format:Y-m-d'],
            'status' => ['sometimes', 'string', \Illuminate\Validation\Rule::in([
                'aktif', 'semua', Order::STATUS_DITERIMA, Order::STATUS_DISIAPKAN,
                Order::STATUS_SIAP_DIAMBIL, Order::STATUS_SELESAI, Order::STATUS_DIBATALKAN,
            ])],
        ]);
        $tanggal = $validated['tanggal'] ?? now()->toDateString();
        $statusFilter = $validated['status'] ?? 'aktif';

        $dailyOrders = Order::query()
            ->with(['user:id,nama,nomor_induk,email', 'items.menu:id,nama_menu,kategori'])
            ->whereDate('tanggal_pesan', $tanggal)
            ->orderBy('id')
            ->get();

        // Filter tampilan sesuai tab yang dipilih admin
        $filteredOrders = match ($statusFilter) {
            'aktif' => $dailyOrders->whereIn('status', [
                Order::STATUS_DITERIMA,
                Order::STATUS_DISIAPKAN,
                Order::STATUS_SIAP_DIAMBIL,
            ])->values(),
            'semua' => $dailyOrders,
            default => $dailyOrders->where('status', $statusFilter)->values(),
        };

        $stats = [
            'total' => $dailyOrders->count(),
            'diterima' => $dailyOrders->where('status', Order::STATUS_DITERIMA)->count(),
            'disiapkan' => $dailyOrders->where('status', Order::STATUS_DISIAPKAN)->count(),
            'siap_diambil' => $dailyOrders->where('status', Order::STATUS_SIAP_DIAMBIL)->count(),
            'selesai' => $dailyOrders->where('status', Order::STATUS_SELESAI)->count(),
            'dibatalkan' => $dailyOrders->where('status', Order::STATUS_DIBATALKAN)->count(),
            'omzet' => $dailyOrders
                ->where('status', '!=', Order::STATUS_DIBATALKAN)
                ->sum('total_harga'),
        ];

        return view('admin.dashboard', [
            'orders' => $filteredOrders,
            'stats' => $stats,
            'tanggal' => $tanggal,
            'statusFilter' => $statusFilter,
        ]);
    }

    /**
     * PATCH /admin/orders/{order}/status - Memajukan status antrean satu tahap ke depan.
     */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        try {
            $updatedOrder = $this->orderService->updateStatus(
                $order,
                $request->validated('status')
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $labelMap = [
            Order::STATUS_DISIAPKAN => 'Sedang Disiapkan',
            Order::STATUS_SIAP_DIAMBIL => 'Siap Diambil',
            Order::STATUS_SELESAI => 'Selesai',
        ];

        $label = $labelMap[$updatedOrder->status] ?? $updatedOrder->status;

        return back()->with(
            'success',
            "Status pesanan {$updatedOrder->kode_antrean} berhasil diperbarui menjadi \"{$label}\"."
        );
    }
}

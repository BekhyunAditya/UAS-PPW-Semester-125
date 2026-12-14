<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use App\Traits\ApiResponse;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * OrderApiController (Layer Controller - REST API Pemesanan & Antrean).
 *
 * - GET    /api/orders               : Daftar pesanan (Pembeli: miliknya sendiri; Admin: harian/semua)
 * - POST   /api/orders               : Buat pesanan preorder (Pembeli, 201 / 422)
 * - GET    /api/orders/{kode}        : Detail & timeline status antrean (Pembeli/Admin, 200 / 403 / 404)
 * - PATCH  /api/orders/{kode}/status : Update status berurutan (Admin, 200 / 403 / 404 / 409)
 * - DELETE /api/orders/{kode}        : Batalkan pesanan jika status masih 'diterima' (Pembeli, 200 / 409)
 */
class OrderApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly OrderService $orderService
    ) {}

    /**
     * GET /api/orders (Pembeli & Admin)
     * Menampilkan daftar pesanan sesuai role pengguna.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal' => ['sometimes', 'date_format:Y-m-d'],
            'status' => ['sometimes', 'string', \Illuminate\Validation\Rule::in([
                Order::STATUS_DITERIMA, Order::STATUS_DISIAPKAN, Order::STATUS_SIAP_DIAMBIL,
                Order::STATUS_SELESAI, Order::STATUS_DIBATALKAN,
            ])],
            'all' => ['sometimes', 'boolean'],
            'active' => ['sometimes', 'boolean'],
        ]);
        $user = $request->user();
        $status = $validated['status'] ?? null;

        $query = Order::query()->with([
            'user:id,nama,email,nomor_induk,role',
            'items.menu:id,nama_menu,kategori,harga,gambar',
        ]);

        if ($user->isAdmin()) {
            // Default untuk dapur: menampilkan antrean harian hari ini (kecuali ?all=1)
            if (! $request->boolean('all')) {
                $tanggal = $validated['tanggal'] ?? now()->toDateString();
                $query->whereDate('tanggal_pesan', $tanggal);
            }
            $query->orderBy('id');
        } else {
            // Pembeli hanya melihat pesanan miliknya sendiri
            $query->where('user_id', $user->id)
                ->when($request->boolean('active'), function ($subQuery): void {
                    $subQuery->whereIn('status', [
                        Order::STATUS_DITERIMA,
                        Order::STATUS_DISIAPKAN,
                        Order::STATUS_SIAP_DIAMBIL,
                    ]);
                })
                ->orderByDesc('id');
        }

        if (filled($status)) {
            $query->where('status', $status);
        }

        /** @var Collection<int, Order> $orderModels */
        $orderModels = $query->get();
        $orders = $orderModels->map(fn (Order $order) => $this->formatOrder($order));

        return $this->successResponse([
            'total' => $orders->count(),
            'orders' => $orders,
        ], 'Daftar pesanan berhasil diambil.', Response::HTTP_OK);
    }

    /**
     * POST /api/orders (Khusus Pembeli)
     * Membuat pesanan preorder baru di dalam DB::transaction() dengan kalkulasi harga di server.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder(
            $request->user(),
            $request->validated()
        );

        return $this->successResponse(
            $this->formatOrder($order),
            "Pesanan {$order->kode_antrean} berhasil dibuat.",
            Response::HTTP_CREATED
        );
    }

    /**
     * GET /api/orders/{kode} (Pembeli pemilik pesanan atau Admin)
     * Menampilkan rincian pesanan serta timeline status antrean.
     * Catatan: {kode} dapat dikirim tanpa '#' (misal A001) maupun URL-encoded (%23A001).
     */
    public function show(Request $request, string $kode): JsonResponse
    {
        $filters = $request->validate(['tanggal' => ['sometimes', 'date_format:Y-m-d']]);
        $order = $this->orderService->findByKode($kode, $filters['tanggal'] ?? null);

        if (! $order) {
            return $this->errorResponse(
                "Pesanan dengan kode antrean '{$kode}' tidak ditemukan.",
                Response::HTTP_NOT_FOUND
            );
        }

        $user = $request->user();
        if ($user->isPembeli() && $order->user_id !== $user->id) {
            return $this->errorResponse(
                'Akses ditolak. Anda hanya dapat melihat detail pesanan milik Anda sendiri.',
                Response::HTTP_FORBIDDEN
            );
        }

        return $this->successResponse(
            $this->formatOrder($order),
            "Detail pesanan {$order->kode_antrean} berhasil diambil.",
            Response::HTTP_OK
        );
    }

    /**
     * PATCH /api/orders/{kode}/status (Khusus Admin)
     * Memajukan status antrean secara berurutan: diterima -> disiapkan -> siap_diambil -> selesai.
     */
    public function updateStatus(UpdateOrderStatusRequest $request, string $kode): JsonResponse
    {
        $filters = $request->validate(['tanggal' => ['sometimes', 'date_format:Y-m-d']]);
        $order = $this->orderService->findByKode($kode, $filters['tanggal'] ?? null);

        if (! $order) {
            return $this->errorResponse(
                "Pesanan dengan kode antrean '{$kode}' tidak ditemukan.",
                Response::HTTP_NOT_FOUND
            );
        }

        try {
            $updatedOrder = $this->orderService->updateStatus(
                $order,
                $request->validated('status')
            );
        } catch (DomainException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_CONFLICT);
        }

        return $this->successResponse(
            $this->formatOrder($updatedOrder),
            "Status pesanan {$updatedOrder->kode_antrean} berhasil diperbarui menjadi '{$updatedOrder->status}'.",
            Response::HTTP_OK
        );
    }

    /**
     * DELETE /api/orders/{kode} (Khusus Pembeli pemilik pesanan)
     * Membatalkan pesanan HANYA jika status masih 'diterima'; tolak dengan 409 jika sudah diproses.
     */
    public function destroy(Request $request, string $kode): JsonResponse
    {
        $filters = $request->validate(['tanggal' => ['sometimes', 'date_format:Y-m-d']]);
        $order = $this->orderService->findByKode($kode, $filters['tanggal'] ?? null);

        if (! $order) {
            return $this->errorResponse(
                "Pesanan dengan kode antrean '{$kode}' tidak ditemukan.",
                Response::HTTP_NOT_FOUND
            );
        }

        if ($order->user_id !== $request->user()->id) {
            return $this->errorResponse(
                'Akses ditolak. Anda hanya dapat membatalkan pesanan milik Anda sendiri.',
                Response::HTTP_FORBIDDEN
            );
        }

        try {
            $cancelledOrder = $this->orderService->cancelOrder($order);
        } catch (DomainException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_CONFLICT);
        }

        return $this->successResponse(
            $this->formatOrder($cancelledOrder),
            "Pesanan {$cancelledOrder->kode_antrean} berhasil dibatalkan.",
            Response::HTTP_OK
        );
    }

    /**
     * Menyusun payload JSON pesanan secara konsisten lengkap dengan rincian item & timeline.
     *
     * @return array<string, mixed>
     */
    private function formatOrder(Order $order): array
    {
        return [
            'id' => $order->id,
            'kode_antrean' => $order->kode_antrean,
            'tanggal_pesan' => $order->tanggal_pesan?->format('Y-m-d'),
            'pickup_time' => $order->pickup_time,
            'catatan' => $order->catatan,
            'total_harga' => $order->total_harga,
            'status' => $order->status,
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
            'pembeli' => $order->user ? [
                'id' => $order->user->id,
                'nama' => $order->user->nama,
                'email' => $order->user->email,
                'nomor_induk' => $order->user->nomor_induk,
            ] : null,
            'items' => $order->items->map(fn ($item) => [
                'id' => $item->id,
                'menu_id' => $item->menu_id,
                'nama_menu' => $item->menu?->nama_menu,
                'kategori' => $item->menu?->kategori,
                'qty' => $item->qty,
                'harga_satuan' => $item->harga_satuan,
                'subtotal' => $item->subtotal,
            ])->values()->all(),
            'timeline' => $this->orderService->buildTimeline($order),
        ];
    }
}

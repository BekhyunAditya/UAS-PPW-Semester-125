<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * OrderWebController (Layer Controller - Transaksi & Antrean Sisi Pembeli).
 *
 * Menggunakan OrderService yang sama dengan REST API sehingga aturan transaksi
 * (DB::transaction, kalkulasi harga di server, kode antrean harian, dan aturan pembatalan)
 * terjamin 100% konsisten.
 */
class OrderWebController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    /**
     * POST /orders - Memproses checkout keranjang pembeli (mendukung Fetch API JSON & form).
     */
    public function store(StoreOrderRequest $request): JsonResponse|RedirectResponse
    {
        $order = $this->orderService->createOrder(
            $request->user(),
            $request->validated()
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Pesanan {$order->kode_antrean} berhasil dibuat! Silakan pantau status di Live Queue.",
                'data' => $this->formatOrderForFrontend($order),
            ], Response::HTTP_CREATED);
        }

        return redirect()
            ->route('orders.history')
            ->with('success', "Pesanan {$order->kode_antrean} berhasil dibuat!");
    }

    /**
     * GET /orders/active - Endpoint AJAX untuk badge & Modal Live Queue di header.
     */
    public function activeQueue(Request $request): JsonResponse
    {
        /** @var Collection<int, Order> $orders */
        $orders = Order::query()
            ->with(['items.menu:id,nama_menu,kategori,harga'])
            ->where('user_id', $request->user()->id)
            ->where(function ($query): void {
                $query->whereIn('status', [
                    Order::STATUS_DITERIMA,
                    Order::STATUS_DISIAPKAN,
                    Order::STATUS_SIAP_DIAMBIL,
                ])->orWhere(function ($todayFinished): void {
                    $todayFinished->whereDate('tanggal_pesan', now()->toDateString())
                        ->where('status', Order::STATUS_SELESAI);
                });
            })
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $activeCount = $orders->whereIn('status', [
            Order::STATUS_DITERIMA,
            Order::STATUS_DISIAPKAN,
            Order::STATUS_SIAP_DIAMBIL,
        ])->count();

        return response()->json([
            'status' => 'success',
            'data' => [
                'active_count' => $activeCount,
                'orders' => $orders->map(fn (Order $order) => $this->formatOrderForFrontend($order))->values(),
            ],
        ]);
    }

    /**
     * GET /riwayat - Menampilkan halaman Live Queue & Riwayat Pesanan Pembeli.
     */
    public function history(Request $request): View
    {
        /** @var Collection<int, Order> $orders */
        $orders = Order::query()
            ->with(['items.menu:id,nama_menu,kategori,harga'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        $activeOrders = $orders->whereIn('status', [
            Order::STATUS_DITERIMA,
            Order::STATUS_DISIAPKAN,
            Order::STATUS_SIAP_DIAMBIL,
        ])->values();

        return view('pembeli.riwayat', [
            'orders' => $orders,
            'activeOrders' => $activeOrders,
            'orderService' => $this->orderService,
        ]);
    }

    /**
     * DELETE /orders/{order} - Membatalkan pesanan jika status masih 'diterima'.
     */
    public function cancel(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak. Anda hanya dapat membatalkan pesanan milik sendiri.',
                ], Response::HTTP_FORBIDDEN);
            }

            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berhak membatalkan pesanan ini.');
        }

        try {
            $cancelledOrder = $this->orderService->cancelOrder($order);
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], Response::HTTP_CONFLICT);
            }

            return back()->with('error', $e->getMessage());
        }

        $message = "Pesanan {$cancelledOrder->kode_antrean} berhasil dibatalkan.";

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => $this->formatOrderForFrontend($cancelledOrder),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Menyusun payload pesanan yang ringkas untuk Vanilla JS Live Queue & Checkout.
     *
     * @return array<string, mixed>
     */
    private function formatOrderForFrontend(Order $order): array
    {
        return [
            'id' => $order->id,
            'kode_antrean' => $order->kode_antrean,
            'tanggal_pesan' => $order->tanggal_pesan?->format('Y-m-d'),
            'pickup_time' => $order->pickup_time,
            'catatan' => $order->catatan,
            'total_harga' => $order->total_harga,
            'status' => $order->status,
            'created_at' => $order->created_at?->format('H:i') . ' WIB',
            'cancel_url' => route('orders.cancel', $order),
            'items' => $order->items->map(fn ($item) => [
                'nama_menu' => $item->menu?->nama_menu ?? 'Menu',
                'qty' => $item->qty,
                'harga_satuan' => $item->harga_satuan,
                'subtotal' => $item->subtotal,
            ])->values()->all(),
            'timeline' => $this->orderService->buildTimeline($order),
        ];
    }
}

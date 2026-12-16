<?php

namespace App\Http\Controllers;

use App\Models\Orders;
use Illuminate\Http\Request;

class OrdersController extends Controller
{
    public function index()
    {
        $orders = Orders::with(['user', 'details.product'])
            ->orderByDesc('order_date')
            ->get()
            ->map(function ($order) {
                $items = $order->details->map(function ($detail) {
                    $name = $detail->product?->name_product ?? 'Pesanan custom';

                    return $detail->item_qty . '× ' . $name;
                })->implode(', ');

                $firstDetail = $order->details->first();
                $image = $firstDetail?->product?->img_product;

                $status = match ($order->status) {
                    'diterima' => 'accepted',
                    'selesai' => 'completed',
                    default => $order->status,
                };

                return [
                    'id' => '#' . $order->id_order,
                    'customer' => $order->user?->name ?? 'Pelanggan',
                    'items' => $items ?: 'Tidak ada detail produk',
                    'total' => $order->total_price,
                    'date' => $order->order_date
                        ? \Carbon\Carbon::parse($order->order_date)->format('d M')
                        : '-',
                    'schedule' => $order->fulfillment_method ?? '-',
                    'status' => $status,
                    'status_label' => match ($status) {
                        'accepted' => 'Pesanan dikonfirmasi',
                        'arranging' => 'Dirangkai',
                        'ready' => 'Siap diambil',
                        'completed' => 'Selesai',
                        default => ucfirst($status),
                    },
                    'card_msg' => $firstDetail?->greeting_message
                        ?? $firstDetail?->custom_notes
                        ?? '-',
                    'img' => $image,
                ];
            });

        $statusTabs = [
            ['key' => 'all', 'label' => 'Semua'],
            ['key' => 'accepted', 'label' => 'Pesanan dikonfirmasi'],
            ['key' => 'arranging', 'label' => 'Dirangkai'],
            ['key' => 'ready', 'label' => 'Siap diambil'],
            ['key' => 'completed', 'label' => 'Selesai'],
        ];

        return view('admin-orders', compact('orders', 'statusTabs'));
    }

    public function updateStatus(Request $request, string $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:accepted,arranging,ready,completed',
        ]);

        $order = Orders::where('id_order', $id)->firstOrFail();

        $order->status = $validated['status'];
        $order->save();

        return response()->json([
            'success' => true,
            'status' => $order->status,
            'status_label' => match ($order->status) {
                'accepted' => 'Pesanan dikonfirmasi',
                'arranging' => 'Dirangkai',
                'ready' => 'Siap diambil',
                'completed' => 'Selesai',
            },
        ]);
    }
}

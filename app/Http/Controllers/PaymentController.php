<?php

namespace App\Http\Controllers;

use App\Models\Orders;
use App\Models\order_details;
use App\Models\Cart;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(private MidtransService $midtrans) {}

    public function index()
    {
        $uid  = Auth::id();
        $cart = Cart::where('id_user', $uid)->get();

        if ($cart->isEmpty()) {
            return redirect()->route('keranjang');
        }

        $subtotal = $cart->sum(fn($i) => $i->price * $i->qty);

        $meta      = session('checkout_meta', []);
        $giftCount = (int) ($meta['gift_count'] ?? 0);
        $giftTotal = (int) ($meta['gift_total'] ?? 0);
        $shipping  = (int) ($meta['shipping_cost'] ?? 0);

        $total = $subtotal + $giftTotal + $shipping;

        return view('pembayaran', compact(
            'cart', 'subtotal', 'giftCount', 'giftTotal', 'shipping', 'total'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'metode_pembayaran'  => 'nullable|string|max:50',
            'fulfillment_method' => 'nullable|string|max:50'
        ]);

        $user = Auth::user();
        $uid  = $user->id_user;

        $cart = Cart::where('id_user', $uid)->get();
        if ($cart->isEmpty()) {
            return redirect()->route('keranjang');
        }

        $meta        = session('checkout_meta', []);
        $giftCount   = (int) ($meta['gift_count'] ?? 0);
        $giftTotal   = (int) ($meta['gift_total'] ?? 0);
        $shipping    = (int) ($meta['shipping_cost'] ?? 0);
        $subtotal    = $cart->sum(fn($i) => $i->price * $i->qty);
        $total       = $subtotal + $giftTotal + $shipping;

        $fulfillment = $meta['delivery_method'] ?? ($validated['fulfillment_method'] ?? 'delivery');
        $isPickup    = ($fulfillment === 'pickup');
        $address     = $isPickup ? '-' : ($meta['address'] ?? ($user->address ?? '-'));

        $orderId = $this->generateOrderId();

        $order = Orders::create([
            'id_order'           => $orderId,
            'id_user'            => $uid,
            'order_type'         => $validated['order_type'] ?? 'catalog',
            'fulfillment_method' => $fulfillment,
            'delivery_address'   => $address,
            'recipient_name'     => $meta['recipient_name'] ?? $user->name,
            'recipient_phone'    => $meta['recipient_phone'] ?? ($user->no_phone ?? null),
            'tracking_number'    => null, // diisi setelah pembayaran lunas
            'status'             => 'menunggu pembayaran',
            'payment_status'     => 'pending',
            'payment_method'     => $validated['metode_pembayaran'] ?? 'midtrans',
            'total_price'        => $total,
            'shipping_cost'      => $shipping,
            'order_date'         => now(),
        ]);

        // Simpan detail = isi keranjang
        foreach ($cart as $item) {
            order_details::create([
                'id_detail'    => $this->generateDetailId(),
                'id_order'     => $order->id_order,
                'id_product'   => $item->item_type === 'catalog' ? $item->id_product : null,
                'id_custom'    => null,
                'item_qty'     => $item->qty,
                'item_price'   => $item->price,
                'custom_notes' => $item->notes ?? null,
            ]);
        }

        $itemDetails = [];
        foreach ($cart as $item) {
            $itemDetails[] = [
                'id'       => (string) ($item->id_product ?? ('item-' . $item->id)),
                'price'    => (int) $item->price,
                'quantity' => (int) $item->qty,
                'name'     => mb_substr((string) $item->name, 0, 50),
            ];
        }
        if ($giftTotal > 0) {
            $itemDetails[] = [
                'id' => 'gift-card', 'price' => $giftTotal, 'quantity' => 1,
                'name' => 'Kartu Ucapan' . ($giftCount > 1 ? " x{$giftCount}" : ''),
            ];
        }
        if ($shipping > 0) {
            $itemDetails[] = [
                'id' => 'shipping', 'price' => $shipping, 'quantity' => 1,
                'name' => 'Ongkos Kirim',
            ];
        }

        $params = [
            'transaction_details' => [
                'order_id'     => $order->id_order,
                'gross_amount' => $total,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => $user->name,
                'email'      => $user->email,
                'phone'      => $user->no_phone ?? '',
            ],
        ];

        try {
            $snapToken = $this->midtrans->createSnapToken($params);
        } catch (\Throwable $e) {
            $order->details()->delete();
            $order->delete();
            Log::error('Midtrans createSnapToken gagal: ' . $e->getMessage());

            return redirect()->route('pembayaran')
                ->with('error', 'Gagal memulai pembayaran: ' . $e->getMessage());
        }

        $order->update(['snap_token' => $snapToken]);

        Cart::where('id_user', $uid)->delete();
        session()->forget('checkout_meta');

        return redirect()->route('pembayaran.pay', $order->id_order);
    }

    public function pay(string $id)
    {
        $order = Orders::findOrFail($id);

        if ($order->id_user !== Auth::user()->id_user) {
            abort(403);
        }

        if ($order->payment_status === 'paid') {
            return redirect()->route('pembayaran.success', $order->id_order);
        }

        $clientKey = config('services.midtrans.client_key');
        $isProduction = (bool) config('services.midtrans.is_production');

        return view('pembayaran-proses', compact('order', 'clientKey', 'isProduction'));
    }

    public function notification(Request $request)
    {
        $payload = $request->all();

        if (!$this->midtrans->verifySignature($payload)) {
            Log::warning('Midtrans signature tidak valid', $payload);
            return response()->json(['message' => 'invalid signature'], 403);
        }

        $orderId = $payload['order_id'] ?? null;
        $order   = Orders::find($orderId);

        if (!$order) {
            return response()->json(['message' => 'order not found'], 404);
        }

        // Terapkan status dari webhook (logika sama dengan sinkronisasi Status API)
        $this->midtrans->applyStatusToOrder($order, $payload);

        return response()->json(['message' => 'ok']);
    }

    public function success(string $id)
    {
        $order = Orders::with('details.product')->findOrFail($id);

        if ($order->id_user !== Auth::user()->id_user) {
            abort(403);
        }

        if ($order->payment_status === 'pending') {
            try {
                $this->midtrans->syncOrderStatus($order);
            } catch (\Throwable $e) {
                // abaikan
            }
        }

        return view('pembayaran-berhasil', compact('order'));
    }

    //     private function generateOrderId(): string
    // {
    //     $last = Orders::where('id_order', 'REGEXP', '^ORD[0-9]+$')
    //         ->orderByRaw('CAST(SUBSTRING(id_order, 4) AS UNSIGNED) DESC')
    //         ->value('id_order');

    //     $n = $last ? (int) substr($last, 3) : 0;

    //     do {
    //         $n++;
    //         $orderId = 'ORD' . str_pad($n, 3, '0', STR_PAD_LEFT);
    //     } while (Orders::where('id_order', $orderId)->exists());

    //     return $orderId;
    // }

    private function generateOrderId(): string
    {
        do {
            $orderId = 'ORD' . now()->format('ymd') . strtoupper(bin2hex(random_bytes(2)));
        } while (Orders::where('id_order', $orderId)->exists());

        return $orderId;
    }

    private function generateDetailId(): string
    {
        $last = order_details::orderBy('id_detail', 'desc')->first();
        if (!$last) return 'DTL001';
        $n = (int) substr($last->id_detail, 3);
        return 'DTL' . str_pad($n + 1, 3, '0', STR_PAD_LEFT);
    }
}
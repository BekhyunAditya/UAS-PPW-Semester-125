<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Stub Controller untuk Checkout, Live Queue, Riwayat & Batal Pesanan Pembeli (Fase 4).
 */
class OrderWebController extends Controller
{
    public function store(StoreOrderRequest $request)
    {
        abort(501, 'Checkout Web belum diimplementasikan (Fase 4).');
    }

    public function activeQueue(Request $request)
    {
        abort(501, 'Live Queue belum diimplementasikan (Fase 4).');
    }

    public function history(Request $request)
    {
        abort(501, 'Riwayat Pesanan belum diimplementasikan (Fase 4).');
    }

    public function cancel(Request $request, Order $order)
    {
        abort(501, 'Pembatalan Pesanan belum diimplementasikan (Fase 4).');
    }
}

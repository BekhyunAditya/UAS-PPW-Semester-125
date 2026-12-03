<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Stub Controller untuk Dashboard Antrean Admin/Dapur (diimplementasikan penuh pada Fase 4).
 */
class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        abort(501, 'Dashboard Admin belum diimplementasikan (Fase 4).');
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order)
    {
        abort(501, 'Update Status Antrean belum diimplementasikan (Fase 4).');
    }
}

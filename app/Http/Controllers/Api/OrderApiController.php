<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Stub Controller untuk REST API Pesanan & Antrean (diimplementasikan penuh pada Fase 3).
 */
class OrderApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }

    public function show(Request $request, string $kode): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, string $kode): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }

    public function destroy(Request $request, string $kode): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }
}

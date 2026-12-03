<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Stub Controller untuk REST API Katalog & CRUD Menu (diimplementasikan penuh pada Fase 3).
 */
class MenuApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }

    public function store(StoreMenuRequest $request): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }

    public function update(StoreMenuRequest $request, int $id): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }

    public function destroy(int $id): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Belum diimplementasikan (Fase 3).'], 501);
    }
}

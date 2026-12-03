<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trait ApiResponse untuk menyeragamkan struktur JSON di seluruh REST API Controller.
 *
 * Format sukses: { "status": "success", "message": "...", "data": ... }
 * Format gagal : { "status": "error",   "message": "...", "errors": ... }
 */
trait ApiResponse
{
    /**
     * Mengembalikan respons JSON sukses yang konsisten.
     */
    protected function successResponse(
        mixed $data = null,
        string $message = 'Permintaan berhasil diproses.',
        int $statusCode = Response::HTTP_OK
    ): JsonResponse {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ], $statusCode);
    }

    /**
     * Mengembalikan respons JSON gagal/error yang konsisten.
     */
    protected function errorResponse(
        string $message,
        int $statusCode = Response::HTTP_BAD_REQUEST,
        mixed $errors = null
    ): JsonResponse {
        return response()->json([
            'status' => 'error',
            'message' => $message,
            'errors' => $errors,
        ], $statusCode);
    }
}

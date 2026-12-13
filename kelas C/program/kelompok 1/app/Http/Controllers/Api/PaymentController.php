<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PaymentGatewayException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pembayaran;
use App\Services\BuatQrisService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly BuatQrisService $buatQrisService,
    ) {
    }

    public function createQris(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_booking' => 'required|exists:booking,id_booking',
            'qris_method' => 'nullable|in:' . implode(',', PaymentService::VALID_QRIS_METHODS),
            'force_new' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi data pembayaran gagal.',
                'errors' => $validator->errors(),
            ], 400);
        }

        $data = $validator->validated();
        $booking = Booking::with(['user', 'lapangan.jenisOlahraga'])->findOrFail($data['id_booking']);

        try {
            $pembayaran = $this->paymentService->createPaymentForBooking(
                booking: $booking,
                qrisMethod: $data['qris_method'] ?? null,
                forceNew: (bool) ($data['force_new'] ?? false),
            );
        } catch (PaymentGatewayException $e) {
            return $this->gatewayErrorResponse($e);
        }

        $statusCode = $pembayaran->wasRecentlyCreated ? 201 : 200;

        return response()->json([
            'success' => true,
            'message' => $pembayaran->wasRecentlyCreated
                ? 'QRIS pembayaran berhasil dibuat.'
                : 'Menggunakan transaksi QRIS yang sudah ada.',
            'data' => $pembayaran,
        ], $statusCode);
    }

    public function show(string $idBooking): JsonResponse
    {
        $booking = Booking::with(['user', 'lapangan.jenisOlahraga', 'latestPembayaran'])->find($idBooking);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail pembayaran berhasil diambil.',
            'data' => [
                'booking' => $booking,
                'pembayaran' => $booking->latestPembayaran,
            ],
        ], 200);
    }

    public function checkStatus(string $idBooking): JsonResponse
    {
        $booking = Booking::find($idBooking);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking tidak ditemukan.',
            ], 404);
        }

        $pembayaran = Pembayaran::where('id_booking', $idBooking)
            ->latest('id_pembayaran')
            ->first();

        if (!$pembayaran) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada transaksi QRIS untuk booking ini.',
            ], 404);
        }

        try {
            $updated = $this->paymentService->syncPaymentStatus($pembayaran);
        } catch (PaymentGatewayException $e) {
            return $this->gatewayErrorResponse($e);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status pembayaran berhasil diperbarui.',
            'data' => $updated,
        ], 200);
    }

    public function webhook(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-BuatQris-Signature', '');

        if (!$this->buatQrisService->verifyWebhookSignature($rawBody, $signature)) {
            return response()->json([
                'success' => false,
                'message' => 'Signature webhook tidak valid.',
            ], 401);
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            return response()->json([
                'success' => false,
                'message' => 'Payload JSON webhook tidak valid.',
            ], 400);
        }

        try {
            $pembayaran = $this->paymentService->handleWebhook($payload);
        } catch (PaymentGatewayException $e) {
            return $this->gatewayErrorResponse($e);
        }

        return response()->json([
            'success' => true,
            'message' => 'Webhook berhasil diproses.',
            'data' => $pembayaran,
        ], 200);
    }

    private function gatewayErrorResponse(PaymentGatewayException $e): JsonResponse
    {
        $body = [
            'success' => false,
            'message' => $e->getMessage(),
        ];

        if ($e->errorCode !== null) {
            $body['error'] = $e->errorCode;
        }

        if ($e->retryAfter !== null) {
            $body['retry_after'] = $e->retryAfter;
        }

        return response()->json($body, $e->statusCode);
    }
}

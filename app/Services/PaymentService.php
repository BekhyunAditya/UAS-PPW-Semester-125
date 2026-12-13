<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\Booking;
use App\Models\Pembayaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public const VALID_QRIS_METHODS = [
        'qris_one',
        'qris_two',
        'qris_three',
        'qris_four',
        'qris_five',
    ];

    public const STATUS_LIST = [
        'pending',
        'success',
        'expired',
        'failed',
    ];

    public function __construct(private readonly BuatQrisService $buatQrisService)
    {
    }

    public function generateIdPembayaran(): string
    {
        $maxNumber = Pembayaran::where('id_pembayaran', 'like', 'PAY%')
            ->pluck('id_pembayaran')
            ->map(fn (string $id) => (int) substr($id, 3))
            ->max() ?? 0;

        return 'PAY' . str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT);
    }

    public function resolveCallbackUrl(): ?string
    {
        $configured = config('services.buatqris.callback_url');

        if (filled($configured)) {
            return (string) $configured;
        }

        $url = route('api.payment.webhook.buatqris');
        $host = parse_url($url, PHP_URL_HOST);

        if (in_array($host, ['localhost', '127.0.0.1', '::1', null], true)) {
            return null;
        }

        return $url;
    }

    public function createPaymentForBooking(
        Booking $booking,
        ?string $qrisMethod = null,
        bool $forceNew = false,
    ): Pembayaran {
        $booking->loadMissing(['lapangan', 'user']);

        if ($booking->status === 'Dibatalkan') {
            throw new PaymentGatewayException(
                'Booking sudah dibatalkan sehingga tidak dapat melakukan pembayaran.',
                400,
                errorCode: 'booking_cancelled',
            );
        }

        if ($booking->status === 'Selesai') {
            throw new PaymentGatewayException(
                'Booking sudah berstatus Selesai.',
                400,
                errorCode: 'booking_completed',
            );
        }

        $existingSuccess = Pembayaran::where('id_booking', $booking->id_booking)
            ->where('status', 'success')
            ->latest('id_pembayaran')
            ->first();

        if ($existingSuccess) {
            return $existingSuccess;
        }

        $isTest = $this->buatQrisService->isTestMode();

        if (!$forceNew) {
            $existingPending = Pembayaran::where('id_booking', $booking->id_booking)
                ->where('status', 'pending')
                ->where('is_test', $isTest)
                ->latest('id_pembayaran')
                ->first();

            if ($existingPending) {
                return $existingPending;
            }
        }

        $method = $qrisMethod ?: (string) config('services.buatqris.qris_method', 'qris_two');
        $feeBy = (string) config('services.buatqris.fee_by', 'user');
        $lapanganNama = $booking->lapangan?->nama_lapangan ?? 'Lapangan MainYuk!';
        $description = "Booking {$booking->id_booking} - {$lapanganNama}";

        $gatewayData = $this->buatQrisService->createQris(
            amount: (int) $booking->total_harga,
            description: $description,
            callbackUrl: $this->resolveCallbackUrl(),
            qrisMethod: $method,
            feeBy: $feeBy,
            isTest: $isTest,
        );

        return DB::transaction(function () use ($booking, $gatewayData, $method, $feeBy, $isTest) {
            $status = $this->normalizeGatewayStatus((string) ($gatewayData['status'] ?? 'pending'));

            $pembayaran = Pembayaran::create([
                'id_pembayaran' => $this->generateIdPembayaran(),
                'id_booking' => $booking->id_booking,
                'gateway' => 'buatqris',
                'transaction_id' => (string) $gatewayData['transaction_id'],
                'qris_method' => $gatewayData['qris_method'] ?? $method,
                'fee_by' => $gatewayData['fee_by'] ?? $feeBy,
                'amount' => (int) ($gatewayData['amount'] ?? $booking->total_harga),
                'total_amount' => isset($gatewayData['total_amount']) ? (int) $gatewayData['total_amount'] : (int) $booking->total_harga,
                'credit_amount' => isset($gatewayData['credit_amount']) ? (int) $gatewayData['credit_amount'] : null,
                'admin_fee' => isset($gatewayData['admin_fee']) ? (int) $gatewayData['admin_fee'] : null,
                'qr_url' => $gatewayData['qr_url'] ?? null,
                'qris_image' => $gatewayData['qris_image'] ?? null,
                'payment_url' => $gatewayData['payment_url'] ?? null,
                'status' => $status,
                'is_test' => (bool) ($gatewayData['is_test'] ?? $isTest),
                'expired_at' => isset($gatewayData['expired_at']) ? Carbon::parse($gatewayData['expired_at']) : now()->addMinutes(15),
                'raw_response' => $gatewayData,
            ]);

            if ($status === 'success' && $booking->status === 'Menunggu') {
                $booking->update(['status' => 'Dikonfirmasi']);
            }

            return $pembayaran->load(['booking']);
        });
    }

    public function syncPaymentStatus(Pembayaran $pembayaran): Pembayaran
    {
        if ($pembayaran->status === 'success') {
            $pembayaran->loadMissing('booking');
            if ($pembayaran->booking && $pembayaran->booking->status === 'Menunggu') {
                $pembayaran->booking->update(['status' => 'Dikonfirmasi']);
            }

            return $pembayaran;
        }

        if (blank($pembayaran->transaction_id)) {
            throw new PaymentGatewayException(
                'Pembayaran belum memiliki transaction_id dari BuatQris.',
                400,
                errorCode: 'missing_transaction_id',
            );
        }

        $gatewayData = $this->buatQrisService->checkStatus($pembayaran->transaction_id);

        return $this->applyGatewayStatusUpdate($pembayaran, $gatewayData);
    }

    public function handleWebhook(array $payload): ?Pembayaran
    {
        $event = (string) ($payload['event'] ?? '');

        if (!str_starts_with($event, 'payment.') && blank($payload['transaction_id'] ?? null)) {
            return null;
        }

        if (str_starts_with($event, 'withdrawal.')) {
            return null;
        }

        $transactionId = (string) ($payload['transaction_id'] ?? '');
        if ($transactionId === '') {
            throw new PaymentGatewayException(
                'Payload webhook tidak menyertakan transaction_id.',
                400,
                errorCode: 'invalid_webhook_payload',
            );
        }

        $pembayaran = Pembayaran::where('transaction_id', $transactionId)->first();
        if (!$pembayaran) {
            throw new PaymentGatewayException(
                'Transaksi pembayaran tidak ditemukan.',
                404,
                errorCode: 'payment_not_found',
            );
        }

        return $this->applyGatewayStatusUpdate($pembayaran, $payload, $event);
    }

    private function applyGatewayStatusUpdate(Pembayaran $pembayaran, array $payload, ?string $event = null): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $payload, $event) {
            $lockedPayment = Pembayaran::where('id_pembayaran', $pembayaran->id_pembayaran)
                ->lockForUpdate()
                ->firstOrFail();

            $newStatus = $this->resolveStatusFromPayload($payload, $event, $lockedPayment->status);

            if ($lockedPayment->status === 'success') {
                $newStatus = 'success';
            }

            $paidAt = $lockedPayment->paid_at;
            if ($newStatus === 'success' && !$paidAt) {
                $paidAt = filled($payload['paid_at'] ?? null)
                    ? Carbon::parse($payload['paid_at'])
                    : now();
            }

            $lockedPayment->update([
                'status' => $newStatus,
                'total_amount' => isset($payload['total_amount']) ? (int) $payload['total_amount'] : $lockedPayment->total_amount,
                'credit_amount' => isset($payload['credit_amount']) ? (int) $payload['credit_amount'] : $lockedPayment->credit_amount,
                'admin_fee' => isset($payload['admin_fee']) ? (int) $payload['admin_fee'] : $lockedPayment->admin_fee,
                'paid_at' => $paidAt,
                'raw_response' => array_merge($lockedPayment->raw_response ?? [], $payload),
            ]);

            if ($newStatus === 'success') {
                $booking = Booking::where('id_booking', $lockedPayment->id_booking)
                    ->lockForUpdate()
                    ->first();

                if ($booking && $booking->status === 'Menunggu') {
                    $booking->update(['status' => 'Dikonfirmasi']);
                }
            }

            return $lockedPayment->fresh(['booking']);
        });
    }

    private function resolveStatusFromPayload(array $payload, ?string $event, string $fallback): string
    {
        return match ($event) {
            'payment.success' => 'success',
            'payment.expired' => 'expired',
            'payment.failed' => 'failed',
            default => $this->normalizeGatewayStatus((string) ($payload['status'] ?? $fallback)),
        };
    }

    private function normalizeGatewayStatus(string $status): string
    {
        $normalized = strtolower(trim($status));

        return in_array($normalized, self::STATUS_LIST, true) ? $normalized : 'pending';
    }
}

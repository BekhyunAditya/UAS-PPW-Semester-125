<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Commission;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransService
{
    public function serverKey(): string
    {
        return (string) config('services.midtrans.server_key', '');
    }

    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public function snapEndpoint(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function snapRedirectUrl(string $snapToken): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v4/redirection/' . $snapToken
            : 'https://app.sandbox.midtrans.com/snap/v4/redirection/' . $snapToken;
    }

    public function coreBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    public function createSnapTransaction(Booking $booking, Payment $payment, array $customerInfo, string $itemName): array
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            throw new RuntimeException('Konfigurasi MIDTRANS_SERVER_KEY belum tersedia di server.');
        }

        $grossAmount = (int) round((float) $payment->amount);
        $finishBase = rtrim((string) config('services.midtrans.finish_redirect_url', 'https://tripstay.me/payment-success'), '/');
        $overrideUrl = trim((string) config('services.midtrans.override_notification_url', ''));

        $payload = [
            'transaction_details' => [
                'order_id' => $payment->midtrans_order_id,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => [
                [
                    'id' => Str::limit($booking->booking_code, 48, ''),
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => Str::limit($itemName, 48, ''),
                ],
            ],
            'customer_details' => [
                'first_name' => Str::limit((string) ($customerInfo['name'] ?? 'Traveler TripStay'), 50, ''),
                'email' => (string) ($customerInfo['email'] ?? 'traveler@tripstay.me'),
                'phone' => (string) ($customerInfo['phone'] ?? '081200000000'),
            ],
            'callbacks' => [
                'finish' => $finishBase . '/' . $booking->id,
            ],
            'credit_card' => [
                'secure' => true,
            ],
        ];

        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
        if ($overrideUrl !== '') {
            // Isolate TripStay webhooks without altering dashboard global URLs.
            $headers['X-Override-Notification'] = $overrideUrl;
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->withHeaders($headers)
            ->timeout(15)
            ->post($this->snapEndpoint(), $payload);

        if (!$response->successful()) {
            $body = $response->json();
            $msg = is_array($body) && !empty($body['error_messages'])
                ? implode('; ', (array) $body['error_messages'])
                : ('Midtrans Snap HTTP ' . $response->status());
            throw new RuntimeException('Gagal membuat transaksi Midtrans: ' . $msg);
        }

        $data = $response->json();
        if (empty($data['token']) || empty($data['redirect_url'])) {
            throw new RuntimeException('Respons Midtrans Snap tidak memuat token atau redirect_url.');
        }

        return [
            'token' => (string) $data['token'],
            'redirect_url' => (string) $data['redirect_url'],
        ];
    }

    public function verifySignature(array $payload): bool
    {
        $serverKey = $this->serverKey();
        if (
            $serverKey === ''
            || !isset($payload['signature_key'], $payload['order_id'], $payload['status_code'], $payload['gross_amount'])
            || !is_scalar($payload['signature_key'])
            || !is_scalar($payload['order_id'])
            || !is_scalar($payload['status_code'])
            || !is_scalar($payload['gross_amount'])
        ) {
            return false;
        }

        $signatureKey = (string) $payload['signature_key'];
        if ($signatureKey === '') {
            return false;
        }

        $orderId = (string) $payload['order_id'];
        $statusCode = (string) $payload['status_code'];
        // Hash raw gross_amount string from Midtrans; reformatting breaks SHA-512 match.
        $grossAmountRaw = (string) $payload['gross_amount'];
        $expected = hash('sha512', $orderId . $statusCode . $grossAmountRaw . $serverKey);

        return hash_equals($expected, $signatureKey);
    }

    public function getTransactionStatus(string $orderId): array
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            throw new RuntimeException('Konfigurasi MIDTRANS_SERVER_KEY belum tersedia di server.');
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get($this->coreBaseUrl() . '/v2/' . urlencode($orderId) . '/status');

        if (!$response->successful()) {
            throw new RuntimeException('Gagal memeriksa status Midtrans: HTTP ' . $response->status());
        }

        return (array) $response->json();
    }

    public function mapPaymentMethodLabel(?string $paymentType, string $fallback = 'Midtrans Snap'): string
    {
        return match ($paymentType) {
            'qris' => 'QRIS',
            'bank_transfer', 'echannel', 'permata' => 'Transfer Bank',
            'gopay', 'shopeepay', 'dana' => 'E-Wallet',
            'credit_card' => 'Kartu Kredit / Debit',
            'cstore' => 'Minimarket',
            default => $fallback,
        };
    }

    public function syncPaymentFromMidtransData(Payment $payment, array $data): Payment
    {
        return DB::transaction(function () use ($payment, $data) {
            $lockedPayment = Payment::lockForUpdate()->findOrFail($payment->id);
            $booking = Booking::lockForUpdate()->findOrFail($lockedPayment->booking_id);

            if (isset($data['gross_amount']) && is_scalar($data['gross_amount'])) {
                $incomingAmount = (int) round((float) $data['gross_amount']);
                $expectedAmount = (int) round((float) $lockedPayment->amount);
                if ($incomingAmount !== $expectedAmount) {
                    Log::warning('Midtrans gross_amount mismatch', [
                        'order_id' => $lockedPayment->midtrans_order_id,
                        'incoming' => $incomingAmount,
                        'expected' => $expectedAmount,
                    ]);
                    throw new RuntimeException('Nominal pembayaran Midtrans tidak cocok dengan tagihan.');
                }
            }

            $trxStatus = (string) ($data['transaction_status'] ?? $lockedPayment->transaction_status);
            $fraudStatus = isset($data['fraud_status']) && is_scalar($data['fraud_status'])
                ? (string) $data['fraud_status']
                : $lockedPayment->fraud_status;
            $paymentType = isset($data['payment_type']) && is_scalar($data['payment_type'])
                ? (string) $data['payment_type']
                : $lockedPayment->payment_type;
            $trxId = isset($data['transaction_id']) && is_scalar($data['transaction_id'])
                ? (string) $data['transaction_id']
                : $lockedPayment->midtrans_transaction_id;

            $trxTime = $lockedPayment->payment_time;
            if (!empty($data['settlement_time']) && is_scalar($data['settlement_time'])) {
                $trxTime = Carbon::parse((string) $data['settlement_time'], 'Asia/Jakarta')->timezone(config('app.timezone', 'Asia/Jakarta'));
            } elseif (!empty($data['transaction_time']) && is_scalar($data['transaction_time'])) {
                $trxTime = Carbon::parse((string) $data['transaction_time'], 'Asia/Jakarta')->timezone(config('app.timezone', 'Asia/Jakarta'));
            }

            $mappedPaymentStatus = $lockedPayment->status;
            $mappedBookingStatus = $booking->status;

            $isSettledCapture = $trxStatus === 'capture' && ($fraudStatus === 'accept' || $fraudStatus === null || $fraudStatus === '');
            $isDeniedCapture = $trxStatus === 'capture' && $fraudStatus === 'deny';

            if ($trxStatus === 'settlement' || $isSettledCapture) {
                if ($lockedPayment->status !== 'refunded') {
                    $mappedPaymentStatus = 'paid';
                    if ($booking->status === 'pending') {
                        $mappedBookingStatus = 'confirmed';
                    } elseif ($booking->status === 'cancelled') {
                        Log::warning('Midtrans settlement arrived for cancelled booking', [
                            'booking_id' => $booking->id,
                            'order_id' => $lockedPayment->midtrans_order_id,
                        ]);
                    }
                }
            } elseif (in_array($trxStatus, ['refund', 'partial_refund'], true)) {
                $mappedPaymentStatus = 'refunded';
                if (!in_array($booking->status, ['cancelled', 'completed'], true)) {
                    $mappedBookingStatus = 'cancelled';
                }
            } elseif ($isDeniedCapture || in_array($trxStatus, ['expire', 'cancel', 'deny', 'failure'], true)) {
                // Monotonic guard: never let late cancel/expire overwrite an already paid or refunded payment.
                if (!in_array($lockedPayment->status, ['paid', 'refunded'], true)) {
                    $mappedPaymentStatus = 'failed';
                    if ($booking->status === 'pending') {
                        $otherActiveExists = $booking->payments()
                            ->where('id', '!=', $lockedPayment->id)
                            ->whereIn('status', ['pending', 'paid'])
                            ->exists();
                        if (!$otherActiveExists) {
                            $mappedBookingStatus = 'cancelled';
                        }
                    }
                }
            }

            if ($lockedPayment->status === 'paid' && $mappedPaymentStatus === 'pending') {
                $mappedPaymentStatus = 'paid';
            }

            $updates = [
                'midtrans_transaction_id' => $trxId ?: $lockedPayment->midtrans_transaction_id,
                'payment_type' => $paymentType ?: $lockedPayment->payment_type,
                'method' => $this->mapPaymentMethodLabel($paymentType, (string) ($lockedPayment->method ?? 'Midtrans Snap')),
                'status' => $mappedPaymentStatus,
                'fraud_status' => $fraudStatus,
                'payment_time' => $trxTime,
            ];

            if (!(in_array($lockedPayment->status, ['paid', 'refunded'], true) && in_array($trxStatus, ['pending', 'expire', 'cancel', 'deny', 'failure'], true))) {
                $updates['transaction_status'] = $trxStatus;
            }
            if ($mappedPaymentStatus === 'paid' && !$lockedPayment->pay_date) {
                $updates['pay_date'] = $trxTime ?: now();
            }

            $lockedPayment->update($updates);

            if ($mappedBookingStatus !== $booking->status) {
                $booking->update(['status' => $mappedBookingStatus]);
            }

            if ($mappedPaymentStatus === 'paid') {
                $booking->loadMissing(['room.hotel', 'wisata']);
                $partnerId = $booking->item_type === 'wisata'
                    ? $booking->wisata?->partner_id
                    : $booking->room?->hotel?->partner_id;
                if ($partnerId) {
                    $gross = (float) $lockedPayment->amount;
                    $platformShare = round($gross * 0.10, 2);
                    $earnings = round($gross - $platformShare, 2);
                    Commission::firstOrCreate(
                        ['booking_id' => $booking->id],
                        [
                            'partner_id' => $partnerId,
                            'commission_rate' => 10.00,
                            'platform_share' => $platformShare,
                            'earnings_amount' => $earnings,
                        ]
                    );
                }
            }

            return $lockedPayment->fresh('booking');
        });
    }
}

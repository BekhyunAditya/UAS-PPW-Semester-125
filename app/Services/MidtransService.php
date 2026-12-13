<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MidtransService
{
    private string $serverKey;
    private bool $isProduction;

    public function __construct()
    {
        $this->serverKey    = (string) config('services.midtrans.server_key');
        $this->isProduction = (bool) config('services.midtrans.is_production');
    }

    private function http()
    {
        $client = Http::withBasicAuth($this->serverKey, '')->acceptJson();

        if (!$this->isProduction) {
            $client = $client->withoutVerifying();
        }

        return $client;
    }

    private function snapBaseUrl(): string
    {
        return $this->isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    /**
     * Minta Snap token ke Midtrans.
     *
     * @param  array  $params  payload transaksi Midtrans (transaction_details, item_details, dst.)
     * @return string          snap token
     *
     * @throws \RuntimeException bila key belum diisi atau Midtrans menolak permintaan
     */
    public function createSnapToken(array $params): string
    {
        if (empty($this->serverKey)) {
            throw new \RuntimeException(
                'MIDTRANS_SERVER_KEY belum diisi di file .env.'
            );
        }

        // Otentikasi Midtrans: Basic Auth, username = server key, password kosong.
        $response = $this->http()
            ->asJson()
            ->post($this->snapBaseUrl(), $params);

        if ($response->failed()) {
            $msg = $response->json('error_messages')
                ?? $response->json('status_message')
                ?? $response->body();

            if (is_array($msg)) {
                $msg = implode(', ', $msg);
            }

            throw new \RuntimeException('Midtrans menolak transaksi: ' . $msg);
        }

        return (string) $response->json('token');
    }

    public function verifySignature(array $payload): bool
    {
        $orderId     = $payload['order_id']     ?? '';
        $statusCode  = $payload['status_code']  ?? '';
        $grossAmount = $payload['gross_amount'] ?? '';
        $signature   = $payload['signature_key'] ?? '';

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        return hash_equals($expected, (string) $signature);
    }

    /**
     * Terjemahkan status transaksi Midtrans menjadi status internal aplikasi.
     *
     * @return string salah satu dari: paid | pending | failed
     */
    public function mapPaymentStatus(array $payload): string
    {
        $transaction = $payload['transaction_status'] ?? '';
        $fraud       = $payload['fraud_status'] ?? 'accept';

        return match ($transaction) {
            'capture'   => $fraud === 'challenge' ? 'pending' : 'paid',
            'settlement' => 'paid',
            'pending'   => 'pending',
            'deny', 'cancel', 'expire', 'failure' => 'failed',
            default     => 'pending',
        };
    }

    private function apiBaseUrl(): string
    {
        return $this->isProduction
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * Tanya status transaksi ke Midtrans (Status API).
     * Dipakai untuk sinkronisasi di localhost tanpa webhook.
     *
     * @return array|null  payload status, atau null bila gagal/tidak ditemukan
     */
    public function getTransactionStatus(string $orderId): ?array
    {
        if (empty($this->serverKey)) {
            return null;
        }

        $response = $this->http()
            ->get($this->apiBaseUrl() . '/v2/' . $orderId . '/status');

        if ($response->failed()) {
            return null;
        }

        return $response->json();
    }

    public function applyStatusToOrder(\App\Models\Orders $order, array $payload): \App\Models\Orders
    {
        $new = $this->mapPaymentStatus($payload);

        $order->payment_status    = $new;
        $order->payment_method    = $this->prettyPaymentMethod($payload) ?? $order->payment_method;
        $order->payment_reference = $payload['transaction_id'] ?? $order->payment_reference;

        if ($new === 'paid') {
            $order->status = 'diterima';
            if (($order->fulfillment_method ?? 'delivery') !== 'pickup' && empty($order->tracking_number)) {
                $order->tracking_number = 'FLR' . strtoupper(substr(md5(uniqid()), 0, 10));
            }
        } elseif ($new === 'failed') {
            $order->status = 'dibatalkan';
        }

        $order->save();

        return $order;
    }

    public function syncOrderStatus(\App\Models\Orders $order): \App\Models\Orders
    {
        if ($order->payment_status !== 'pending') {
            return $order;
        }

        $status = $this->getTransactionStatus($order->id_order);
        if (!$status || empty($status['transaction_status'])) {
            return $order;
        }

        return $this->applyStatusToOrder($order, $status);
    }

    private function prettyPaymentMethod(array $payload): ?string
    {
        $type = $payload['payment_type'] ?? null;
        if (!$type) {
            return null;
        }

        if ($type === 'bank_transfer') {
            $bank = $payload['va_numbers'][0]['bank']
                ?? (!empty($payload['permata_va_number']) ? 'permata' : null);
            return $bank ? strtoupper($bank) : 'Transfer Bank';
        }

        return match ($type) {
            'echannel'    => 'Mandiri',
            'credit_card' => 'Kartu Kredit',
            'gopay'       => 'GoPay',
            'shopeepay'   => 'ShopeePay',
            'qris'        => 'QRIS',
            'cstore'      => strtoupper($payload['store'] ?? 'Minimarket'),
            default       => strtoupper($type),
        };
    }
}
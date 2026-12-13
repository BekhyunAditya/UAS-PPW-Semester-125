<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use Composer\CaBundle\CaBundle;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class BuatQrisService
{
    private const DEFAULT_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

    public function isConfigured(): bool
    {
        return filled(config('services.buatqris.account_id'))
            && filled(config('services.buatqris.secret_token'));
    }

    public function isTestMode(): bool
    {
        return (bool) config('services.buatqris.test_mode', true);
    }

    public function createQris(
        int $amount,
        string $description,
        ?string $callbackUrl = null,
        ?string $qrisMethod = null,
        ?string $feeBy = null,
        ?bool $isTest = null,
    ): array {
        $this->ensureConfigured();

        $payload = [
            'action' => 'api_create_qris',
            'account_id' => (string) config('services.buatqris.account_id'),
            'secret_token' => (string) config('services.buatqris.secret_token'),
            'amount' => $amount,
            'description' => $description,
            'qris_method' => $qrisMethod ?: (string) config('services.buatqris.qris_method', 'qris_two'),
            'fee_by' => $feeBy ?: (string) config('services.buatqris.fee_by', 'user'),
        ];

        if (filled($callbackUrl)) {
            $payload['callback_url'] = $callbackUrl;
        }

        if ($isTest ?? $this->isTestMode()) {
            $payload['test'] = '1';
        }

        $json = $this->postForm($payload);

        if (empty($json['data']['transaction_id'])) {
            throw new PaymentGatewayException(
                $json['message'] ?? 'Respons BuatQris tidak menyertakan transaction_id.',
                502,
                errorCode: 'invalid_gateway_response',
            );
        }

        return $json['data'];
    }

    public function checkStatus(string $transactionId): array
    {
        $this->ensureConfigured();

        $json = $this->postForm([
            'action' => 'api_check_status',
            'account_id' => (string) config('services.buatqris.account_id'),
            'secret_token' => (string) config('services.buatqris.secret_token'),
            'transaction_id' => $transactionId,
        ]);

        return $json['data'] ?? [];
    }

    public function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool
    {
        $secret = (string) config('services.buatqris.webhook_secret', '');

        if ($secret === '' || $signatureHeader === '') {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signatureHeader);
    }

    private function ensureConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new PaymentGatewayException(
                'Kredensial BuatQris (BUATQRIS_ACCOUNT_ID dan BUATQRIS_SECRET_TOKEN) belum dikonfigurasi di file .env.',
                503,
                errorCode: 'gateway_unconfigured',
            );
        }
    }

    private function postForm(array $payload): array
    {
        $baseUrl = (string) config('services.buatqris.base_url', 'https://app.buatqris.site/api');

        try {
            $options = [];
            $caBundle = $this->resolveCaBundle();
            if ($caBundle !== null) {
                $options['verify'] = $caBundle;
            }

            $response = Http::asForm()
                ->timeout(20)
                ->withOptions($options)
                ->withHeaders([
                    'User-Agent' => self::DEFAULT_USER_AGENT,
                    'Accept' => 'application/json',
                ])
                ->post($baseUrl, $payload);
        } catch (ConnectionException $e) {
            throw new PaymentGatewayException(
                'Gagal terhubung ke server BuatQris: ' . $e->getMessage(),
                504,
                errorCode: 'gateway_connection_error',
            );
        }

        $json = $response->json();

        if (!is_array($json)) {
            throw new PaymentGatewayException(
                'Respons dari BuatQris bukan JSON yang valid (HTTP ' . $response->status() . ').',
                502,
                errorCode: 'invalid_gateway_response',
            );
        }

        if ($response->status() === 429 || ($json['error'] ?? null) === 'rate_limited') {
            $retryAfter = isset($json['retry_after']) ? (int) $json['retry_after'] : 20;

            throw new PaymentGatewayException(
                $json['message'] ?? "Terlalu sering cek status. Coba lagi dalam {$retryAfter} detik.",
                429,
                retryAfter: $retryAfter,
                errorCode: 'rate_limited',
            );
        }

        if (!$response->successful() || !($json['success'] ?? false)) {
            $httpCode = $response->status() >= 400 && $response->status() < 500
                ? $response->status()
                : 502;

            throw new PaymentGatewayException(
                $json['message'] ?? 'Permintaan ke gateway BuatQris gagal.',
                $httpCode,
                errorCode: is_string($json['error'] ?? null) ? $json['error'] : 'gateway_error',
            );
        }

        return $json;
    }

    private function resolveCaBundle(): ?string
    {
        $configured = config('services.buatqris.ca_bundle');
        if (filled($configured) && is_file((string) $configured)) {
            return (string) $configured;
        }

        if (filled(ini_get('curl.cainfo')) || filled(ini_get('openssl.cafile'))) {
            return null;
        }

        if (class_exists(CaBundle::class)) {
            $bundle = CaBundle::getSystemCaRootBundlePath();
            if (is_file($bundle)) {
                return $bundle;
            }
        }

        return null;
    }
}

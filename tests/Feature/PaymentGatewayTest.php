<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Pembayaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        config()->set('services.buatqris', [
            'base_url' => 'https://app.buatqris.site/api',
            'account_id' => 'ACC123',
            'secret_token' => 'SECRET_TOKEN_XYZ',
            'webhook_secret' => 'WEBHOOK_SECRET_ABC',
            'qris_method' => 'qris_two',
            'fee_by' => 'user',
            'test_mode' => true,
            'callback_url' => null,
        ]);
    }

    private function createPendingBooking(): Booking
    {
        $res = $this->postJson('/api/booking', [
            'id_user' => 'U0002',
            'id_lapangan' => 'LP001',
            'tanggal' => '2026-12-20',
            'jam_mulai' => '18:00',
            'jam_selesai' => '20:00',
        ]);

        $res->assertStatus(201);

        return Booking::findOrFail($res->json('data.id_booking'));
    }

    public function test_pembayaran_page_renders_successfully(): void
    {
        $booking = $this->createPendingBooking();

        $this->get('/pembayaran/' . $booking->id_booking)
            ->assertStatus(200)
            ->assertSee('Pembayaran QRIS')
            ->assertSee($booking->id_booking)
            ->assertSee('Mode Sandbox (Uji Coba) Aktif');
    }

    public function test_create_qris_calls_buatqris_api_and_reuses_pending_payment(): void
    {
        $booking = $this->createPendingBooking();

        Http::fake([
            'https://app.buatqris.site/api' => Http::response([
                'success' => true,
                'data' => [
                    'transaction_id' => '100543415',
                    'qr_url' => 'https://app.buatqris.site/poto/qris/100543415.png',
                    'qris_image' => 'data:image/png;base64,iVBORw0KGgo=',
                    'payment_url' => 'https://app.buatqris.site/trx/100543415',
                    'amount' => 300000,
                    'total_amount' => 300037,
                    'status' => 'pending',
                ],
            ], 200),
        ]);

        $first = $this->postJson('/api/payment/qris', [
            'id_booking' => $booking->id_booking,
        ]);

        $first->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id_pembayaran', 'PAY001')
            ->assertJsonPath('data.transaction_id', '100543415')
            ->assertJsonPath('data.total_amount', 300037)
            ->assertJsonPath('data.status', 'pending');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://app.buatqris.site/api'
                && $request['action'] === 'api_create_qris'
                && $request['account_id'] === 'ACC123'
                && $request['secret_token'] === 'SECRET_TOKEN_XYZ'
                && (int) $request['amount'] === 300000
                && $request['qris_method'] === 'qris_two'
                && $request['fee_by'] === 'user'
                && $request['test'] === '1';
        });

        $second = $this->postJson('/api/payment/qris', [
            'id_booking' => $booking->id_booking,
        ]);

        $second->assertStatus(200)
            ->assertJsonPath('data.id_pembayaran', 'PAY001');

        Http::assertSentCount(1);
    }

    public function test_create_qris_returns_503_when_credentials_missing_and_400_for_cancelled_booking(): void
    {
        $booking = $this->createPendingBooking();

        config()->set('services.buatqris.account_id', '');
        config()->set('services.buatqris.secret_token', '');

        $this->postJson('/api/payment/qris', [
            'id_booking' => $booking->id_booking,
        ])->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', 'gateway_unconfigured');

        $booking->update(['status' => 'Dibatalkan']);
        config()->set('services.buatqris.account_id', 'ACC123');
        config()->set('services.buatqris.secret_token', 'SECRET_TOKEN_XYZ');

        $this->postJson('/api/payment/qris', [
            'id_booking' => $booking->id_booking,
        ])->assertStatus(400)
            ->assertJsonPath('error', 'booking_cancelled');
    }

    public function test_check_status_updates_payment_and_confirms_booking_and_handles_rate_limit(): void
    {
        $booking = $this->createPendingBooking();

        Pembayaran::create([
            'id_pembayaran' => 'PAY001',
            'id_booking' => $booking->id_booking,
            'gateway' => 'buatqris',
            'transaction_id' => '100543415',
            'qris_method' => 'qris_two',
            'fee_by' => 'user',
            'amount' => 300000,
            'total_amount' => 300037,
            'status' => 'pending',
            'is_test' => true,
        ]);

        Http::fake([
            'https://app.buatqris.site/api' => Http::sequence()
                ->push([
                    'success' => false,
                    'error' => 'rate_limited',
                    'message' => 'Terlalu sering cek status. Coba lagi dalam 14 detik.',
                    'retry_after' => 14,
                ], 429)
                ->push([
                    'success' => true,
                    'data' => [
                        'transaction_id' => '100543415',
                        'status' => 'success',
                        'paid_at' => '2026-12-06T20:00:00+07:00',
                    ],
                ], 200),
        ]);

        $this->postJson('/api/payment/' . $booking->id_booking . '/check')
            ->assertStatus(429)
            ->assertJsonPath('error', 'rate_limited')
            ->assertJsonPath('retry_after', 14);

        $ok = $this->postJson('/api/payment/' . $booking->id_booking . '/check');
        $ok->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'success')
            ->assertJsonPath('data.booking.status', 'Dikonfirmasi');

        $this->assertDatabaseHas('booking', [
            'id_booking' => $booking->id_booking,
            'status' => 'Dikonfirmasi',
        ]);
    }

    public function test_webhook_verifies_hmac_signature_and_confirms_booking(): void
    {
        $booking = $this->createPendingBooking();

        Pembayaran::create([
            'id_pembayaran' => 'PAY001',
            'id_booking' => $booking->id_booking,
            'gateway' => 'buatqris',
            'transaction_id' => '100043729581',
            'qris_method' => 'qris_two',
            'fee_by' => 'user',
            'amount' => 300000,
            'total_amount' => 300037,
            'status' => 'pending',
            'is_test' => false,
        ]);

        $payload = json_encode([
            'event' => 'payment.success',
            'transaction_id' => '100043729581',
            'status' => 'success',
            'amount' => 300000,
            'total_amount' => 300037,
            'credit_amount' => 297000,
            'admin_fee' => 3000,
            'fee_by' => 'user',
            'qris_method' => 'qris_two',
            'is_test' => false,
            'paid_at' => '2026-12-06T20:05:00+07:00',
        ]);

        $this->call(
            'POST',
            '/api/payment/webhook/buatqris',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_BUATQRIS_SIGNATURE' => 'sha256=invalid',
            ],
            $payload
        )->assertStatus(401);

        $validSig = 'sha256=' . hash_hmac('sha256', $payload, 'WEBHOOK_SECRET_ABC');

        $this->call(
            'POST',
            '/api/payment/webhook/buatqris',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_BUATQRIS_SIGNATURE' => $validSig,
            ],
            $payload
        )->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'success')
            ->assertJsonPath('data.credit_amount', 297000);

        $this->assertDatabaseHas('booking', [
            'id_booking' => $booking->id_booking,
            'status' => 'Dikonfirmasi',
        ]);
    }

    public function test_webhook_handles_expired_payment_without_confirming_booking(): void
    {
        $booking = $this->createPendingBooking();

        Pembayaran::create([
            'id_pembayaran' => 'PAY001',
            'id_booking' => $booking->id_booking,
            'gateway' => 'buatqris',
            'transaction_id' => '1000999999',
            'amount' => 300000,
            'total_amount' => 300000,
            'status' => 'pending',
        ]);

        $payload = json_encode([
            'event' => 'payment.expired',
            'transaction_id' => '1000999999',
            'status' => 'expired',
        ]);
        $sig = 'sha256=' . hash_hmac('sha256', $payload, 'WEBHOOK_SECRET_ABC');

        $this->call(
            'POST',
            '/api/payment/webhook/buatqris',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_BUATQRIS_SIGNATURE' => $sig,
            ],
            $payload
        )->assertStatus(200)
            ->assertJsonPath('data.status', 'expired');

        $this->assertDatabaseHas('booking', [
            'id_booking' => $booking->id_booking,
            'status' => 'Menunggu',
        ]);
    }
}

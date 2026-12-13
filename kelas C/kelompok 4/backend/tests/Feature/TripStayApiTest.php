<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use App\Models\WisataDestination;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TripStayApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_register_login_invalid_and_logout()
    {
        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'Siti Rahma',
            'email' => 'siti.test@tripstay.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'phone' => '081234567890',
        ]);

        $register->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'Customer')
            ->assertJsonStructure(['data' => ['user', 'token', 'token_type']]);

        $token = $register->json('data.token');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.user.email', 'siti.test@tripstay.test');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'siti.test@tripstay.test',
            'password' => 'wrong-pass',
        ])->assertStatus(401);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'siti.test@tripstay.test',
            'password' => 'secret123',
        ])->assertStatus(200);
    }

    public function test_public_catalog_villas_wisata_and_voucher_validation()
    {
        $this->seed(DatabaseSeeder::class);

        $this->getJson('/api/v1/villas')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Villa Sunset View');

        $this->getJson('/api/v1/wisata')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Pantai Dreamland');

        $this->postJson('/api/v1/vouchers/validate', [
            'code' => 'WEEKEND10',
            'subtotal' => 2000000,
        ])->assertStatus(200)
            ->assertJsonPath('data.discount_amount', 200000);
    }

    public function test_booking_overlap_midtrans_snap_and_webhook_signature()
    {
        $this->seed(DatabaseSeeder::class);
        config([
            'services.midtrans.server_key' => 'SB-Mid-server-TEST-KEY',
            'services.midtrans.is_production' => false,
            'services.midtrans.override_notification_url' => 'https://api.tripstay.me/api/v1/payments/midtrans/notification',
            'services.midtrans.finish_redirect_url' => 'https://tripstay.me/payment-success',
        ]);

        $customer = User::where('email', 'naufal@tripstay.test')->first();
        $token = $customer->createToken('test')->plainTextToken;
        $room = Room::first();
        $wisata = WisataDestination::first();

        $checkIn = now()->addDays(5)->toDateString();
        $checkOut = now()->addDays(7)->toDateString();

        // Valid villa booking with voucher
        $villaBooking = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'item_type' => 'villa',
                'room_id' => $room->id,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'guests' => 3,
                'voucher_code' => 'WEEKEND10',
            ]);

        // 2 nights * 1.5M = 3.0M; 10% capped at 250k; +25k fee = 2,775,000
        $villaBooking->assertStatus(201)
            ->assertJsonPath('data.total_price', 2775000);

        $bookingId = $villaBooking->json('data.id');

        // Overlapping booking must be rejected with 422
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'item_type' => 'villa',
                'room_id' => $room->id,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'guests' => 2,
            ])->assertStatus(422);

        // Valid wisata booking
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'item_type' => 'wisata',
                'wisata_id' => $wisata->id,
                'check_in' => $checkIn,
                'guests' => 4,
            ])->assertStatus(201)
            ->assertJsonPath('data.total_price', 110000);

        // Mock Midtrans Snap API
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response([
                'token' => 'snap-tok-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-tok-123',
            ], 201),
        ]);

        $snapRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/payments/snap', [
                'booking_id' => $bookingId,
                'method' => 'Midtrans Snap',
            ]);

        $snapRes->assertStatus(201)
            ->assertJsonPath('data.snap_token', 'snap-tok-123');

        $orderId = $snapRes->json('data.midtrans_order_id');
        $grossRaw = '2775000.00';
        $statusCode = '200';

        // Reject invalid signature
        $this->postJson('/api/v1/payments/midtrans/notification', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossRaw,
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertStatus(403);

        // Accept valid SHA-512 signature and confirm booking
        $sig = hash('sha512', $orderId . $statusCode . $grossRaw . 'SB-Mid-server-TEST-KEY');
        $this->postJson('/api/v1/payments/midtrans/notification', [
            'order_id' => $orderId,
            'transaction_id' => 'mid-trx-001',
            'status_code' => $statusCode,
            'gross_amount' => $grossRaw,
            'payment_type' => 'qris',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $sig,
        ])->assertStatus(200)
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.booking_status', 'confirmed');

        // Monotonic guard: late expire must NOT downgrade paid payment
        $this->postJson('/api/v1/payments/midtrans/notification', [
            'order_id' => $orderId,
            'status_code' => '202',
            'gross_amount' => $grossRaw,
            'transaction_status' => 'expire',
            'signature_key' => hash('sha512', $orderId . '202' . $grossRaw . 'SB-Mid-server-TEST-KEY'),
        ])->assertStatus(200)
            ->assertJsonPath('data.payment_status', 'paid');
    }

    public function test_customer_is_forbidden_from_admin_endpoints()
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::where('email', 'naufal@tripstay.test')->first();
        $custToken = $customer->createToken('cust')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $custToken)
            ->getJson('/api/v1/admin/dashboard')
            ->assertStatus(403);
    }

    public function test_admin_rbac_dashboard_and_crud()
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@tripstay.test')->first();
        $adminToken = $admin->createToken('adm')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->getJson('/api/v1/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.total_villas', 1)
            ->assertJsonPath('data.total_wisata', 1)
            ->assertJsonPath('data.total_revenue', 2775000);

        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->postJson('/api/v1/admin/wisata', [
                'name' => 'Curug Leuwi Hejo',
                'location' => 'Sentul, Bogor',
                'region' => 'Jawa Barat',
                'ticket_price' => 35000,
                'open_hours' => '07.00 - 16.00 WIB',
            ])->assertStatus(201);
    }
}

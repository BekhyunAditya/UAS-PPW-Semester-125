<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiBookingLapanganTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_get_lapangan_supports_filter_and_pagination(): void
    {
        $all = $this->getJson('/api/lapangan?limit=6&page=1');
        $all->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 8)
            ->assertJsonCount(6, 'data.data');

        $page2 = $this->getJson('/api/lapangan?limit=6&page=2');
        $page2->assertStatus(200)
            ->assertJsonCount(2, 'data.data');

        $badminton = $this->getJson('/api/lapangan?jenis=badminton');
        $badminton->assertStatus(200)
            ->assertJsonPath('data.total', 2);
    }

    public function test_get_lapangan_detail_returns_200_or_404(): void
    {
        $found = $this->getJson('/api/lapangan/LP001');
        $found->assertStatus(200)
            ->assertJsonPath('data.id_lapangan', 'LP001')
            ->assertJsonCount(1, 'data.booking');

        $missing = $this->getJson('/api/lapangan/LP999');
        $missing->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_get_booking_filters_by_status_and_rejects_invalid_status(): void
    {
        $ok = $this->getJson('/api/booking?status=Dikonfirmasi');
        $ok->assertStatus(200)
            ->assertJsonPath('data.total', 1);

        $bad = $this->getJson('/api/booking?status=Ngawur');
        $bad->assertStatus(400)
            ->assertJsonPath('success', false);
    }

    public function test_post_booking_creates_valid_booking_and_rejects_invalid_or_conflicting(): void
    {

        $created = $this->postJson('/api/booking', [
            'id_user' => 'U0002',
            'id_lapangan' => 'LP001',
            'tanggal' => '2026-11-21',
            'jam_mulai' => '19:00',
            'jam_selesai' => '21:00',
        ]);
        $created->assertStatus(201)
            ->assertJsonPath('data.id_booking', 'BK002')
            ->assertJsonPath('data.total_harga', 300000)
            ->assertJsonPath('data.status', 'Menunggu');

        $conflict = $this->postJson('/api/booking', [
            'id_user' => 'U0002',
            'id_lapangan' => 'LP001',
            'tanggal' => '2026-11-20',
            'jam_mulai' => '19:30',
            'jam_selesai' => '20:30',
        ]);
        $conflict->assertStatus(409)
            ->assertJsonPath('success', false);

        $invalid = $this->postJson('/api/booking', [
            'id_user' => 'U0002',
            'id_lapangan' => 'LP001',
            'tanggal' => '2026-11-22',
            'jam_mulai' => '20:00',
            'jam_selesai' => '19:00',
        ]);
        $invalid->assertStatus(400)
            ->assertJsonPath('success', false);

        Lapangan::where('id_lapangan', 'LP002')->update(['status' => 'tidak_tersedia']);
        $unavailable = $this->postJson('/api/booking', [
            'id_user' => 'U0002',
            'id_lapangan' => 'LP002',
            'tanggal' => '2026-11-22',
            'jam_mulai' => '18:00',
            'jam_selesai' => '19:00',
        ]);
        $unavailable->assertStatus(400)
            ->assertJsonPath('success', false);
    }

    public function test_patch_booking_updates_status_and_checks_reactivation_conflict(): void
    {

        $this->patchJson('/api/booking/BK999', ['status' => 'Dikonfirmasi'])
            ->assertStatus(404);

        $this->patchJson('/api/booking/BK001', ['status' => 'Salah'])
            ->assertStatus(400);

        $this->patchJson('/api/booking/BK001', ['status' => 'Dibatalkan'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'Dibatalkan');

        $this->postJson('/api/booking', [
            'id_user' => 'U0002',
            'id_lapangan' => 'LP001',
            'tanggal' => '2026-11-20',
            'jam_mulai' => '19:00',
            'jam_selesai' => '20:00',
        ])->assertStatus(201);

        $this->patchJson('/api/booking/BK001', ['status' => 'Dikonfirmasi'])
            ->assertStatus(409);
    }
}

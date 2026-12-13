<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPagesIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_all_public_blade_pages_render_successfully(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('Pilih Jenis Olahraga');
        $this->get('/login')->assertStatus(200)->assertSee('Welcome Back!');
        $this->get('/register')->assertStatus(200)->assertSee('Buat Akun');
        $this->get('/pilih-lapangan?jenis=minisoccer')->assertStatus(200)->assertSee('Pilih Lapangan');
        $this->get('/form-booking?id_lapangan=LP001')->assertStatus(200)->assertSee('Form Booking');
        $this->get('/booking-berhasil?id_booking=BK001')->assertStatus(200)->assertSee('BK001')->assertSee('Lapangan Futsal A');
        $this->get('/pesanan')->assertStatus(200)->assertSee('Daftar Pesanan');
    }

    public function test_login_and_register_work_with_user_table(): void
    {

        $this->post('/login', [
            'email' => 'andi@mail.com',
            'password' => 'salah',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => 'andi@mail.com',
            'password' => '123456',
        ])->assertRedirect('/');
        $this->assertEquals('U0001', session('user.id_user'));

        $this->post('/logout')->assertRedirect('/');
        $this->assertNull(session('user'));

        $this->post('/register', [
            'nama_user' => 'Citra Dewi',
            'username' => 'citra123',
            'email' => 'citra@mail.com',
            'telp' => '08123450000',
            'password' => 'rahasia123',
        ])->assertRedirect('/');

        $this->assertDatabaseHas('user', [
            'id_user' => 'U0003',
            'email' => 'citra@mail.com',
        ]);
        $this->assertEquals('U0003', session('user.id_user'));
    }

    public function test_api_lapangan_matches_minisoccer_without_space(): void
    {
        $this->getJson('/api/lapangan?jenis=minisoccer')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 2);
    }

    public function test_api_lapangan_supports_search_query_across_pages(): void
    {
        $this->getJson('/api/lapangan?limit=6&page=1&q=padel')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 2);
    }

    public function test_crud_lapangan_and_booking_views_render_successfully(): void
    {
        $this->get('/lapangan')->assertStatus(200)->assertSee('Lapangan Futsal A');
        $this->get('/lapangan/create')->assertStatus(200)->assertSee('Tambah Lapangan');
        $this->get('/lapangan/LP001')->assertStatus(200)->assertSee('Lapangan Futsal A');
        $this->get('/lapangan/LP001/edit')->assertStatus(200)->assertSee('Edit Lapangan');

        $this->get('/booking')->assertStatus(200)->assertSee('BK001');
        $this->get('/booking/create')->assertStatus(200)->assertSee('Tambah Booking');
        $this->get('/booking/BK001')->assertStatus(200)->assertSee('BK001');
        $this->get('/booking/BK001/edit')->assertStatus(200)->assertSee('Edit Booking');
    }
}

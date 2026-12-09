<?php
namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\User;

class AuthController extends Controller
{
    // POST /api/auth/register  -> 201
    public function register(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $nama     = trim((string) $this->request->input('nama', ''));
        $email    = trim((string) $this->request->input('email', ''));
        $password = (string) $this->request->input('password', '');
        $noHp     = trim((string) $this->request->input('no_hp', ''));

        $errors = [];
        if ($nama === '') {
            $errors['nama'] = 'Nama wajib diisi';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid';
        } elseif (User::cariEmail($email)) {
            $errors['email'] = 'Email sudah terdaftar';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Password minimal 8 karakter';
        }
        if ($noHp === '') {
            $errors['no_hp'] = 'Nomor HP wajib diisi';
        } elseif (!preg_match('/^[0-9+][0-9]{7,14}$/', $noHp)) {
            $errors['no_hp'] = 'Nomor HP hanya angka (8 sampai 15 digit)';
        }
        if ($errors) {
            $this->gagal('Validasi gagal', 422, $errors);
            return;
        }

        $id = User::daftar($nama, $email, $password, $noHp);

        // Setelah daftar user belum login: arahkan ke halaman "Berhasil Daftar"
        $this->sukses('Registrasi berhasil', [
            'id'       => $id,
            'nama'     => $nama,
            'role'     => 'pelanggan',
            'redirect' => url('/daftar/berhasil'),
        ], 201);
    }

    // POST /api/auth/login  -> 200
    public function login(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $email    = trim((string) $this->request->input('email', ''));
        $password = (string) $this->request->input('password', '');

        $errors = [];
        if ($email === '') {
            $errors['email'] = 'Email wajib diisi';
        }
        if ($password === '') {
            $errors['password'] = 'Password wajib diisi';
        }
        if ($errors) {
            $this->gagal('Validasi gagal', 422, $errors);
            return;
        }

        $user = User::verifikasi($email, $password);
        if (!$user) {
            // Pesan sama untuk email salah dan password salah, agar tidak membocorkan email terdaftar
            $this->gagal('Email atau password salah', 401);
            return;
        }

        Auth::masuk($user);
        $this->sukses('Login berhasil', [
            'id'         => (int) $user['id'],
            'nama'       => $user['nama'],
            'role'       => $user['role'],
            'redirect'   => url(Auth::halamanUtama($user['role'])),   // tujuan ditentukan server
            'csrf_token' => Auth::tokenCsrf(),
        ]);
    }

    // POST /api/auth/logout  (butuh login)
    public function logout(): void
    {
        Auth::keluar();
        $this->sukses('Logout berhasil', ['redirect' => url('/masuk')]);
    }

    // GET /api/auth/me  (butuh login)
    public function me(): void
    {
        $this->sukses('Pengguna saat ini', Auth::pengguna() + ['csrf_token' => Auth::tokenCsrf()]);
    }
}
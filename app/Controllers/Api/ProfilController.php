<?php
namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\User;

class ProfilController extends Controller
{
    // GET /api/profil  (butuh login)
    public function show(): void
    {
        $user = User::cari(Auth::pengguna()['id']);
        if (!$user) {
            $this->gagal('Akun tidak ditemukan', 404);
            return;
        }
        $this->sukses('Profil', $this->ringkas($user));
    }

    // POST /api/profil  {"nama": "...", "no_hp": "..."}  (butuh login + token CSRF)
    public function update(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $id    = (int) Auth::pengguna()['id'];
        $nama  = trim((string) $this->request->input('nama', ''));
        $noHp  = trim((string) $this->request->input('no_hp', ''));

        $errors = [];
        if ($nama === '') {
            $errors['nama'] = 'Nama wajib diisi';
        } elseif (mb_strlen($nama) > 64) {
            $errors['nama'] = 'Nama maksimal 64 karakter';
        }
        if ($noHp !== '' && !preg_match('/^[0-9+][0-9]{7,14}$/', $noHp)) {
            $errors['no_hp'] = 'Nomor HP hanya angka (8 sampai 15 digit)';
        }
        if ($errors) {
            $this->gagal('Validasi gagal', 422, $errors);
            return;
        }

        User::perbaruiProfil($id, $nama, $noHp === '' ? null : $noHp);
        Auth::perbaruiNama($nama);

        $this->sukses('Profil disimpan', $this->ringkas(User::cari($id)));
    }

    /** Hanya data yang aman ditampilkan (tanpa hash password). */
    private function ringkas(array $user): array
    {
        return [
            'nama'             => $user['nama'],
            'email'            => $user['email'],
            'no_hp'            => $user['no_hp'],
            'punya_password'   => $user['password_hash'] !== null,
            'terhubung_google' => !empty($user['google_id']),
        ];
    }
}

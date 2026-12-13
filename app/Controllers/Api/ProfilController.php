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

    // POST /api/profil/alamat  {"alamat": "..."}  (butuh login + token CSRF)
    public function alamat(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $id     = (int) Auth::pengguna()['id'];
        $alamat = trim((string) $this->request->input('alamat', ''));

        if ($alamat === '') {
            $this->gagal('Alamat lengkap wajib diisi', 422, ['alamat' => 'Alamat lengkap wajib diisi']);
            return;
        }
        if (mb_strlen($alamat) < 10) {
            $this->gagal('Alamat lengkap minimal 10 karakter', 422, ['alamat' => 'Alamat lengkap minimal 10 karakter']);
            return;
        }
        if (mb_strlen($alamat) > 255) {
            $this->gagal('Alamat maksimal 255 karakter', 422, ['alamat' => 'Alamat maksimal 255 karakter']);
            return;
        }

        $_SESSION['alamat_utama'] = $alamat;
        User::perbaruiAlamat($id, $alamat);

        $this->sukses('Alamat tersimpan', ['alamat' => $alamat]);
    }

    // POST /api/profil/password  {"password_lama": "...", "password_baru": "..."}  (butuh login + CSRF)
    public function password(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $id           = (int) Auth::pengguna()['id'];
        $passwordLama = (string) $this->request->input('password_lama', '');
        $passwordBaru = (string) $this->request->input('password_baru', '');

        $user = User::cari($id);
        if (!$user) {
            $this->gagal('Akun tidak ditemukan', 404);
            return;
        }

        if ($user['password_hash'] !== null) {
            if ($passwordLama === '' || !password_verify($passwordLama, $user['password_hash'])) {
                $this->gagal('Password lama tidak sesuai', 422, ['password_lama' => 'Password lama tidak sesuai']);
                return;
            }
        }

        if (strlen($passwordBaru) < 8) {
            $this->gagal('Password baru minimal 8 karakter', 422, ['password_baru' => 'Password baru minimal 8 karakter']);
            return;
        }

        User::perbaruiPassword($id, $passwordBaru);
        $this->sukses('Password berhasil diubah');
    }

    // POST /api/profil/foto  (multipart/form-data field 'foto', butuh login + CSRF)
    public function foto(): void
    {
        if (empty($_FILES['foto']) || !is_array($_FILES['foto'])) {
            $this->gagal('Pilih file gambar terlebih dahulu', 422);
            return;
        }

        $file = $_FILES['foto'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->gagal('Gagal mengunggah file gambar', 422);
            return;
        }

        if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
            $this->gagal('Ukuran foto maksimal 2 MB', 422);
            return;
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            $this->gagal('File unggahan tidak valid', 422);
            return;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file($tmpPath);
        $petaEkstensi = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($petaEkstensi[$mime])) {
            $this->gagal('Format foto harus JPG, PNG, atau WEBP', 422);
            return;
        }

        $id   = (int) Auth::pengguna()['id'];
        $user = User::cari($id);
        if (!$user) {
            $this->gagal('Akun tidak ditemukan', 404);
            return;
        }

        $folderTujuan = BASE_PATH . '/public/uploads/profil';
        if (!is_dir($folderTujuan) && !@mkdir($folderTujuan, 0755, true)) {
            $this->gagal('Tidak dapat menyiapkan folder penyimpanan foto', 500);
            return;
        }

        $namaFile = 'profil_' . $id . '_' . bin2hex(random_bytes(6)) . '.' . $petaEkstensi[$mime];
        $pathFisik = $folderTujuan . '/' . $namaFile;
        if (!@move_uploaded_file($tmpPath, $pathFisik)) {
            $this->gagal('Gagal menyimpan foto ke server', 500);
            return;
        }

        $pathRelatif = '/uploads/profil/' . $namaFile;
        if (!User::perbaruiFoto($id, $pathRelatif)) {
            @unlink($pathFisik);
            $this->gagal('Kolom foto_profil belum tersedia di database. Jalankan database/migrasi_foto_profil.sql', 500);
            return;
        }

        $fotoLama = (string) ($user['foto_profil'] ?? '');
        if ($fotoLama !== '' && strpos($fotoLama, '/uploads/profil/') === 0) {
            $lamaFisik = BASE_PATH . '/public' . $fotoLama;
            if (is_file($lamaFisik) && $lamaFisik !== $pathFisik) {
                @unlink($lamaFisik);
            }
        }

        Auth::perbaruiFoto($pathRelatif);
        $this->sukses('Foto profil berhasil diperbarui', $this->ringkas(User::cari($id)));
    }

    /** Hanya data yang aman ditampilkan (tanpa hash password). */
    private function ringkas(array $user): array
    {
        return [
            'nama'             => $user['nama'],
            'email'            => $user['email'],
            'no_hp'            => $user['no_hp'],
            'alamat'           => $user['alamat'] ?? ($_SESSION['alamat_utama'] ?? ''),
            'foto_profil'      => $user['foto_profil'] ?? null,
            'punya_password'   => $user['password_hash'] !== null,
            'terhubung_google' => !empty($user['google_id']),
        ];
    }
}

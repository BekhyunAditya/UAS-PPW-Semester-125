<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class User extends Model
{
    protected static string $tabel = 'users';
    // 'role' SENGAJA tidak ada di daftar boleh: peran tidak boleh diisi dari input pengguna
    protected static array $boleh  = ['nama', 'email', 'password_hash', 'no_hp'];

    public static function cariEmail(string $email): ?array
    {
        $baris = Database::kueri('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        return $baris ?: null;
    }

    /** Registrasi pelanggan. Peran selalu 'pelanggan', password disimpan sebagai hash. */
    public static function daftar(string $nama, string $email, string $password, ?string $noHp): int
    {
        Database::kueri(
            'INSERT INTO users (nama, email, password_hash, no_hp, role) VALUES (?, ?, ?, ?, ?)',
            [$nama, $email, password_hash($password, PASSWORD_DEFAULT), $noHp, 'pelanggan']
        );
        return (int) Database::koneksi()->lastInsertId();
    }

    /** Mengubah nama dan nomor HP (boleh null). Email, peran, dan password tidak dapat diubah di sini. */
    public static function perbaruiProfil(int $id, string $nama, ?string $noHp): void
    {
        Database::kueri('UPDATE users SET nama = ?, no_hp = ? WHERE id = ?', [$nama, $noHp, $id]);
    }

    /** True jika tabel users sudah memiliki kolom alamat. */
    public static function punyaKolomAlamat(): bool
    {
        static $ada = null;
        if ($ada === null) {
            $ada = (bool) Database::kueri("SHOW COLUMNS FROM users LIKE 'alamat'")->fetch();
        }
        return $ada;
    }

    /** Memperbarui alamat pengguna di DB jika kolom alamat tersedia; mengembalikan true jika tersimpan di DB. */
    public static function perbaruiAlamat(int $id, string $alamat): bool
    {
        if (!self::punyaKolomAlamat()) {
            return false;
        }
        Database::kueri('UPDATE users SET alamat = ? WHERE id = ?', [$alamat, $id]);
        return true;
    }

    /** True jika tabel users sudah memiliki kolom foto_profil. */
    public static function punyaKolomFotoProfil(): bool
    {
        static $ada = null;
        if ($ada === null) {
            $ada = (bool) Database::kueri("SHOW COLUMNS FROM users LIKE 'foto_profil'")->fetch();
        }
        return $ada;
    }

    /** Memperbarui path foto profil pengguna di DB jika kolom tersedia. */
    public static function perbaruiFoto(int $id, ?string $path): bool
    {
        if (!self::punyaKolomFotoProfil()) {
            return false;
        }
        Database::kueri('UPDATE users SET foto_profil = ? WHERE id = ?', [$path, $id]);
        return true;
    }

    /** Mengubah password pengguna. */
    public static function perbaruiPassword(int $id, string $passwordBaru): void
    {
        Database::kueri(
            'UPDATE users SET password_hash = ? WHERE id = ?',
            [password_hash($passwordBaru, PASSWORD_DEFAULT), $id]
        );
    }

    /** Mengembalikan data pengguna jika email dan password cocok, selain itu null. */
    public static function verifikasi(string $email, string $password): ?array
    {
        $user = self::cariEmail($email);
        // Akun yang hanya dibuat lewat Google belum punya password (password_hash NULL)
        if ($user && $user['password_hash'] !== null && password_verify($password, $user['password_hash'])) {
            return $user;
        }
        return null;
    }

    /**
     * Masuk lewat Google (data $g sudah diverifikasi server, lihat GoogleAuth):
     *  1. google_id sudah dikenal           -> akun itu
     *  2. email sudah terdaftar tanpa Google -> hubungkan ke akun itu (email sudah terverifikasi Google)
     *  3. belum ada                          -> buat akun pelanggan baru (tanpa password)
     * Mengembalikan null jika email itu sudah terhubung ke akun Google yang lain.
     */
    public static function masukDenganGoogle(array $g): ?array
    {
        $baris = Database::kueri('SELECT * FROM users WHERE google_id = ?', [$g['google_id']])->fetch();
        if ($baris) {
            return $baris;
        }

        $user = self::cariEmail($g['email']);
        if ($user) {
            if (!empty($user['google_id'])) {
                return null;
            }
            Database::kueri('UPDATE users SET google_id = ? WHERE id = ?', [$g['google_id'], $user['id']]);
            $user['google_id'] = $g['google_id'];
            return $user;
        }

        Database::kueri(
            'INSERT INTO users (nama, email, password_hash, no_hp, role, google_id) VALUES (?, ?, NULL, NULL, ?, ?)',
            [$g['nama'], $g['email'], 'pelanggan', $g['google_id']]
        );
        $id = (int) Database::koneksi()->lastInsertId();
        $baru = Database::kueri('SELECT * FROM users WHERE id = ?', [$id])->fetch();
        return $baru ?: null;
    }
}
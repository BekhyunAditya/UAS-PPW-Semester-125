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

    /** Mengembalikan data pengguna jika email dan password cocok, selain itu null. */
    public static function verifikasi(string $email, string $password): ?array
    {
        $user = self::cariEmail($email);
        if ($user && password_verify($password, $user['password_hash'])) {
            return $user;
        }
        return null;
    }
}
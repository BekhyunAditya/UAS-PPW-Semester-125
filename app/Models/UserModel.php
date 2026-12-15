<?php

class UserModel
{

    public static function cariByNim(string $nim): ?array
    {
        $st = Database::connect()->prepare('SELECT * FROM users WHERE nim = :nim LIMIT 1');
        $st->execute([':nim' => $nim]);
        return $st->fetch() ?: null;
    }

    public static function cariByEmail(string $email): ?array
    {
        $st = Database::connect()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $st->execute([':email' => $email]);
        return $st->fetch() ?: null;
    }

    public static function cariByIdentitas(string $identitas): ?array
    {
        $st = Database::connect()->prepare(
            'SELECT * FROM users WHERE nim = :a OR email = :b LIMIT 1'
        );
        $st->execute([':a' => $identitas, ':b' => strtolower($identitas)]);
        return $st->fetch() ?: null;
    }

    private static function idBerikutnya(): string
    {
        $st = Database::connect()->query(
            "SELECT user_id FROM users ORDER BY LENGTH(user_id) DESC, user_id DESC LIMIT 1"
        );
        $terakhir = $st->fetchColumn();
        $angka = $terakhir ? (int) preg_replace('/\D/', '', (string) $terakhir) : 0;
        return 'U' . str_pad((string) ($angka + 1), 3, '0', STR_PAD_LEFT);
    }

    public static function buat(string $nama, string $nim, string $email, string $passwordAsli): string
    {
        $id = self::idBerikutnya();
        $st = Database::connect()->prepare(
            'INSERT INTO users (user_id, full_name, nim, email, password)
             VALUES (:id, :nama, :nim, :email, :pw)'
        );
        $st->execute([
            ':id'    => $id,
            ':nama'  => $nama,
            ':nim'   => $nim,
            ':email' => $email,
            ':pw'    => password_hash($passwordAsli, PASSWORD_DEFAULT),
        ]);
        return $id;
    }
}
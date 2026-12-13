<?php
require_once __DIR__ . '/../../config/database.php';

class User {
    private PDO $db;
    public function __construct() { $this->db = (new Database())->connect(); }

    public function findByEmail(string $email): array|false {
        $stmt = $this->db->prepare('SELECT * FROM user WHERE EMAIL_USER = ?');
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function create(array $data): bool {
        $sql = 'INSERT INTO user (NAMA_USER, EMAIL_USER, PASSWORD_USER, ALAMAT_USER, NO_TELEPON)
                VALUES (:nama, :email, :password, :alamat, :telepon)';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':nama' => $data['nama'],
            ':email' => $data['email'],
            ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
            ':alamat' => $data['alamat'] ?? null,
            ':telepon' => $data['telepon'] ?? null
        ]);
    }
}

<?php
class UserModel {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function findByNimOrUsername($identifier) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE nim_username = :id LIMIT 1");
        $stmt->execute([':id' => $identifier]);
        return $stmt->fetch();
    }

    public function findById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE user_id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function createMahasiswa($nim, $nama, $password) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("INSERT INTO users (nim_username, nama, password, role) VALUES (:nim, :nama, :password, 'mahasiswa')");
        return $stmt->execute([
            ':nim' => $nim,
            ':nama' => $nama,
            ':password' => $hashedPassword
        ]);
    }
}

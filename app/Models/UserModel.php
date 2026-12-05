<?php

class UserModel
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findByEmail($email)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT id_user, nama, email, no_telepon, nim_nip, instansi, role, created_at
             FROM users
             WHERE id_user = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function create(array $data)
    {
        $role = in_array($data['role'] ?? '', ['peserta', 'penyelenggara'], true)
            ? $data['role']
            : 'peserta';

        $stmt = $this->db->prepare(
            "INSERT INTO users (
                nama, email, password, no_telepon, nim_nip, instansi, role
            ) VALUES (
                :nama, :email, :password, :no_telepon, :nim_nip, :instansi, :role
            )"
        );

        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

        $ok = $stmt->execute([
            ':nama'       => $data['nama'],
            ':email'      => $data['email'],
            ':password'   => $hashedPassword,
            ':no_telepon' => $data['no_telepon'],
            ':nim_nip'    => isset($data['nim_nip']) && $data['nim_nip'] !== '' ? $data['nim_nip'] : null,
            ':instansi'   => isset($data['instansi']) && $data['instansi'] !== '' ? $data['instansi'] : null,
            ':role'       => $role,
        ]);

        return $ok ? (int) $this->db->lastInsertId() : false;
    }

    public function authenticate($email, $password)
    {
        $user = $this->findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            return null;
        }

        unset($user['password']);
        return $user;
    }
}
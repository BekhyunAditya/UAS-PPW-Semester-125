<?php

// Model buat ngurus data user (tabel users)
class UserModel
{
    // Koneksi PDO ke database
    private PDO $db;

    // Constructor buat nerima koneksi database
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Cari user berdasarkan email
    public function findByEmail($email)
    {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM users
             WHERE email = :email
             LIMIT 1"
        );

        // Jalanin query dengan email yang dicari
        $stmt->execute([
            ':email' => $email
        ]);

        // Ambil data user dari hasil query
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Balikin data user, atau null kalo ga ditemukan
        return $user ?: null;
    }

    // Cari user berdasarkan ID
    public function findById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT id_user, nama, email, no_telepon,
                    nim_nip, instansi, role, created_at
             FROM users
             WHERE id_user = :id
             LIMIT 1"
        );

        // Jalanin query berdasarkan ID user
        $stmt->execute([
            ':id' => $id
        ]);

        // Ambil data user dari hasil query
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Balikin data user, atau null kalo ga ditemukan
        return $user ?: null;
    }

    // Simpen data user baru saat proses registrasi
    public function create(array $data)
    {
        // Pastikan role yang dipake cuma peserta atau penyelenggara
        $role = in_array(
            $data['role'] ?? '',
            ['peserta', 'penyelenggara'],
            true
        ) ? $data['role'] : 'peserta';

        $stmt = $this->db->prepare(
            "INSERT INTO users (
                nama, email, password, no_telepon,
                nim_nip, instansi, role
            ) VALUES (
                :nama, :email, :password, :no_telepon,
                :nim_nip, :instansi, :role
            )"
        );

        // Enkripsi password sebelum disimpen ke database
        $hashedPassword = password_hash(
            $data['password'],
            PASSWORD_DEFAULT
        );

        // Masukin data user baru ke tabel users
        $ok = $stmt->execute([
            ':nama' => $data['nama'],
            ':email' => $data['email'],
            ':password' => $hashedPassword,
            ':no_telepon' => $data['no_telepon'],
            ':nim_nip' => !empty($data['nim_nip'])
                ? $data['nim_nip']
                : null,
            ':instansi' => !empty($data['instansi'])
                ? $data['instansi']
                : null,
            ':role' => $role
        ]);

        // Balikin ID user kalo berhasil, atau false kalo gagal
        return $ok ? (int) $this->db->lastInsertId() : false;
    }

    // Cek email dan password user saat login
    public function authenticate($email, $password)
    {
        // Cari user berdasarkan email
        $user = $this->findByEmail($email);

        // Tolak login kalo user ga ditemukan atau password ga cocok
        if (
            !$user ||
            !password_verify($password, $user['password'])
        ) {
            return null;
        }

        // Hapus password dari data sebelum dikirim balik
        unset($user['password']);

        return $user;
    }

    // Update data profil user berdasarkan ID
    public function updateProfile(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users
             SET nama = :nama,
                 email = :email,
                 no_telepon = :no_telepon,
                 nim_nip = :nim_nip,
                 instansi = :instansi
             WHERE id_user = :id"
        );

        // Rapihin data input lalu simpen perubahan ke database
        return $stmt->execute([
            ':nama' => trim($data['nama']),
            ':email' => trim($data['email']),
            ':no_telepon' => trim($data['no_telepon']),
            ':nim_nip' => !empty($data['nim_nip'])
                ? trim($data['nim_nip'])
                : null,
            ':instansi' => trim($data['instansi']),
            ':id' => $id
        ]);
    }
}
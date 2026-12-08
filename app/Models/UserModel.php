
<?php

class UserModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // ==========================================
    // MENCARI USER BERDASARKAN EMAIL
    // ==========================================

    public function findByEmail($email)
    {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM users
             WHERE email = :email
             LIMIT 1"
        );

        $stmt->execute([
            ':email' => $email
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    // ==========================================
    // MENCARI USER BERDASARKAN ID
    // ==========================================

    public function findById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT id_user, nama, email, no_telepon,
                    nim_nip, instansi, role, created_at
             FROM users
             WHERE id_user = :id
             LIMIT 1"
        );

        $stmt->execute([
            ':id' => $id
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    // ==========================================
    // MEMBUAT USER BARU / REGISTER
    // ==========================================

    public function create(array $data)
    {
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

        $hashedPassword = password_hash(
            $data['password'],
            PASSWORD_DEFAULT
        );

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

        return $ok ? (int) $this->db->lastInsertId() : false;
    }

    // ==========================================
    // LOGIN / AUTENTIKASI
    // ==========================================

    public function authenticate($email, $password)
    {
        $user = $this->findByEmail($email);

        if (
            !$user ||
            !password_verify($password, $user['password'])
        ) {
            return null;
        }

        unset($user['password']);

        return $user;
    }

    // ==========================================
    // UPDATE PROFIL
    // ==========================================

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

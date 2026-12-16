<?php
class UserModel
{
    private $db;

    public function __construct($db) { $this->db = $db; }

    public function findById($id)
    {
        $stmt = $this->db->prepare('SELECT id_user, nama_lengkap, email, no_telepon, username, role FROM users WHERE id_user = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function findForLogin($login)
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$login, $login]);
        return $stmt->fetch();
    }

    public function create($data, $role = 'warga')
    {
        $stmt = $this->db->prepare('INSERT INTO users (nama_lengkap, email, no_telepon, username, password, role) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$data['nama_lengkap'], $data['email'], $data['no_telepon'], $data['username'], password_hash($data['password'], PASSWORD_DEFAULT), $role]);
        return (int) $this->db->lastInsertId();
    }

    public function update($id, $data)
    {
        $stmt = $this->db->prepare('UPDATE users SET nama_lengkap = ?, email = ?, no_telepon = ?, username = ? WHERE id_user = ?');
        $stmt->execute([$data['nama_lengkap'], $data['email'], $data['no_telepon'], $data['username'], $id]);
    }
}

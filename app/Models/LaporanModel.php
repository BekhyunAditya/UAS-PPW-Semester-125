<?php
class LaporanModel
{
    private $db;

    public function __construct($db) { $this->db = $db; }

    public function kategori()
    {
        $stmt = $this->db->prepare('SELECT * FROM kategori ORDER BY id_kategori');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function kategoriAda($id)
    {
        $stmt = $this->db->prepare('SELECT id_kategori FROM kategori WHERE id_kategori = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetch();
    }

    public function daftar($user)
    {
        $sql = 'SELECT l.*, k.nama_kategori, u.nama_lengkap, u.no_telepon FROM laporan l JOIN kategori k ON l.id_kategori = k.id_kategori JOIN users u ON l.id_user = u.id_user';
        $params = [];
        if ($user['role'] !== 'pengurus') {
            $sql .= ' WHERE l.id_user = ?';
            $params[] = $user['id_user'];
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY l.tanggal_dibuat DESC, l.id_laporan DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Pembatasan pemilik dilakukan juga di query, termasuk saat membuka foto.
    public function detail($id, $user)
    {
        $sql = 'SELECT l.*, k.nama_kategori, u.nama_lengkap, u.no_telepon FROM laporan l JOIN kategori k ON l.id_kategori = k.id_kategori JOIN users u ON l.id_user = u.id_user WHERE l.id_laporan = ?';
        $params = [$id];
        if ($user['role'] !== 'pengurus') {
            $sql .= ' AND l.id_user = ?';
            $params[] = $user['id_user'];
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $laporan = $stmt->fetch();
        if ($laporan) {
            $stmt = $this->db->prepare('SELECT id_foto, nama_file FROM foto_laporan WHERE id_laporan = ? ORDER BY id_foto');
            $stmt->execute([$id]);
            $laporan['foto'] = $stmt->fetchAll();
        }
        return $laporan;
    }

    public function create($idUser, $data, $foto)
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('INSERT INTO laporan (id_user, id_kategori, judul, tanggal_kejadian, lokasi, keterangan, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$idUser, $data['id_kategori'], $data['judul'], $data['tanggal_kejadian'], $data['lokasi'], $data['keterangan'], 'Menunggu']);
            $id = (int) $this->db->lastInsertId();
            $stmt = $this->db->prepare('INSERT INTO foto_laporan (id_laporan, nama_file) VALUES (?, ?)');
            foreach ($foto as $nama) { $stmt->execute([$id, $nama]); }
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function updateStatus($id, $status)
    {
        $stmt = $this->db->prepare('UPDATE laporan SET status = ? WHERE id_laporan = ?');
        $stmt->execute([$status, $id]);
    }

    public function delete($id, $user)
    {
        $laporan = $this->detail($id, $user);
        if (!$laporan) { return false; }

        $files = array_column($laporan['foto'] ?? [], 'nama_file');
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM foto_laporan WHERE id_laporan = ?');
            $stmt->execute([$laporan['id_laporan']]);

            $stmt = $this->db->prepare('DELETE FROM laporan WHERE id_laporan = ? AND id_user = ?');
            $stmt->execute([$laporan['id_laporan'], $user['id_user']]);
            $this->db->commit();
            return $files;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}

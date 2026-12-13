<?php
require_once __DIR__ . '/../../config/database.php';

class Buku {
    private PDO $db;
    public function __construct() { $this->db = (new Database())->connect(); }

    public function all(): array {
        $sql = 'SELECT b.*, k.NAMA_KATEGORI FROM buku b
                JOIN kategori k ON k.ID_KATEGORI = b.ID_KATEGORI
                ORDER BY b.ID_BUKU DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): array|false {
        $stmt = $this->db->prepare('SELECT b.*, k.NAMA_KATEGORI FROM buku b JOIN kategori k ON k.ID_KATEGORI = b.ID_KATEGORI WHERE b.ID_BUKU = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(array $d): bool {
        $sql = 'INSERT INTO buku
          (ID_KATEGORI, JUDUL_BUKU, PENULIS_BUKU, PENERBIT_BUKU, TAHUN_TERBIT, GENRE_BUKU, STOK_BUKU)
          VALUES (?, ?, ?, ?, ?, ?, ?)';
        return $this->db->prepare($sql)->execute([
            $d['id_kategori'], $d['judul_buku'], $d['penulis_buku'],
            $d['penerbit_buku'], $d['tahun_terbit'], $d['genre_buku'], $d['stok_buku']
        ]);
    }

    public function update(int $id, array $d): bool {
        $sql = 'UPDATE buku SET ID_KATEGORI=?, JUDUL_BUKU=?, PENULIS_BUKU=?,
                PENERBIT_BUKU=?, TAHUN_TERBIT=?, GENRE_BUKU=?, STOK_BUKU=? WHERE ID_BUKU=?';
        return $this->db->prepare($sql)->execute([
            $d['id_kategori'], $d['judul_buku'], $d['penulis_buku'],
            $d['penerbit_buku'], $d['tahun_terbit'], $d['genre_buku'], $d['stok_buku'], $id
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare('DELETE FROM buku WHERE ID_BUKU = ?');
        return $stmt->execute([$id]);
    }
}

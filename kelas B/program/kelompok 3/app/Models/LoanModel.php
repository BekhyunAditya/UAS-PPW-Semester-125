<?php
class LoanModel {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function isUserSuspended($userId) {
        $sql = "SELECT COUNT(*) AS total_terlambat 
                FROM loans 
                WHERE user_id = :user_id 
                  AND status = 'dipinjam' 
                  AND jatuh_tempo < CURDATE()";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();
        return ($row['total_terlambat'] > 0);
    }

    public function getByUser($userId) {
        $sql = "SELECT loans.*, books.judul, books.penulis, books.kode_rak,
                       (loans.status = 'dipinjam' AND loans.jatuh_tempo < CURDATE()) AS is_terlambat
                FROM loans 
                JOIN books ON loans.book_id = books.book_id
                WHERE loans.user_id = :user_id 
                ORDER BY loans.id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getAllActiveLoans() {
        $sql = "SELECT loans.*, users.nim_username, users.nama AS nama_mahasiswa, 
                       books.judul, books.kode_rak,
                       (loans.jatuh_tempo < CURDATE()) AS is_terlambat
                FROM loans
                JOIN users ON loans.user_id = users.user_id
                JOIN books ON loans.book_id = books.book_id
                WHERE loans.status = 'dipinjam'
                ORDER BY loans.jatuh_tempo ASC";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }

    public function findById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM loans WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function isAlreadyBorrowed($userId, $bookId) {
        $stmt = $this->conn->prepare("SELECT id FROM loans WHERE user_id = :user_id AND book_id = :book_id AND status = 'dipinjam'");
        $stmt->execute([':user_id' => $userId, ':book_id' => $bookId]);
        return $stmt->fetch() ? true : false;
    }

    public function countActiveLoans($userId) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS total FROM loans WHERE user_id = :user_id AND status = 'dipinjam'");
        $stmt->execute([':user_id'=>$userId]);
        $row = $stmt->fetch();
        return(int)$row['total'];
    }

    public function getActiveBookId($userId) {
        $stmt = $this->conn->prepare("SELECT book_id FROM loans WHERE user_id = :user_id AND status = 'dipinjam'");
        $stmt->execute([':user_id'=>$userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function createLoan($userId, $bookId) {
        $tanggalPinjam = date('Y-m-d');
        $jatuhTempo = date('Y-m-d', strtotime('+7 days'));

        $stmt = $this->conn->prepare("INSERT INTO loans (user_id, book_id, tanggal_pinjam, jatuh_tempo, status) VALUES (:user_id, :book_id, :tgl_pinjam, :jatuh_tempo, 'dipinjam')");
        return $stmt->execute([
            ':user_id' => $userId,
            ':book_id' => $bookId,
            ':tgl_pinjam' => $tanggalPinjam,
            ':jatuh_tempo' => $jatuhTempo
        ]);
    }

    public function markAsReturned($loanId) {
        $tanggalKembali = date('Y-m-d');
        $stmt = $this->conn->prepare("UPDATE loans SET status = 'dikembalikan', tanggal_kembali = :tgl_kembali WHERE id = :id");
        return $stmt->execute([
            ':tgl_kembali' => $tanggalKembali,
            ':id' => $loanId
        ]);
    }
}

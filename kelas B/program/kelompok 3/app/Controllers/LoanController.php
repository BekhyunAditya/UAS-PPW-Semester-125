<?php
class LoanController {
    private $loanModel;
    private $bookModel;

    public function __construct() {
        $db = (new Database())->getConnection();
        $this->loanModel = new LoanModel($db);
        $this->bookModel = new BookModel($db);
    }

    public function index() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'mahasiswa') {
            header("Location: /shelfthree/public/login");
            exit;
        }

        $userId = $_SESSION['user']['id'];
        $loans = $this->loanModel->getByUser($userId);
        $isSuspended = $this->loanModel->isUserSuspended($userId);

        require_once __DIR__ . '/../Views/loans/index.php';
    }

    public function borrow() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'mahasiswa') {
            header("Location: /shelfthree/public/login");
            exit;
        }

        $userId = $_SESSION['user']['id'];
        $bookId = $_POST['book_id'] ?? null;

        if ($this->loanModel->isUserSuspended($userId)) {
            $_SESSION['error'] = "Peminjaman ditolak! Akun Anda sedang disuspend karena ada buku yang melewati jatuh tempo. Kembalikan buku ke petugas terlebih dahulu.";
            header("Location: /shelfthree/public/books");
            exit;
        }

        $book = $this->bookModel->findById($bookId);
        if (!$book || $book['stok'] <= 0) {
            $_SESSION['error'] = "Stok buku sedang habis.";
            header("Location: /shelfthree/public/books");
            exit;
        }

        if ($this->loanModel->isAlreadyBorrowed($userId, $bookId)) {
            $_SESSION['error'] = "Anda sedang meminjam buku ini. Kembalikan terlebih dahulu sebelum meminjam kembali.";
            header("Location: /shelfthree/public/books");
            exit;
        }

        if ($this->loanModel->countActiveLoans($userId) >= 2) {
            $_SESSION['error'] = "Anda hanya boleh meminjam maksimal 2 buku secara bersamaan.";
            header("Location: /shelfthree/public/books");
            exit;
        }

        $this->loanModel->createLoan($userId, $bookId);
        $this->bookModel->decreaseStock($bookId);

        $_SESSION['success'] = "Berhasil meminjam '" . $book['judul'] . "'. Silakan ambil buku di " . $book['kode_rak'] . " (Jatuh tempo 7 hari).";
        header("Location: /shelfthree/public/loans");
        exit;
    }
}

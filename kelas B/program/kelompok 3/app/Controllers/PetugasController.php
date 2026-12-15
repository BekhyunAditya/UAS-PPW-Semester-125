<?php
class PetugasController {
    private $loanModel;
    private $bookModel;

    public function __construct() {
        $db = (new Database())->getConnection();
        $this->loanModel = new LoanModel($db);
        $this->bookModel = new BookModel($db);
    }

    private function authorizePetugas() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'petugas') {
            header("Location: /shelfthree/public/login");
            exit;
        }
    }

    public function dashboard() {
        $this->authorizePetugas();
        $activeLoans = $this->loanModel->getAllActiveLoans();
        $books = $this->bookModel->getAll();
        require_once __DIR__ . '/../Views/petugas/dashboard.php';
    }

    public function confirmReturn() {
        $this->authorizePetugas();
        $loanId = $_POST['loan_id'] ?? null;
        $loan = $this->loanModel->findById($loanId);

        if (!$loan || $loan['status'] === 'dikembalikan') {
            $_SESSION['error'] = "Data peminjaman tidak valid atau sudah dikonfirmasi sebelumnya.";
            header("Location: /shelfthree/public/petugas/dashboard");
            exit;
        }

        $this->loanModel->markAsReturned($loanId);
        $this->bookModel->increaseStock($loan['book_id'], 1);

        $_SESSION['success'] = "Pengembalian buku berhasil dikonfirmasi. Stok buku bertambah dan status akun mahasiswa telah aktif kembali.";
        header("Location: /shelfthree/public/petugas/dashboard");
        exit;
    }

    public function storeBook() {
        $this->authorizePetugas();
        $judul = trim($_POST['judul'] ?? '');
        $penulis = trim($_POST['penulis'] ?? '');
        $kategori = trim($_POST['kategori'] ?? '');
        $kodeRak = trim($_POST['kode_rak'] ?? '');
        $stok = (int)($_POST['stok'] ?? 0);

        if (empty($judul) || empty($penulis) || empty($kategori) || empty($kodeRak) || $stok < 0) {
            $_SESSION['error'] = "Semua field buku baru wajib diisi dengan benar.";
            header("Location: /shelfthree/public/petugas/dashboard");
            exit;
        }

        $this->bookModel->create($judul, $penulis, $kategori, $kodeRak, $stok);
        $_SESSION['success'] = "Koleksi buku baru '" . $judul . "' berhasil ditambahkan.";
        header("Location: /shelfthree/public/petugas/dashboard");
        exit;
    }

    public function addStock() {
        $this->authorizePetugas();
        $bookId = $_POST['book_id'] ?? null;
        if ($bookId) {
            $this->bookModel->increaseStock($bookId, 1);
            $_SESSION['success'] = "Stok buku berhasil ditambahkan (+1).";
        }
        header("Location: /shelfthree/public/petugas/dashboard");
        exit;
    }
}

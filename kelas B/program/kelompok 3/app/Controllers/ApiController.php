<?php
class ApiController {
    private $bookModel;
    private $loanModel;
    private $userModel;

    public function __construct() {
        $db = (new Database())->getConnection();
        $this->bookModel = new BookModel($db);
        $this->loanModel = new LoanModel($db);
        $this->userModel = new UserModel($db);
    }

    public function sendJson($statusCode, $data) {
        http_response_code($statusCode);
        header("Content-Type: application/json; charset=UTF-8");
        echo json_encode($data, JSON_PRETTY_PRINT);
        exit;
    }

    public function getBooks() {
        $books = $this->bookModel->getAll();
        $this->sendJson(200, ['status' => 'success', 'data' => $books]);
    }

    public function createBook() {
        $input = json_decode(file_get_contents("php://input"), true);
        if (empty($input['judul']) || empty($input['penulis']) || empty($input['kategori']) || empty($input['kode_rak']) || !isset($input['stok'])) {
            $this->sendJson(400, ['status' => 'error', 'message' => 'Field judul, penulis, kategori, kode_rak, dan stok wajib diisi']);
        }

        $this->bookModel->create($input['judul'], $input['penulis'], $input['kategori'], $input['kode_rak'], (int)$input['stok']);
        $this->sendJson(201, ['status' => 'success', 'message' => 'Buku berhasil ditambahkan ke katalog']);
    }

    public function updateBook($id) {
        $book = $this->bookModel->findById($id);
        if (!$book) {
            $this->sendJson(404, ['status' => 'error', 'message' => 'Buku tidak ditemukan']);
        }

        $input = json_decode(file_get_contents("php://input"), true);
        $judul = $input['judul'] ?? $book['judul'];
        $penulis = $input['penulis'] ?? $book['penulis'];
        $kategori = $input['kategori'] ?? $book['kategori'];
        $kode_rak = $input['kode_rak'] ?? $book['kode_rak'];
        $stok = isset($input['stok']) ? (int)$input['stok'] : $book['stok'];

        $this->bookModel->update($id, $judul, $penulis, $kategori, $kode_rak, $stok);
        $this->sendJson(200, ['status' => 'success', 'message' => 'Data buku berhasil diperbarui']);
    }

    public function deleteBook($id) {
        $book = $this->bookModel->findById($id);
        if (!$book) {
            $this->sendJson(404, ['status' => 'error', 'message' => 'Buku tidak ditemukan']);
        }

        $this->bookModel->delete($id);
        $this->sendJson(200, ['status' => 'success', 'message' => 'Buku berhasil dihapus']);
    }
 
    public function borrowBook() {
        $input = json_decode(file_get_contents("php://input"), true);
        $userId = $input['user_id'] ?? null;
        $bookId = $input['book_id'] ?? null;

        if (!$userId || !$bookId) {
            $this->sendJson(400, ['status' => 'error', 'message' => 'user_id dan book_id wajib diisi']);
        }

        $user = $this->userModel->findById($userId);
        if (!$user) {
            $this->sendJson(404, ['status' => 'error', 'message' => 'User tidak ditemukan']);
        }

        if ($this->loanModel->isUserSuspended($userId)) {
            $this->sendJson(400, ['status' => 'error', 'message' => 'Peminjaman ditolak: Akun mahasiswa sedang disuspend karena ada buku terlambat']);
        }

        $book = $this->bookModel->findById($bookId);
        if (!$book || $book['stok'] <= 0) {
            $this->sendJson(400, ['status' => 'error', 'message' => 'Buku tidak tersedia atau stok habis']);
        }

        $this->loanModel->createLoan($userId, $bookId);
        $this->bookModel->decreaseStock($bookId);
        $this->sendJson(201, ['status' => 'success', 'message' => 'Peminjaman berhasil dicatat. Jatuh tempo pengembalian: 7 hari']);
    }
 
    public function returnBook($id) {
        $loan = $this->loanModel->findById($id);
        if (!$loan || $loan['status'] === 'dikembalikan') {
            $this->sendJson(404, ['status' => 'error', 'message' => 'Data peminjaman aktif tidak ditemukan']);
        }

        $this->loanModel->markAsReturned($id);
        $this->bookModel->increaseStock($loan['book_id'], 1);
        $this->sendJson(200, ['status' => 'success', 'message' => 'Pengembalian berhasil dikonfirmasi petugas. Stok bertambah dan suspend akun terbuka']);
    }
}

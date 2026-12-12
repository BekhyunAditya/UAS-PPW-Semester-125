
<?php

require_once __DIR__ . '/../Models/Buku.php';
require_once __DIR__ . '/../Helpers/ApiResponse.php';

class ApiBukuController {

    private Buku $buku;

    public function __construct() {
        $this->buku = new Buku();
    }

    // Membaca data dari JSON atau form-data
    private function getInput(): array {

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (str_contains($contentType, 'application/json')) {

            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true);

            if (!is_array($data)) {
                ApiResponse::error(
                    'Format JSON tidak valid.',
                    400
                );
            }

            return $data;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $_POST;
        }

        $raw = file_get_contents('php://input');
        parse_str($raw, $data);

        return $data;
    }

    // GET: Menampilkan semua buku
    public function index(): void {

        $data = $this->buku->all();

        ApiResponse::success(
            'Data buku berhasil diambil.',
            $data
        );
    }

    // GET: Menampilkan detail buku
    public function show(int $id): void {

        if ($id <= 0) {
            ApiResponse::error('ID buku tidak valid.', 400);
        }

        $data = $this->buku->find($id);

        if (!$data) {
            ApiResponse::error(
                'Buku tidak ditemukan.',
                404
            );
        }

        ApiResponse::success(
            'Detail buku berhasil diambil.',
            $data
        );
    }

    // POST: Menambahkan buku
    public function store(): void {

        $data = $this->getInput();

        $validated = $this->validateBook($data);

        try {

            $this->buku->create($validated);

            ApiResponse::success(
                'Buku berhasil ditambahkan.',
                null,
                201
            );

        } catch (PDOException $e) {

            ApiResponse::error(
                'Gagal menambahkan buku. Periksa kategori dan data input.',
                409
            );
        }
    }

    // PUT: Memperbarui buku
    public function update(int $id): void {

        if ($id <= 0) {
            ApiResponse::error('ID buku tidak valid.', 400);
        }

        if (!$this->buku->find($id)) {
            ApiResponse::error('Buku tidak ditemukan.', 404);
        }

        $data = $this->getInput();

        $validated = $this->validateBook($data);

        try {

            $this->buku->update($id, $validated);

            ApiResponse::success(
                'Buku berhasil diperbarui.'
            );

        } catch (PDOException $e) {

            ApiResponse::error(
                'Gagal memperbarui buku. Periksa data input.',
                409
            );
        }
    }

    // DELETE: Menghapus buku
    public function delete(int $id): void {

        if ($id <= 0) {
            ApiResponse::error('ID buku tidak valid.', 400);
        }

        if (!$this->buku->find($id)) {
            ApiResponse::error('Buku tidak ditemukan.', 404);
        }

        try {

            $this->buku->delete($id);

            ApiResponse::success(
                'Buku berhasil dihapus.'
            );

        } catch (PDOException $e) {

            ApiResponse::error(
                'Buku tidak dapat dihapus karena masih memiliki relasi data.',
                409
            );
        }
    }

    // Validasi data buku
    private function validateBook(array $data): array {

        $idKategori = filter_var(
            $data['id_kategori'] ?? null,
            FILTER_VALIDATE_INT
        );

        $judul = trim($data['judul_buku'] ?? '');

        $stok = filter_var(
            $data['stok_buku'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$idKategori || $idKategori <= 0) {
            ApiResponse::error(
                'ID kategori wajib berupa angka positif.',
                422
            );
        }

        if ($judul === '' || strlen($judul) > 200) {
            ApiResponse::error(
                'Judul buku wajib diisi dan maksimal 200 karakter.',
                422
            );
        }

        if ($stok === false || $stok < 0) {
            ApiResponse::error(
                'Stok buku harus berupa angka nol atau lebih.',
                422
            );
        }

        $tahun = $data['tahun_terbit'] ?? null;

        if ($tahun === '') {
            $tahun = null;
        }

        if ($tahun !== null) {

            $tahun = filter_var($tahun, FILTER_VALIDATE_INT);

            if ($tahun === false || $tahun < 1901 || $tahun > 2155) {
                ApiResponse::error(
                    'Tahun terbit tidak valid.',
                    422
                );
            }
        }

        return [
            'id_kategori' => $idKategori,
            'judul_buku' => $judul,
            'penulis_buku' => trim($data['penulis_buku'] ?? '') ?: null,
            'penerbit_buku' => trim($data['penerbit_buku'] ?? '') ?: null,
            'tahun_terbit' => $tahun,
            'genre_buku' => trim($data['genre_buku'] ?? '') ?: null,
            'stok_buku' => $stok
        ];
    }
}

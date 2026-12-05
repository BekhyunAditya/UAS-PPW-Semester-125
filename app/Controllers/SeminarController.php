<?php

class SeminarController
{
    private SeminarModel $seminarModel;

    public function __construct(SeminarModel $seminarModel)
    {
        $this->seminarModel = $seminarModel;
    }

    public function index(): void
    {
        $search = trim($_GET['q'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $seminars = $this->seminarModel->getAll($search, $status);

        require __DIR__ . '/../Views/seminars/daftar_seminar.php';
    }

    public function detail(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

        if ($id <= 0) {
            http_response_code(400);
            echo "ID seminar tidak valid.";
            return;
        }

        $seminar = $this->seminarModel->findById($id);

        if (!$seminar) {
            http_response_code(404);
            echo "Seminar tidak ditemukan.";
            return;
        }

        require __DIR__ . '/../Views/seminars/detail_seminar.php';
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo "Method tidak diizinkan.";
            return;
        }

        $data = [
            'id_penyelenggara' => (int) ($_POST['id_penyelenggara'] ?? 1),
            'nama_seminar' => trim($_POST['nama_seminar'] ?? ''),
            'deskripsi' => trim($_POST['deskripsi'] ?? ''),
            'tanggal' => trim($_POST['tanggal'] ?? ''),
            'waktu' => trim($_POST['waktu'] ?? ''),
            'lokasi' => trim($_POST['lokasi'] ?? ''),
            'kuota' => (int) ($_POST['kuota'] ?? 0),
            'status' => trim($_POST['status'] ?? 'Aktif'),
        ];

        if ($data['nama_seminar'] === '' || $data['tanggal'] === '' || $data['lokasi'] === '') {
            echo "Nama seminar, tanggal, dan lokasi wajib diisi.";
            return;
        }

        $this->seminarModel->create($data);
        header('Location: index.php?page=kelola_seminar');
        exit;
    }
}
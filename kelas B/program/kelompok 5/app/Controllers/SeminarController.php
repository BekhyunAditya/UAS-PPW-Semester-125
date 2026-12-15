<?php

class SeminarController
{
    private SeminarModel $seminarModel;

    public function __construct(SeminarModel $seminarModel)
    {
        $this->seminarModel = $seminarModel;
    }

    private function getOrganizerId(): int
    {
        if (
            empty($_SESSION['user']) ||
            ($_SESSION['user']['role'] ?? '') !== 'penyelenggara'
        ) {
            header('Location: index.php?page=login');
            exit;
        }

        return (int) ($_SESSION['user']['id_user'] ?? 0);
    }

    public function index(): void
    {
        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $seminars = $this->seminarModel->getAll($search, $status);

        require __DIR__ . '/../Views/seminars/daftar_seminar.php';
    }

    public function detail(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $seminar = $id > 0 ? $this->seminarModel->findById($id) : null;

        require __DIR__ . '/../Views/seminars/detail_seminar.php';
    }

    public function create(): void
    {
        $this->getOrganizerId();
        $seminar = [];
        require __DIR__ . '/../Views/organizers/tambah_seminar.php';
    }

    public function store(): void
    {
        $organizerId = $this->getOrganizerId();

        $this->requireOrganizer();
        $data = $this->buildData('Aktif');
        $error = $this->validate($data);

        if ($error !== '') {
            http_response_code(400);
            echo $error;
            return;
        }

        $this->seminarModel->create($data);
        header('Location: index.php?page=kelola_seminar');
        exit;
    }

    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo "Method tidak diizinkan.";
            return;
        }

        $this->requireOrganizer();
        $id = isset($_POST['id_seminar']) ? (int) $_POST['id_seminar'] : 0;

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

        if ((int) $seminar['id_penyelenggara'] !== (int) $_SESSION['user']['id_user']) {
            http_response_code(403);
            echo "Anda tidak memiliki akses untuk mengubah seminar ini.";
            return;
        }

        $data = $this->buildData($seminar['status'] ?? 'Aktif');
        $error = $this->validate($data);

        if ($error !== '') {
            http_response_code(400);
            echo $error;
            return;
        }

        $this->seminarModel->update($id, $data);
        header('Location: index.php?page=kelola_seminar&updated=1');
        exit;
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo "Method tidak diizinkan.";
            return;
        }

        $this->requireOrganizer();
        $id = isset($_POST['id_seminar']) ? (int) $_POST['id_seminar'] : 0;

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

        if ((int) $seminar['id_penyelenggara'] !== (int) $_SESSION['user']['id_user']) {
            http_response_code(403);
            echo "Anda tidak memiliki akses untuk menghapus seminar ini.";
            return;
        }

        $this->seminarModel->delete($id);
        header('Location: index.php?page=kelola_seminar&deleted=1');
        exit;
    }

    private function requireOrganizer(): void
    {
        if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'penyelenggara') {
            header('Location: index.php?page=login');
            exit;
        }
    }

    private function buildData(string $defaultStatus): array
    {
        $status = trim($_POST['status'] ?? $defaultStatus);
        if (!in_array($status, ['Aktif', 'Selesai'], true)) {
            $status = in_array($defaultStatus, ['Aktif', 'Selesai'], true) ? $defaultStatus : 'Aktif';
        }

        return [
            'id_penyelenggara' => (int) $_SESSION['user']['id_user'],
            'nama_seminar' => trim($_POST['nama_seminar'] ?? ''),
            'deskripsi' => trim($_POST['deskripsi'] ?? ''),
            'tanggal' => trim($_POST['tanggal'] ?? ''),
            'waktu' => trim($_POST['waktu'] ?? ''),
            'lokasi' => trim($_POST['lokasi'] ?? ''),
            'kuota' => max(0, (int) ($_POST['kuota'] ?? 0)),
            'status' => $status,
        ];
    }

    private function validate(array $data): string
    {
        if ($data['nama_seminar'] === '' || $data['tanggal'] === '' || $data['lokasi'] === '') {
            return "Nama seminar, tanggal, dan lokasi wajib diisi.";
        }

        return '';
    }
}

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

        $this->seminarModel->create([
            'id_penyelenggara' => $organizerId,
            'nama_seminar' => trim($_POST['nama_seminar'] ?? ''),
            'deskripsi' => trim($_POST['deskripsi'] ?? ''),
            'tanggal' => trim($_POST['tanggal'] ?? ''),
            'waktu' => trim($_POST['waktu'] ?? ''),
            'lokasi' => trim($_POST['lokasi'] ?? ''),
            'kuota' => (int) ($_POST['kuota'] ?? 0),
            'status' => trim($_POST['status'] ?? 'Aktif'),
        ]);

        header('Location: index.php?page=kelola_seminar');
        exit;
    }

    public function edit(): void
    {
        $organizerId = $this->getOrganizerId();
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

        $seminar = $id > 0 ? $this->seminarModel->findById($id, $organizerId) : null;
        if (!$seminar) {
            header('Location: index.php?page=kelola_seminar');
            exit;
        }

        require __DIR__ . '/../Views/organizers/tambah_seminar.php';
    }

    public function update(): void
    {
        $organizerId = $this->getOrganizerId();
        $id = (int) ($_POST['id_seminar'] ?? ($_GET['id'] ?? 0));

        if ($id > 0) {
            $this->seminarModel->update($id, [
                'nama_seminar' => trim($_POST['nama_seminar'] ?? ''),
                'deskripsi' => trim($_POST['deskripsi'] ?? ''),
                'tanggal' => trim($_POST['tanggal'] ?? ''),
                'waktu' => trim($_POST['waktu'] ?? ''),
                'lokasi' => trim($_POST['lokasi'] ?? ''),
                'kuota' => (int) ($_POST['kuota'] ?? 0),
                'status' => trim($_POST['status'] ?? 'Aktif'),
            ], $organizerId);
        }

        header('Location: index.php?page=kelola_seminar');
        exit;
    }

    public function delete(): void
    {
        $organizerId = $this->getOrganizerId();
        $id = (int) ($_POST['id_seminar'] ?? ($_GET['id'] ?? 0));

        if ($id > 0) {
            $this->seminarModel->delete($id, $organizerId);
        }

        header('Location: index.php?page=kelola_seminar');
        exit;
    }
}
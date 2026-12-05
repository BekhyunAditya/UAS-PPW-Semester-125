<?php

class RegistrationController
{
    private RegistrationModel $registrationModel;
    private SeminarModel $seminarModel;

    public function __construct(RegistrationModel $registrationModel, SeminarModel $seminarModel)
    {
        $this->registrationModel = $registrationModel;
        $this->seminarModel = $seminarModel;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo "Method tidak diizinkan.";
            return;
        }

        if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'peserta') {
            header('Location: index.php?page=login');
            exit;
        }

        $idPeserta = (int) $_SESSION['user']['id_user'];
        $idSeminar = isset($_POST['id_seminar']) ? (int) $_POST['id_seminar'] : 0;

        if ($idSeminar <= 0) {
            echo "Seminar tidak valid.";
            return;
        }

        $seminar = $this->seminarModel->findById($idSeminar);
        if (!$seminar || ($seminar['status'] ?? '') !== 'Aktif') {
            echo "Seminar tidak tersedia atau sudah ditutup.";
            return;
        }

        if ($this->registrationModel->isAlreadyRegistered($idPeserta, $idSeminar)) {
            header('Location: index.php?page=status_saya&already=1');
            exit;
        }

        $terdaftar = $this->registrationModel->countBySeminar($idSeminar);
        if ((int) $seminar['kuota'] > 0 && $terdaftar >= (int) $seminar['kuota']) {
            echo "Kuota seminar sudah penuh.";
            return;
        }

        $regId = $this->registrationModel->create($idPeserta, $idSeminar, 'Menunggu');
        if (!$regId) {
            echo "Gagal menyimpan pendaftaran.";
            return;
        }

        header('Location: index.php?page=status_saya&id=' . $regId . '&success=1');
        exit;
    }

    public function myRegistrations(): void
    {
        if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'peserta') {
            header('Location: index.php?page=login');
            exit;
        }

        $idPeserta = (int) $_SESSION['user']['id_user'];
        $registrations = $this->registrationModel->getByPeserta($idPeserta);
        $selectedRegistration = null;

        if (!empty($_GET['id'])) {
            $idDipilih = (int) $_GET['id'];
            foreach ($registrations as $reg) {
                if ((int) $reg['id_pendaftaran'] === $idDipilih) {
                    $selectedRegistration = $reg;
                    break;
                }
            }
        } elseif (!empty($registrations)) {
            $selectedRegistration = $registrations[0];
        }

        if ($selectedRegistration !== null && count($registrations) > 1) {
            $ordered = [$selectedRegistration];
            foreach ($registrations as $reg) {
                if ((int) $reg['id_pendaftaran'] !== (int) $selectedRegistration['id_pendaftaran']) {
                    $ordered[] = $reg;
                }
            }
            $registrations = $ordered;
        }

        $candidates = [
            __DIR__ . '/../Views/registration/status_formulir.php',
            __DIR__ . '/../Views/registration/status_saya.php',
            __DIR__ . '/../Views/registrations/status_formulir.php',
            __DIR__ . '/../Views/registrations/status_saya.php',
            __DIR__ . '/../Views/seminars/status_formulir.php',
            __DIR__ . '/../Views/seminars/status_saya.php',
        ];

        foreach ($candidates as $viewFile) {
            if (file_exists($viewFile)) {
                require $viewFile;
                return;
            }
        }

        http_response_code(404);
        echo "File view status pendaftaran tidak ditemukan.";
    }

    public function seminarParticipants(): void
    {
        if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'penyelenggara') {
            header('Location: index.php?page=login');
            exit;
        }

        $seminars = $this->seminarModel->getAll();
        $idSeminar = isset($_GET['id_seminar']) && $_GET['id_seminar'] !== ''
            ? (int) $_GET['id_seminar']
            : (!empty($seminars) ? (int) $seminars[0]['id_seminar'] : 0);
        $statusFilter = trim($_GET['status'] ?? '');

        $participants = $idSeminar > 0
            ? $this->registrationModel->getBySeminar($idSeminar, $statusFilter)
            : [];

        $candidates = [
            __DIR__ . '/../Views/organizers/KelolaPendaftaran.php',
            __DIR__ . '/../Views/admin/data_peserta.php',
        ];

        foreach ($candidates as $viewFile) {
            if (file_exists($viewFile)) {
                require $viewFile;
                return;
            }
        }

        http_response_code(404);
        echo "File view kelola pendaftaran tidak ditemukan.";
    }

    public function updateStatus(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo "Method tidak diizinkan.";
            return;
        }

        if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'penyelenggara') {
            header('Location: index.php?page=login');
            exit;
        }

        $idPendaftaran = isset($_POST['id_pendaftaran']) ? (int) $_POST['id_pendaftaran'] : 0;
        $statusRaw = trim($_POST['status_pendaftaran'] ?? '');

        if ($statusRaw === 'Menunggu Verifikasi') {
            $status = 'Menunggu';
        } else {
            $status = $statusRaw;
        }

        $allowedStatus = ['Menunggu', 'Terverifikasi', 'Ditolak'];

        if ($idPendaftaran <= 0 || !in_array($status, $allowedStatus, true)) {
            echo "Data status pendaftaran tidak valid.";
            return;
        }

        $this->registrationModel->updateStatus($idPendaftaran, $status);
        header('Location: index.php?page=kelola_pendaftaran&id=' . $idPendaftaran . '&updated=1');
        exit;
    }
}
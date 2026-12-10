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

        $idUser = (int) $_SESSION['user']['id_user'];

        $seminars = [];
        foreach ($this->seminarModel->getAll() as $seminar) {
            if ((int) $seminar['id_penyelenggara'] === $idUser) {
                $seminars[] = $seminar;
            }
        }

        $requestedSeminarId = isset($_GET['id_seminar']) && $_GET['id_seminar'] !== ''
            ? (int) $_GET['id_seminar']
            : 0;

        $idSeminar = 0;
        if ($requestedSeminarId > 0) {
            foreach ($seminars as $seminar) {
                if ((int) $seminar['id_seminar'] === $requestedSeminarId) {
                    $idSeminar = $requestedSeminarId;
                    break;
                }
            }

            if ($idSeminar === 0) {
                http_response_code(403);
                echo "Anda tidak memiliki akses ke data seminar ini.";
                return;
            }
        } elseif (!empty($seminars)) {
            $idSeminar = (int) $seminars[0]['id_seminar'];
        }

        $statusFilter = trim($_GET['status'] ?? '');
        $allowedStatus = ['Menunggu', 'Terverifikasi', 'Ditolak'];

        if ($statusFilter !== '' && !in_array($statusFilter, $allowedStatus, true)) {
            http_response_code(400);
            echo "Status pendaftaran tidak valid.";
            return;
        }

        $participants = $idSeminar > 0
            ? $this->registrationModel->getBySeminar($idSeminar, $statusFilter)
            : [];

        $candidates = [
            __DIR__ . '/../Views/admin/data_peserta.php',
            __DIR__ . '/../Views/organizers/KelolaPendaftaran.php',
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

        $registration = $this->registrationModel->findById($idPendaftaran);
        if (!$registration) {
            http_response_code(404);
            echo "Pendaftaran tidak ditemukan.";
            return;
        }

        $seminar = $this->seminarModel->findById((int) $registration['id_seminar']);
        if (!$seminar || (int) $seminar['id_penyelenggara'] !== (int) $_SESSION['user']['id_user']) {
            http_response_code(403);
            echo "Anda tidak memiliki akses untuk mengubah status pendaftaran ini.";
            return;
        }

        $this->registrationModel->updateStatus($idPendaftaran, $status);
        header('Location: index.php?page=data_peserta&id_seminar=' . (int) $registration['id_seminar'] . '&updated=1');
        exit;
    }
}
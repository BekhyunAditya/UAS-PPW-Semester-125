<?php
require_once __DIR__ . '/../Models/Peminjaman.php';

class PeminjamanController {
    public function store(): void {
        if (empty($_SESSION['user']['id'])) {
            http_response_code(401); echo 'Silakan login terlebih dahulu.'; return;
        }
        $idBuku = filter_input(INPUT_POST, 'id_buku', FILTER_VALIDATE_INT);
        if (!$idBuku) { http_response_code(422); echo 'ID buku tidak valid.'; return; }

        try {
            $id = (new Peminjaman())->create((int)$_SESSION['user']['id'], $idBuku);
            http_response_code(201);
            echo 'Peminjaman berhasil dibuat. Nomor peminjaman: ' . $id;
        } catch (Throwable $e) {
            http_response_code(400);
            echo htmlspecialchars($e->getMessage());
        }
    }

    public function riwayat(): void {
        if (empty($_SESSION['user']['id'])) {
            http_response_code(401); echo 'Silakan login terlebih dahulu.'; return;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode((new Peminjaman())->byUser((int)$_SESSION['user']['id']));
    }
}

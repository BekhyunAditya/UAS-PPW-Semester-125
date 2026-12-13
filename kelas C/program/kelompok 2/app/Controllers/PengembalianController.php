<?php
require_once __DIR__ . '/../Models/Pengembalian.php';

class PengembalianController {
    private function requireLogin(): int {
        if (empty($_SESSION['user']['id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu.']);
            exit;
        }
        return (int)$_SESSION['user']['id'];
    }

    private function requireStaff(): void {
        $this->requireLogin();
        $role = $_SESSION['user']['role'] ?? 'anggota';
        if (!in_array($role, ['admin', 'petugas'], true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akses khusus petugas atau admin.']);
            exit;
        }
    }

    public function ajukan(): void {
        header('Content-Type: application/json; charset=utf-8');
        $idUser = $this->requireLogin();
        $idDetail = filter_input(INPUT_POST, 'id_detail', FILTER_VALIDATE_INT);
        if (!$idDetail) { http_response_code(422); echo json_encode(['success'=>false,'message'=>'ID detail peminjaman tidak valid.']); return; }
        try {
            $id = (new Pengembalian())->ajukan($idUser, (int)$idDetail);
            http_response_code(201);
            echo json_encode(['success'=>true,'message'=>'Permintaan pengembalian berhasil diajukan. Menunggu konfirmasi petugas.','data'=>['ID_PENGEMBALIAN'=>$id]]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
        }
    }

    public function riwayat(): void {
        header('Content-Type: application/json; charset=utf-8');
        $idUser = $this->requireLogin();
        echo json_encode(['success'=>true,'data'=>(new Pengembalian())->daftarAnggota($idUser)]);
    }

    public function menunggu(): void {
        header('Content-Type: application/json; charset=utf-8');
        $this->requireStaff();
        echo json_encode(['success'=>true,'data'=>(new Pengembalian())->daftarMenunggu()]);
    }

    public function konfirmasi(): void {
        header('Content-Type: application/json; charset=utf-8');
        $this->requireStaff();
        $id = filter_input(INPUT_POST, 'id_pengembalian', FILTER_VALIDATE_INT);
        if (!$id) { http_response_code(422); echo json_encode(['success'=>false,'message'=>'ID pengembalian tidak valid.']); return; }
        try {
            (new Pengembalian())->konfirmasi((int)$id);
            echo json_encode(['success'=>true,'message'=>'Pengembalian berhasil dikonfirmasi dan stok buku telah diperbarui.']);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
        }
    }
}

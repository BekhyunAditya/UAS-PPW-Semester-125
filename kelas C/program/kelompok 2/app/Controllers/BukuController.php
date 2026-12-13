<?php
require_once __DIR__ . '/../Models/Buku.php';

class BukuController {
    public function index(): void {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode((new Buku())->all());
    }

    public function store(): void {
        $required = ['id_kategori','judul_buku','penulis_buku','penerbit_buku','tahun_terbit','genre_buku','stok_buku'];
        foreach ($required as $key) {
            if (!isset($_POST[$key]) || trim((string)$_POST[$key]) === '') {
                http_response_code(422); echo 'Field ' . $key . ' wajib diisi.'; return;
            }
        }
        if (!filter_var($_POST['stok_buku'], FILTER_VALIDATE_INT) || (int)$_POST['stok_buku'] < 0) {
            http_response_code(422); echo 'Stok harus berupa angka nol atau lebih.'; return;
        }
        (new Buku())->create($_POST);
        http_response_code(201); echo 'Buku berhasil ditambahkan.';
    }

    public function update(): void {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id) { http_response_code(422); echo 'ID buku tidak valid.'; return; }
        (new Buku())->update($id, $_POST);
        echo 'Permintaan perubahan buku diproses.';
    }

    public function delete(): void {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id) { http_response_code(422); echo 'ID buku tidak valid.'; return; }
        (new Buku())->delete($id);
        echo 'Permintaan penghapusan buku diproses.';
    }
}

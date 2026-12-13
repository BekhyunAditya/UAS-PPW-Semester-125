
<?php

require_once __DIR__ . '/../Models/Kategori.php';

class ApiKategoriController {

    private $kategori;

    public function __construct() {
        $this->kategori = new Kategori();
    }

    // GET: Mengambil semua kategori
    public function index() {
        $data = $this->kategori->all();

        http_response_code(200);

        echo json_encode([
            'success' => true,
            'message' => 'Data kategori berhasil diambil.',
            'data' => $data
        ]);
    }

    // GET: Mengambil kategori berdasarkan ID
    public function show($id) {
        $data = $this->kategori->find((int) $id);

        if (!$data) {
            http_response_code(404);

            echo json_encode([
                'success' => false,
                'message' => 'Kategori tidak ditemukan.',
                'data' => null
            ]);

            return;
        }

        http_response_code(200);

        echo json_encode([
            'success' => true,
            'message' => 'Detail kategori berhasil diambil.',
            'data' => $data
        ]);
    }
}

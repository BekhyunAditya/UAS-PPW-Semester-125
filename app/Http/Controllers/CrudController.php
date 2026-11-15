<?php
/**
 * Parent Controller khusus operasi CRUD.
 *
 * Menyediakan alur umum untuk menampilkan, menambahkan, melihat,
 * memperbarui, dan menghapus data berdasarkan ID.
 *
 * Controller turunan wajib menentukan konfigurasi dan aturan input
 * sesuai jenis data yang dikelolanya.
 *
 * Menyediakan beberapa method tambahan yang dapat di-override
 * oleh Controller turunan apabila membutuhkan proses khusus.
 *
 * Saat ini penyimpanan masih menggunakan Session sementara.
 * Nantinya perlu disesuaikan dengan Model dan Database yang
 * disepakati oleh anggota tim.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

abstract class CrudController extends Controller
{
    // Setiap child wajib menentukan tempat penyimpanan sementara.
    abstract protected function sessionKey(): string;

    // Setiap child wajib menentukan nama data yang dikelola.
    abstract protected function resourceName(): string;

    // Setiap child wajib menentukan aturan input saat membuat data.
    abstract protected function storeRules(): array;

    // Setiap child wajib menentukan aturan input saat memperbarui data.
    abstract protected function updateRules(): array;


    // Mengambil seluruh data.
    final public function index(Request $request): JsonResponse
    {
        $data = $request->session()->get($this->sessionKey(), []);

        $data = $this->prepareList($data);

        $data = array_map(
            fn($item) => $this->prepareResponseData($item),
            $data
        );

        return response()->json([
            'pesan' => 'Menampilkan daftar ' . $this->resourceName(),
            'data' => $data
        ]);
    }


    // Menambahkan data baru.
    final public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->storeRules());

        $daftarData = $request->session()->get(
            $this->sessionKey(),
            []
        );

        $idBaru = $this->nextId($daftarData);

        $data = $this->prepareStoreData($data, $request);

        $dataBaru = array_merge([
            'id' => $idBaru
        ], $data);

        $daftarData[] = $dataBaru;

        $request->session()->put(
            $this->sessionKey(),
            $daftarData
        );

        return response()->json([
            'pesan' => $this->resourceName() . ' berhasil ditambahkan',
            'data' => $this->prepareResponseData($dataBaru)
        ], 201);
    }


    // Mengambil satu data berdasarkan ID.
    final public function show(
        Request $request,
        string $id
    ): JsonResponse {
        $daftarData = $request->session()->get(
            $this->sessionKey(),
            []
        );

        $index = $this->findIndexById($daftarData, $id);

        if ($index === null) {
            return response()->json([
                'pesan' => $this->resourceName() . ' tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'pesan' => $this->resourceName() . ' ditemukan',
            'data' => $this->prepareResponseData($daftarData[$index])
        ]);
    }


    // Memperbarui data berdasarkan ID.
    final public function update(
        Request $request,
        string $id
    ): JsonResponse {
        $daftarData = $request->session()->get(
            $this->sessionKey(),
            []
        );

        $index = $this->findIndexById($daftarData, $id);

        if ($index === null) {
            return response()->json([
                'pesan' => $this->resourceName() . ' tidak ditemukan'
            ], 404);
        }

        $data = $request->validate($this->updateRules());

        $daftarData[$index] = $this->prepareUpdateData(
            $daftarData[$index],
            $data,
            $request
        );

        $request->session()->put(
            $this->sessionKey(),
            $daftarData
        );

        return response()->json([
            'pesan' => $this->resourceName() . ' berhasil diperbarui',
            'data' => $this->prepareResponseData($daftarData[$index])
        ]);
    }


    // Menghapus data berdasarkan ID.
    final public function destroy(
        Request $request,
        string $id
    ): JsonResponse {
        $daftarData = $request->session()->get(
            $this->sessionKey(),
            []
        );

        $index = $this->findIndexById($daftarData, $id);

        if ($index === null) {
            return response()->json([
                'pesan' => $this->resourceName() . ' tidak ditemukan'
            ], 404);
        }

        $dataDihapus = $daftarData[$index];

        unset($daftarData[$index]);

        $request->session()->put(
            $this->sessionKey(),
            array_values($daftarData)
        );

        return response()->json([
            'pesan' => $this->resourceName() . ' berhasil dihapus',
            'data' => $dataDihapus
        ]);
    }


    // Mengatur data tambahan sebelum disimpan.
    // Child boleh mengubah perilaku ini.
    protected function prepareStoreData(
        array $data,
        Request $request
    ): array {
        return $data;
    }


    // Mengatur data ketika diperbarui.
    // Secara default, data lama digabung dengan perubahan baru.
    protected function prepareUpdateData(
        array $dataLama,
        array $dataBaru,
        Request $request
    ): array {
        return array_merge($dataLama, $dataBaru);
    }


    // Mengatur data yang dikembalikan dalam response.
    protected function prepareResponseData(array $data): array
    {
        return $data;
    }


    // Mengatur urutan daftar data.
    protected function prepareList(array $data): array
    {
        return array_values($data);
    }


    // Membuat ID berikutnya berdasarkan data yang tersedia.
    private function nextId(array $daftarData): int
    {
        $idTerbesar = 0;

        foreach ($daftarData as $data) {
            $idTerbesar = max($idTerbesar, (int) $data['id']);
        }

        return $idTerbesar + 1;
    }


    // Mencari posisi data berdasarkan ID.
    private function findIndexById(
        array $daftarData,
        string $id
    ): int|string|null {
        foreach ($daftarData as $index => $data) {
            if ((string) $data['id'] === $id) {
                return $index;
            }
        }

        return null;
    }
}
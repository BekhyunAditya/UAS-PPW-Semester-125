<?php

/**
 * Parent Controller khusus operasi CRUD.
 *
 * Menyediakan alur umum untuk menampilkan, menambahkan, melihat,
 * memperbarui, dan menghapus data berdasarkan ID.
 * Controller turunan menentukan aturan input dan proses khusus.
 * Penyimpanan saat ini masih menggunakan Session sementara.
 */
namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class CrudController extends Controller
{
    abstract protected function sessionKey(): string;

    abstract protected function resourceName(): string;

    abstract protected function storeRules(): array;

    abstract protected function updateRules(): array;

    final public function index(Request $request): JsonResponse
    {
        $data = $request->session()->get($this->sessionKey(), []);
        $data = is_array($data) ? $data : [];
        $data = $this->prepareList($data);
        $data = array_map(
            fn ($item) => $this->prepareResponseData($item),
            $data
        );

        return response()->json([
            'pesan' => 'Menampilkan daftar ' . $this->resourceName(),
            'data' => $data,
        ]);
    }

    final public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->storeRules());
        $daftarData = $request->session()->get($this->sessionKey(), []);
        $daftarData = is_array($daftarData) ? $daftarData : [];

        $data = $this->prepareStoreData($data, $request);
        $dataBaru = array_merge(['id' => $this->nextId($daftarData)], $data);
        $daftarData[] = $dataBaru;

        $request->session()->put($this->sessionKey(), array_values($daftarData));

        return response()->json([
            'pesan' => $this->resourceName() . ' berhasil ditambahkan',
            'data' => $this->prepareResponseData($dataBaru),
        ], 201);
    }

    final public function show(Request $request, string $id): JsonResponse
    {
        $daftarData = $request->session()->get($this->sessionKey(), []);
        $daftarData = is_array($daftarData) ? $daftarData : [];
        $index = $this->findIndexById($daftarData, $id);

        if ($index === null) {
            return response()->json([
                'pesan' => $this->resourceName() . ' tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'pesan' => $this->resourceName() . ' ditemukan',
            'data' => $this->prepareResponseData($daftarData[$index]),
        ]);
    }

    final public function update(Request $request, string $id): JsonResponse
    {
        $daftarData = $request->session()->get($this->sessionKey(), []);
        $daftarData = is_array($daftarData) ? $daftarData : [];
        $index = $this->findIndexById($daftarData, $id);

        if ($index === null) {
            return response()->json([
                'pesan' => $this->resourceName() . ' tidak ditemukan',
            ], 404);
        }

        $data = $request->validate($this->updateRules());
        $daftarData[$index] = $this->prepareUpdateData(
            $daftarData[$index],
            $data,
            $request
        );

        $request->session()->put($this->sessionKey(), array_values($daftarData));

        return response()->json([
            'pesan' => $this->resourceName() . ' berhasil diperbarui',
            'data' => $this->prepareResponseData($daftarData[$index]),
        ]);
    }

    final public function destroy(Request $request, string $id): JsonResponse
    {
        $daftarData = $request->session()->get($this->sessionKey(), []);
        $daftarData = is_array($daftarData) ? $daftarData : [];
        $index = $this->findIndexById($daftarData, $id);

        if ($index === null) {
            return response()->json([
                'pesan' => $this->resourceName() . ' tidak ditemukan',
            ], 404);
        }

        $dataDihapus = $daftarData[$index];
        $this->beforeDestroy($dataDihapus, $request);

        unset($daftarData[$index]);
        $request->session()->put($this->sessionKey(), array_values($daftarData));

        return response()->json([
            'pesan' => $this->resourceName() . ' berhasil dihapus',
            'data' => $dataDihapus,
        ]);
    }

    protected function prepareStoreData(array $data, Request $request): array
    {
        return $data;
    }

    protected function prepareUpdateData(
        array $dataLama,
        array $dataBaru,
        Request $request
    ): array {
        return array_merge($dataLama, $dataBaru);
    }

    /** Hook sebelum data dihapus; child dapat menjaga konsistensi data terkait. */
    protected function beforeDestroy(array $data, Request $request): void
    {
    }

    protected function prepareResponseData(array $data): array
    {
        return $data;
    }

    protected function prepareList(array $data): array
    {
        return array_values($data);
    }

    private function nextId(array $daftarData): int
    {
        $idTerbesar = 0;
        foreach ($daftarData as $data) {
            $idTerbesar = max($idTerbesar, (int) ($data['id'] ?? 0));
        }

        return $idTerbesar + 1;
    }

    private function findIndexById(array $daftarData, string $id): int|string|null
    {
        foreach ($daftarData as $index => $data) {
            if ((string) ($data['id'] ?? '') === $id) {
                return $index;
            }
        }

        return null;
    }
}

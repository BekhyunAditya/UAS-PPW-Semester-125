<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KritikSaran;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AduanController extends Controller
{
    private const KATEGORI = ['KRITIK', 'SARAN', 'MASUKAN', 'LAINNYA'];

    // Status publik API dipetakan ke enum pada tabel lama.
    private const STATUS_DB = [
        'masuk' => 'BARU',
        'diproses' => 'DIBACA',
        'selesai' => 'SELESAI',
    ];

    public function store(Request $request): JsonResponse
    {
        $this->normalisasiKategori($request);
        $data = $request->validate([
            'kategori' => ['required', 'string', Rule::in(self::KATEGORI)],
            'pesan' => ['required', 'string', 'max:1000'],
            'nama' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:191'],
            'subjek' => ['nullable', 'string', 'max:150'],
        ]);

        $aduan = KritikSaran::create($data + ['status' => self::STATUS_DB['masuk']]);

        return $this->successResponse($this->formatAduan($aduan), 'Aduan berhasil dikirim.', 201);
    }

    public function index(Request $request): JsonResponse
    {
        $auth = $this->penanggap($request);

        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $this->normalisasiKategori($request);
        $filter = $request->validate([
            'status' => ['sometimes', 'required', 'string', Rule::in(array_keys(self::STATUS_DB))],
            'kategori' => ['sometimes', 'required', 'string', Rule::in(self::KATEGORI)],
        ]);

        $query = KritikSaran::query();

        if (isset($filter['status'])) {
            $query->where('status', self::STATUS_DB[$filter['status']]);
        }

        if (isset($filter['kategori'])) {
            $query->where('kategori', $filter['kategori']);
        }

        $aduan = $query->latest()->orderByDesc('id_kritik_saran')->get()->map($this->formatAduan(...));

        return $this->successResponse($aduan, 'Daftar aduan berhasil diambil.');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $auth = $this->penanggap($request);

        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $aduan = KritikSaran::findOrFail($id);

        return $this->successResponse($this->formatAduan($aduan), 'Detail aduan berhasil diambil.');
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $penanggap = $this->penanggap($request);

        if ($penanggap instanceof JsonResponse) {
            return $penanggap;
        }

        $aduan = KritikSaran::findOrFail($id);
        $data = $request->validate([
            'status' => ['sometimes', 'required', 'string', Rule::in(array_keys(self::STATUS_DB))],
            'tanggapan' => ['sometimes', 'required', 'string'],
        ]);

        if (isset($data['status'])) {
            $data['status'] = self::STATUS_DB[$data['status']];
        }

        if (isset($data['tanggapan'])) {
            if (strlen($data['tanggapan']) > 65535) {
                throw ValidationException::withMessages(['tanggapan' => 'Tanggapan melebihi kapasitas kolom teks.']);
            }

            // Catat siapa yang menulis tanggapan dan kapan.
            $data['ditanggapi_oleh'] = $penanggap->id;
            $data['ditanggapi_pada'] = now();
        }

        $aduan->update($data);

        return $this->successResponse($this->formatAduan($aduan), 'Aduan berhasil diperbarui.');
    }

    private function penanggap(Request $request): User|JsonResponse
    {
        $user = $request->user('sanctum');

        if ($user === null) {
            return $this->errorResponse('Tidak terautentikasi. Silakan login terlebih dahulu.', 401);
        }

        if (! in_array($user->role, ['SEKRETARIS', 'ADMIN'], true)) {
            return $this->errorResponse('Akses ditolak.', 403);
        }

        return $user;
    }

    private function normalisasiKategori(Request $request): void
    {
        $kategori = $request->input('kategori');

        if (is_string($kategori)) {
            $request->merge(['kategori' => strtoupper($kategori)]);
        }
    }

    private function formatAduan(KritikSaran $aduan): array
    {
        return [
            ...$aduan->toArray(),
            'status' => array_search($aduan->status, self::STATUS_DB, true),
        ];
    }
}

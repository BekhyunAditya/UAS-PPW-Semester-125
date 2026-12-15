<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kas;
use App\Models\KategoriKas;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KasController extends Controller
{
    /**
     * Ambil user yang sedang login (atau fallback header X-Demo-Role saat local testing
     * sebelum fitur login Sanctum dari Dev A digabung).
     */
    private function resolveUser(Request $request): ?User
    {
        if ($request->user()) {
            return $request->user();
        }

        if (app()->environment('local') && $request->hasHeader('X-Demo-Role')) {
            $role = strtoupper($request->header('X-Demo-Role'));
            return User::where('role', $role)->first();
        }

        return null;
    }

    private function authorizeRole(Request $request, array $allowedRoles): User|JsonResponse
    {
        $user = $this->resolveUser($request);

        if (! $user) {
            return $this->errorResponse('Tidak terautentikasi. Silakan login terlebih dahulu.', 401);
        }

        if (! in_array(strtoupper((string) $user->role), $allowedRoles, true)) {
            return $this->errorResponse('Anda tidak memiliki hak akses untuk tindakan ini.', 403);
        }

        return $user;
    }

    /**
     * M6-04: GET /api/kas (Daftar transaksi + ringkasan saldo)
     */
    public function index(Request $request): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'STAFF', 'SEKRETARIS', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $request->validate([
            'bulan'       => ['nullable', 'date_format:Y-m'],
            'jenis'       => ['nullable', 'in:MASUK,KELUAR,masuk,keluar'],
            'id_kategori' => ['nullable', 'integer', 'exists:kategori_kas,id_kategori'],
            'kategori'    => ['nullable', 'string'],
        ]);

        $query = Kas::with(['kategori:id_kategori,nama_kategori,jenis', 'pencatat:id,name']);

        if ($request->filled('bulan')) {
            [$tahun, $bulan] = explode('-', $request->bulan);
            $query->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
        }

        if ($request->filled('jenis')) {
            $query->where('jenis', strtoupper($request->jenis));
        }

        if ($request->filled('id_kategori')) {
            $query->where('id_kategori', $request->id_kategori);
        } elseif ($request->filled('kategori')) {
            $query->whereHas('kategori', function ($q) use ($request) {
                $q->where('nama_kategori', $request->kategori);
            });
        }

        $totalMasuk  = (float) (clone $query)->where('jenis', 'MASUK')->sum('jumlah');
        $totalKeluar = (float) (clone $query)->where('jenis', 'KELUAR')->sum('jumlah');
        $saldo       = $totalMasuk - $totalKeluar;

        $transaksi = $query->orderByDesc('tanggal')->orderByDesc('id_kas')->get();

        return $this->successResponse([
            'ringkasan' => [
                'total_masuk'  => $totalMasuk,
                'total_keluar' => $totalKeluar,
                'saldo'        => $saldo,
            ],
            'transaksi' => $transaksi,
        ], 'Daftar transaksi kas berhasil diambil.');
    }

    /**
     * M6-01: POST /api/kas (Catat transaksi baru - khusus BENDAHARA)
     */
    public function store(Request $request): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $validated = $request->validate([
            'tanggal'     => ['required', 'date_format:Y-m-d'],
            'keterangan'  => ['required', 'string', 'max:255'],
            'jenis'       => ['required', 'in:MASUK,KELUAR,masuk,keluar'],
            'jumlah'      => ['required', 'integer', 'min:1'],
            'id_kategori' => ['required_without:kategori', 'integer', 'exists:kategori_kas,id_kategori'],
            'kategori'    => ['required_without:id_kategori', 'string', 'exists:kategori_kas,nama_kategori'],
        ]);

        $jenis = strtoupper($validated['jenis']);
        $kategori = isset($validated['id_kategori'])
            ? KategoriKas::findOrFail($validated['id_kategori'])
            : KategoriKas::where('nama_kategori', $validated['kategori'])->firstOrFail();

        if ($kategori->jenis !== null && strtoupper($kategori->jenis) !== $jenis) {
            return $this->errorResponse(
                "Kategori '{$kategori->nama_kategori}' hanya berlaku untuk jenis {$kategori->jenis}.",
                422,
                ['id_kategori' => ["Jenis transaksi tidak sesuai dengan kategori {$kategori->nama_kategori}."]]
            );
        }

        $kas = Kas::create([
            'dicatat_oleh' => $auth->id,
            'tanggal'      => $validated['tanggal'],
            'jenis'        => $jenis,
            'keterangan'   => $validated['keterangan'],
            'jumlah'       => $validated['jumlah'],
            'id_kategori'  => $kategori->id_kategori,
        ]);

        $kas->load(['kategori:id_kategori,nama_kategori,jenis', 'pencatat:id,name']);

        return $this->successResponse($kas, 'Transaksi kas berhasil dicatat.', 201);
    }

    /**
     * M6-05: GET /api/kas/{id} (Detail satu transaksi)
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'STAFF', 'SEKRETARIS', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $kas = Kas::with(['kategori:id_kategori,nama_kategori,jenis', 'pencatat:id,name'])->find($id);

        if (! $kas) {
            return $this->errorResponse('Transaksi kas tidak ditemukan.', 404);
        }

        return $this->successResponse($kas, 'Detail transaksi kas berhasil diambil.');
    }

    /**
     * M6-02: PATCH /api/kas/{id} (Ubah transaksi - khusus BENDAHARA)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $kas = Kas::find($id);
        if (! $kas) {
            return $this->errorResponse('Transaksi kas tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'tanggal'     => ['sometimes', 'date_format:Y-m-d'],
            'keterangan'  => ['sometimes', 'string', 'max:255'],
            'jenis'       => ['sometimes', 'in:MASUK,KELUAR,masuk,keluar'],
            'jumlah'      => ['sometimes', 'integer', 'min:1'],
            'id_kategori' => ['sometimes', 'integer', 'exists:kategori_kas,id_kategori'],
            'kategori'    => ['sometimes', 'string', 'exists:kategori_kas,nama_kategori'],
        ]);

        $jenisBaru = isset($validated['jenis']) ? strtoupper($validated['jenis']) : $kas->jenis;

        if (isset($validated['id_kategori'])) {
            $kategori = KategoriKas::findOrFail($validated['id_kategori']);
        } elseif (isset($validated['kategori'])) {
            $kategori = KategoriKas::where('nama_kategori', $validated['kategori'])->firstOrFail();
        } else {
            $kategori = KategoriKas::find($kas->id_kategori);
        }

        if ($kategori && $kategori->jenis !== null && strtoupper($kategori->jenis) !== $jenisBaru) {
            return $this->errorResponse(
                "Kategori '{$kategori->nama_kategori}' hanya berlaku untuk jenis {$kategori->jenis}.",
                422,
                ['id_kategori' => ["Jenis transaksi tidak sesuai dengan kategori {$kategori->nama_kategori}."]]
            );
        }

        $kas->update([
            'tanggal'     => $validated['tanggal'] ?? $kas->tanggal->format('Y-m-d'),
            'keterangan'  => $validated['keterangan'] ?? $kas->keterangan,
            'jenis'       => $jenisBaru,
            'jumlah'      => $validated['jumlah'] ?? $kas->jumlah,
            'id_kategori' => $kategori ? $kategori->id_kategori : $kas->id_kategori,
        ]);

        $kas->load(['kategori:id_kategori,nama_kategori,jenis', 'pencatat:id,name']);

        return $this->successResponse($kas, 'Transaksi kas berhasil diperbarui.');
    }

    /**
     * M6-03: DELETE /api/kas/{id} (Hapus transaksi - khusus BENDAHARA)
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $kas = Kas::find($id);
        if (! $kas) {
            return $this->errorResponse('Transaksi kas tidak ditemukan.', 404);
        }

        $kas->delete();

        return $this->successResponse(null, 'Transaksi kas berhasil dihapus.');
    }

    /**
     * Daftar kategori kas untuk dropdown frontend (M6-12)
     */
    public function kategori(Request $request): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'STAFF', 'SEKRETARIS', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        return $this->successResponse(
            KategoriKas::orderBy('id_kategori')->get(),
            'Daftar kategori kas berhasil diambil.'
        );
    }

    public function storeKategori(Request $request): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:80', 'unique:kategori_kas,nama_kategori'],
            'jenis' => ['nullable', 'in:MASUK,KELUAR'],
        ]);

        return $this->successResponse(KategoriKas::create($validated), 'Kategori kas berhasil ditambahkan.', 201);
    }

    public function updateKategori(Request $request, int $id): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $kategori = KategoriKas::find($id);
        if (! $kategori) {
            return $this->errorResponse('Kategori kas tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'nama_kategori' => ['sometimes', 'required', 'string', 'max:80', Rule::unique('kategori_kas')->ignore($kategori)],
            'jenis' => ['sometimes', 'nullable', 'in:MASUK,KELUAR'],
        ]);

        if (isset($validated['jenis']) && $kategori->kas()->where('jenis', '!=', $validated['jenis'])->exists()) {
            return $this->errorResponse('Jenis kategori tidak sesuai dengan transaksi yang sudah tercatat.', 409);
        }

        $kategori->update($validated);

        return $this->successResponse($kategori, 'Kategori kas berhasil diperbarui.');
    }

    public function destroyKategori(Request $request, int $id): JsonResponse
    {
        $auth = $this->authorizeRole($request, ['BENDAHARA', 'ADMIN']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $kategori = KategoriKas::find($id);
        if (! $kategori) {
            return $this->errorResponse('Kategori kas tidak ditemukan.', 404);
        }
        if ($kategori->kas()->exists()) {
            return $this->errorResponse('Kategori masih digunakan oleh transaksi kas.', 409);
        }

        $kategori->delete();

        return $this->successResponse(null, 'Kategori kas berhasil dihapus.');
    }
}

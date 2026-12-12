<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuRequest;
use App\Models\Menu;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * MenuApiController (Layer Controller - REST API Katalog & CRUD Menu).
 *
 * - GET    /api/menus      : Publik, mendukung filter ?kategori=...&q=...&tersedia=1
 * - POST   /api/menus      : Khusus Admin (middleware role:admin)
 * - PUT    /api/menus/{id} : Khusus Admin (middleware role:admin)
 * - DELETE /api/menus/{id} : Khusus Admin (middleware role:admin)
 */
class MenuApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/menus (Publik)
     * Mengambil daftar katalog menu dengan dukungan filter kategori & pencarian real-time.
     */
    public function index(Request $request): JsonResponse
    {
        $kategori = $request->query('kategori');
        $keyword = $request->query('q');
        $hanyaTersedia = $request->boolean('tersedia');

        $menus = Menu::query()
            ->kategori($kategori)
            ->search($keyword)
            ->when($hanyaTersedia, fn ($query) => $query->tersedia())
            ->orderBy('kategori')
            ->orderBy('nama_menu')
            ->get();

        return $this->successResponse([
            'total' => $menus->count(),
            'filters' => [
                'kategori' => $kategori ?: 'Semua',
                'q' => $keyword ?: '',
                'tersedia' => $hanyaTersedia,
            ],
            'menus' => $menus,
        ], 'Daftar menu berhasil diambil.', Response::HTTP_OK);
    }

    /**
     * POST /api/menus (Khusus Admin)
     * Menambahkan menu baru ke katalog kantin.
     */
    public function store(StoreMenuRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $menu = Menu::create([
            'nama_menu' => $validated['nama_menu'],
            'kategori' => $validated['kategori'],
            'deskripsi' => $validated['deskripsi'],
            'harga' => (int) $validated['harga'],
            'rating' => $validated['rating'] ?? 4.8,
            'gambar' => $validated['gambar'] ?? null,
            'is_tersedia' => array_key_exists('is_tersedia', $validated)
                ? (bool) $validated['is_tersedia']
                : true,
        ]);

        return $this->successResponse(
            $menu,
            'Menu baru berhasil ditambahkan.',
            Response::HTTP_CREATED
        );
    }

    /**
     * PUT /api/menus/{id} (Khusus Admin)
     * Memperbarui detail, harga, atau status ketersediaan menu.
     */
    public function update(StoreMenuRequest $request, int $id): JsonResponse
    {
        $menu = Menu::find($id);

        if (! $menu) {
            return $this->errorResponse(
                "Menu dengan ID {$id} tidak ditemukan.",
                Response::HTTP_NOT_FOUND
            );
        }

        $validated = $request->validated();
        // PATCH/PUT parsial tidak boleh menghapus atau mengubah field yang tidak dikirim.
        $menu->fill($validated)->save();

        return $this->successResponse(
            $menu->fresh(),
            'Data menu berhasil diperbarui.',
            Response::HTTP_OK
        );
    }

    /**
     * DELETE /api/menus/{id} (Khusus Admin)
     * Menghapus menu dari katalog. Jika menu sudah pernah dipesan, tolak dengan 409 Conflict
     * agar riwayat transaksi (order_items) tetap terjaga utuh.
     */
    public function destroy(int $id): JsonResponse
    {
        $menu = Menu::find($id);

        if (! $menu) {
            return $this->errorResponse(
                "Menu dengan ID {$id} tidak ditemukan.",
                Response::HTTP_NOT_FOUND
            );
        }

        if ($menu->orderItems()->exists()) {
            return $this->errorResponse(
                "Menu \"{$menu->nama_menu}\" tidak dapat dihapus karena sudah tercatat pada riwayat pesanan. "
                .'Nonaktifkan menu dengan mengubah is_tersedia menjadi false.',
                Response::HTTP_CONFLICT
            );
        }

        $namaMenu = $menu->nama_menu;
        $menu->delete();

        return $this->successResponse(
            ['deleted_id' => $id],
            "Menu \"{$namaMenu}\" berhasil dihapus.",
            Response::HTTP_OK
        );
    }
}

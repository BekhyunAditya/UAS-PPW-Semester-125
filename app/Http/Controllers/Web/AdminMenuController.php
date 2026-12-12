<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuRequest;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * AdminMenuController (Layer Controller - CRUD Kelola Menu Dapur).
 *
 * Memungkinkan Admin/Dapur menambah menu, mengubah detail/harga/ketersediaan,
 * toggle cepat status tersedia, dan menghapus menu dengan proteksi riwayat order.
 */
class AdminMenuController extends Controller
{
    /**
     * GET /admin/menus - Menampilkan daftar seluruh menu & statistik katalog.
     */
    public function index(Request $request): View
    {
        $kategori = $request->query('kategori', 'Semua');
        $keyword = $request->query('q', '');

        $menus = Menu::query()
            ->kategori($kategori)
            ->search($keyword)
            ->orderBy('kategori')
            ->orderBy('nama_menu')
            ->get();

        $allMenus = Menu::all();

        return view('admin.menus', [
            'menus' => $menus,
            'kategoriList' => Menu::KATEGORI_LIST,
            'selectedKategori' => $kategori,
            'keyword' => $keyword,
            'stats' => [
                'total' => $allMenus->count(),
                'tersedia' => $allMenus->where('is_tersedia', true)->count(),
                'habis' => $allMenus->where('is_tersedia', false)->count(),
            ],
        ]);
    }

    /**
     * POST /admin/menus - Menyimpan menu baru hasil validasi StoreMenuRequest.
     */
    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $menu = Menu::create([
            'nama_menu' => $validated['nama_menu'],
            'kategori' => $validated['kategori'],
            'deskripsi' => $validated['deskripsi'],
            'harga' => (int) $validated['harga'],
            'rating' => $validated['rating'] ?? 4.8,
            'gambar' => ($validated['gambar'] ?? null) ?: null,
            'is_tersedia' => $request->boolean('is_tersedia', true),
        ]);

        return redirect()
            ->route('admin.menus.index')
            ->with('success', "Menu \"{$menu->nama_menu}\" berhasil ditambahkan.");
    }

    /**
     * PUT /admin/menus/{menu} - Memperbarui data, harga, atau ketersediaan menu.
     */
    public function update(StoreMenuRequest $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validated();

        $menu->update([
            'nama_menu' => $validated['nama_menu'] ?? $menu->nama_menu,
            'kategori' => $validated['kategori'] ?? $menu->kategori,
            'deskripsi' => $validated['deskripsi'] ?? $menu->deskripsi,
            'harga' => isset($validated['harga']) ? (int) $validated['harga'] : $menu->harga,
            'rating' => $validated['rating'] ?? $menu->rating,
            'gambar' => array_key_exists('gambar', $validated) ? ($validated['gambar'] ?: null) : $menu->gambar,
            'is_tersedia' => array_key_exists('is_tersedia', $validated)
                ? (bool) $validated['is_tersedia']
                : $menu->is_tersedia,
        ]);

        return redirect()
            ->route('admin.menus.index')
            ->with('success', "Menu \"{$menu->nama_menu}\" berhasil diperbarui.");
    }

    /**
     * PATCH /admin/menus/{menu}/toggle - Toggle cepat status tersedia / habis.
     */
    public function toggleAvailability(Menu $menu): RedirectResponse
    {
        $menu->update(['is_tersedia' => ! $menu->is_tersedia]);

        $statusLabel = $menu->is_tersedia ? 'Tersedia' : 'Habis / Nonaktif';

        return back()->with('success', "Status \"{$menu->nama_menu}\" diubah menjadi {$statusLabel}.");
    }

    /**
     * DELETE /admin/menus/{menu} - Menghapus menu (ditolak jika sudah tercatat di riwayat pesanan).
     */
    public function destroy(Menu $menu): RedirectResponse
    {
        if ($menu->orderItems()->exists()) {
            return back()->with(
                'error',
                "Menu \"{$menu->nama_menu}\" tidak dapat dihapus karena sudah ada di riwayat transaksi. "
                .'Gunakan tombol status Habis/Nonaktif agar tidak muncul untuk dipesan.'
            );
        }

        $nama = $menu->nama_menu;
        $menu->delete();

        return redirect()
            ->route('admin.menus.index')
            ->with('success', "Menu \"{$nama}\" berhasil dihapus.");
    }
}

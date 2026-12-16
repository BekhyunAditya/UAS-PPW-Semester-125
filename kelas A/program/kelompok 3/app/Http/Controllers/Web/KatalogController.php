<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * KatalogController (Layer Controller - Halaman Katalog Utama Pembeli).
 *
 * Menyediakan data katalog menu, daftar kategori, pilihan pickup time resmi,
 * serta jumlah antrean aktif pengguna (jika login sebagai pembeli).
 */
class KatalogController extends Controller
{
    /**
     * GET / - Menampilkan halaman katalog menu & keranjang responsif.
     */
    public function index(Request $request): View
    {
        $menus = Menu::query()
            ->orderByDesc('is_tersedia')
            ->orderBy('kategori')
            ->orderBy('nama_menu')
            ->get();

        $activeOrderCount = 0;
        if ($request->user()?->isPembeli()) {
            $activeOrderCount = Order::query()
                ->where('user_id', $request->user()->id)
                ->whereIn('status', [
                    Order::STATUS_DITERIMA,
                    Order::STATUS_DISIAPKAN,
                    Order::STATUS_SIAP_DIAMBIL,
                ])
                ->count();
        }

        return view('pembeli.katalog', [
            'menus' => $menus,
            'kategoriList' => ['Semua', ...Menu::KATEGORI_LIST],
            'pickupTimes' => Order::PICKUP_TIMES,
            'activeOrderCount' => $activeOrderCount,
        ]);
    }
}

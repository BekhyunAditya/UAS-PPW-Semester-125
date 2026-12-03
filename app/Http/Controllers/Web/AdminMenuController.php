<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuRequest;
use App\Models\Menu;
use Illuminate\Http\Request;

/**
 * Stub Controller untuk CRUD Kelola Menu Admin/Dapur (diimplementasikan penuh pada Fase 4).
 */
class AdminMenuController extends Controller
{
    public function index(Request $request)
    {
        abort(501, 'Halaman Kelola Menu Admin belum diimplementasikan (Fase 4).');
    }

    public function store(StoreMenuRequest $request)
    {
        abort(501, 'Tambah Menu Admin belum diimplementasikan (Fase 4).');
    }

    public function update(StoreMenuRequest $request, Menu $menu)
    {
        abort(501, 'Edit Menu Admin belum diimplementasikan (Fase 4).');
    }

    public function toggleAvailability(Menu $menu)
    {
        abort(501, 'Toggle Ketersediaan Menu belum diimplementasikan (Fase 4).');
    }

    public function destroy(Menu $menu)
    {
        abort(501, 'Hapus Menu Admin belum diimplementasikan (Fase 4).');
    }
}

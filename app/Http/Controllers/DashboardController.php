<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct( private DashboardService $dashboardService ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $penggunaLogin = $this->penggunaSaatIni($request);
        $userId = is_array($penggunaLogin) ? ($penggunaLogin['id'] ?? null) : null;

        if (!is_scalar($userId) || !is_numeric($userId)) {
            return redirect()->route('login')->with('error', 'Kamu harus login terlebih dahulu.');
        }

        $dataDashboard = $this->dashboardService->ringkasan((int) $userId);

        return view('dashboard', array_merge( $dataDashboard, ['pengguna' => $penggunaLogin] ));
    }
}
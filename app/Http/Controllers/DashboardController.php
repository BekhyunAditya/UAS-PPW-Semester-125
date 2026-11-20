<?php

namespace App\Http\Controllers;

use App\Http\Requests\FilterTugasRequest;
use App\Services\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct( private DashboardService $dashboardService ) {}

    public function index(FilterTugasRequest $request): View|RedirectResponse
    {
        $penggunaLogin = $this->penggunaSaatIni($request);
        $userId = is_array($penggunaLogin) ? ($penggunaLogin['id'] ?? null) : null;

        if (!is_scalar($userId) || !is_numeric($userId)) {
            return redirect()->route('login')->with('error', 'Kamu harus login terlebih dahulu.');
        }

        $filter = $request->validated();
        $dataDashboard = $this->dashboardService->ringkasan((int) $userId, $filter);

        return view('dashboard', array_merge( $dataDashboard, ['pengguna' => $penggunaLogin, 'filterTugas' => $filter,] ));
    }
}
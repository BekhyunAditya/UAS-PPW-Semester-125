<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminTransactionController extends Controller
{
    private function checkAdmin()
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Akses khusus Admin.');
        }
    }

    public function index()
    {
        $this->checkAdmin();
        $stats = [
            'totalUsers' => User::count(),
            'premiumUsers' => User::where('role', 'member_premium')->count(),
            'revenue' => Transaction::where('status', 'approved')->sum('amount'),
        ];

        $transactions = Transaction::with(['user', 'plan'])
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->orderByDesc('created_at')
            ->get();

        return view('admin.transactions', compact('stats', 'transactions'));
    }

    public function approve($id)
    {
        $this->checkAdmin();
        $trx = Transaction::with(['user', 'plan'])->findOrFail($id);

        if ($trx->status === 'pending') {
            $trx->update([
                'status' => 'approved',
                'verified_by' => Auth::id(),
            ]);

            DB::table('users')
                ->where('id', $trx->user_id)
                ->update([
                    'role' => 'member_premium',
                    'premium_expired_at' => DB::raw("DATE_ADD(NOW(), INTERVAL {$trx->plan->duration_days} DAY)"),
                ]);
        }

        return redirect()->route('admin.transactions')->with('success', 'Transaksi disetujui & akun di-upgrade ke VIP.');
    }

    public function reject($id)
    {
        $this->checkAdmin();
        $trx = Transaction::findOrFail($id);

        if ($trx->status === 'pending') {
            $trx->update([
                'status' => 'rejected',
                'verified_by' => Auth::id(),
                'rejection_note' => 'Bukti transfer tidak valid',
            ]);
        }

        return redirect()->route('admin.transactions')->with('success', 'Transaksi ditolak.');
    }
}
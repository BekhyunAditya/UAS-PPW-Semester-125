<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Recipe;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminTransactionController extends Controller
{
    public function index()
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return redirect()->route('home')->withErrors(['email' => 'Akses ditolak. Khusus Admin.']);
        }

        $transactions = Transaction::with(['user', 'plan'])
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->get();

        $totalUsers = User::count();
        $activePremium = User::where('role', 'member_premium')
            ->where('premium_expired_at', '>', now())
            ->count();

        $revenueQuery = Transaction::where('transactions.status', 'approved');
        $dateCol = collect(['verified_at', 'updated_at', 'created_at'])
            ->first(fn($col) => Schema::hasColumn('transactions', $col));

        if ($dateCol) {
            $revenueQuery->whereMonth("transactions.{$dateCol}", now()->month)
                         ->whereYear("transactions.{$dateCol}", now()->year);
        }

        if (Schema::hasColumn('transactions', 'amount')) {
            $monthlyRevenue = $revenueQuery->sum('transactions.amount');
        } else {
            $monthlyRevenue = $revenueQuery
                ->join('plans', 'transactions.plan_id', '=', 'plans.id')
                ->sum('plans.price');
        }

        $authorCol = Schema::hasColumn('recipes', 'author_id') ? 'author_id' : 'user_id';
        $recipeCounts = Recipe::selectRaw("{$authorCol} as uid, COUNT(*) as total")
            ->groupBy('uid')
            ->pluck('total', 'uid');

        $users = User::orderBy('id')->get()->map(function ($u) use ($recipeCounts) {
            $u->recipes_count = $recipeCounts[$u->id] ?? 0;
            return $u;
        });

        $allRecipes = Recipe::with(['category', 'author'])
            ->orderByDesc('id')
            ->get();

        $categories = Category::withCount('recipes')->orderBy('id')->get();

        return view('admin.transactions', compact(
            'transactions',
            'totalUsers',
            'activePremium',
            'monthlyRevenue',
            'users',
            'allRecipes',
            'categories'
        ));
    }

    public function storeCategory(Request $request)
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return redirect()->route('home');
        }

        $request->validate([
            'name' => 'required|string|max:80|unique:categories,name',
        ]);

        $data = ['name' => trim($request->name)];
        if (Schema::hasColumn('categories', 'slug')) {
            $data['slug'] = Str::slug($request->name);
        }

        Category::create($data);

        return back()->with('success', 'Kategori "' . $request->name . '" berhasil ditambahkan!');
    }

    public function destroyCategory($id)
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return redirect()->route('home');
        }

        $category = Category::withCount('recipes')->findOrFail($id);
        if ($category->recipes_count > 0) {
            return back()->with('success', 'Kategori "' . $category->name . '" tidak bisa dihapus karena masih dipakai oleh ' . $category->recipes_count . ' resep.');
        }

        $name = $category->name;
        $category->delete();

        return back()->with('success', 'Kategori "' . $name . '" berhasil dihapus.');
    }

    public function approve($id)
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return redirect()->route('home');
        }

        $trx = Transaction::with(['user', 'plan'])->findOrFail($id);
        $updateData = ['status' => 'approved'];
        if (Schema::hasColumn('transactions', 'verified_at')) {
            $updateData['verified_at'] = now();
        }
        $trx->update($updateData);

        $expiredAt = Carbon::now()->addDays($trx->plan->duration_days);
        $trx->user->update([
            'role' => 'member_premium',
            'premium_expired_at' => $expiredAt,
        ]);

        return back()->with('success', 'Transaksi #' . $trx->id . ' disetujui. Akun ' . $trx->user->name . ' aktif VIP.');
    }

    public function reject($id)
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return redirect()->route('home');
        }

        $trx = Transaction::findOrFail($id);
        $updateData = ['status' => 'rejected'];
        if (Schema::hasColumn('transactions', 'verified_at')) {
            $updateData['verified_at'] = now();
        }
        $trx->update($updateData);

        return back()->with('success', 'Transaksi #' . $trx->id . ' ditolak.');
    }
}
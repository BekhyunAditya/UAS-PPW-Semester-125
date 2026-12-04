<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * AuthWebController (Layer Controller - Web Session Auth).
 *
 * Menangani halaman Login, Register (khusus Pembeli), dan Logout menggunakan
 * Laravel Session Authentication dengan regenerasi sesi untuk keamanan CSRF/Session Fixation.
 */
class AuthWebController extends Controller
{
    /**
     * Menampilkan form login untuk Pembeli maupun Admin/Dapur.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Memproses login berbasis Session Auth dan mengarahkan sesuai role user.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password yang Anda masukkan salah.'])
                ->onlyInput('email');
        }

        // Regenerasi session ID untuk mencegah serangan Session Fixation
        $request->session()->regenerate();

        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()
                ->intended(route('admin.dashboard'))
                ->with('success', "Selamat datang kembali, {$user->nama}!");
        }

        return redirect()
            ->intended(route('home'))
            ->with('success', "Halo {$user->nama}, selamat memesan di KantinKuy!");
    }

    /**
     * Menampilkan form registrasi publik (khusus Pembeli; Admin tidak memiliki registrasi publik).
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Mendaftarkan akun Pembeli baru dan langsung mengaktifkan sesi login.
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'nomor_induk' => $validated['nomor_induk'],
            'password' => $validated['password'], // Auto-hash di model User
            'role' => User::ROLE_PEMBELI,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('home')
            ->with('success', "Akun pembeli atas nama {$user->nama} berhasil dibuat!");
    }

    /**
     * Menghapus sesi autentikasi pengguna dan mengarahkan ke halaman utama.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->with('success', 'Anda telah berhasil keluar dari KantinKuy.');
    }
}

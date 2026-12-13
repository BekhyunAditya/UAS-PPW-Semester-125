<?php

namespace App\Http\Controllers;

use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('daftar'); 
    }

    public function showLogin()
    {
        return view('login');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:50',
            'email'    => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:6',
            'terms'    => 'accepted',
        ]);

        $user = Users::create([
            'id_user'  => $this->generateId(),
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => 'customer',
        ]);

        Auth::login($user); 
        return redirect('/beranda')->with('success', 'Pendaftaran berhasil!');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            if (Auth::user()->role === 'florist') {
                return redirect('/admin-dashboard');
            }
            return redirect('/beranda');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi salah.',
        ])->onlyInput('email');
    }
    
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/beranda');   
    }

    private function generateId(): string
    {
        $last = Users::orderBy('id_user', 'desc')->first();
        if (!$last) return 'USR001';
        $number = (int) substr($last->id_user, 3);
        return 'USR' . str_pad($number + 1, 3, '0', STR_PAD_LEFT);
    }

    public function showForgotPassword()
    {
        return view('lupa-password');
    }

    // Cek email terdaftar, lalu lanjut ke halaman ganti password
    public function checkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = Users::where('email', $request->email)->first();
        if (!$user) {
            return back()->withErrors(['email' => 'Email tidak terdaftar.'])->onlyInput('email');
        }

        // simpan email terverifikasi ke session
        session(['reset_email' => $user->email]);

        return redirect()->route('password.reset');
    }

    // Tampilkan form ganti password (harus sudah lewat langkah cek email)
    public function showResetPassword()
    {
        if (!session('reset_email')) {
            return redirect()->route('password.request');
        }

        return view('reset-password', ['email' => session('reset_email')]);
    }

    // Simpan password baru ke DB
    public function resetPassword(Request $request)
    {
        $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ]);

        $email = session('reset_email');
        if (!$email) {
            return redirect()->route('password.request');
        }

        $user = Users::where('email', $email)->first();
        if (!$user) {
            session()->forget('reset_email');
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Email tidak terdaftar.']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        session()->forget('reset_email');

        return redirect('/login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk.');
    }
}
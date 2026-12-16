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

    // Kirim link reset ke email user
    public function checkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = Users::where('email', $request->email)->first();
        if (!$user) {
            return back()->withErrors(['email' => 'Email tidak terdaftar.'])->onlyInput('email');
        }

        // Token asli dikirim via email yang disimpan di DB hash
        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token'      => Hash::make($token),
                'created_at' => now(),
            ]
        );

        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);

        try {
            Mail::raw(
                "Halo {$user->name},\n\n"
                . "Kami menerima permintaan reset kata sandi untuk akun Florea kamu.\n\n"
                . "Klik link berikut untuk membuat kata sandi baru (berlaku 60 menit):\n"
                . "{$resetUrl}\n\n"
                . "Kalau kamu tidak merasa meminta ini, abaikan email ini.\n\n"
                . "Salam,\nTim Florea",
                function ($message) use ($user) {
                    $message->to($user->email)->subject('Reset Kata Sandi Florea');
                }
            );
        } catch (\Throwable $e) {
            return back()
                ->withErrors(['email' => 'Gagal mengirim email: ' . $e->getMessage()])
                ->onlyInput('email');
        }

        return back()->with('success', 'Link reset sudah dikirim ke ' . $user->email . '. Cek inbox atau folder spam ya.');
    }

    // Tampilkan form reset (token & email dari link di email)
    public function showResetPassword(Request $request)
    {
        $token = $request->query('token');
        $email = $request->query('email');

        if (!$token || !$email) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Link reset tidak valid atau tidak lengkap.']);
        }

        return view('reset-password', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    // Simpan password baru setelah verifikasi token
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'    => 'required|string',
            'email'    => 'required|email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$record || !Hash::check($request->token, $record->token)) {
            return back()->withErrors(['password' => 'Link reset tidak valid. Silakan minta link baru.']);
        }

        if (Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Link reset sudah kedaluwarsa. Silakan minta link baru.']);
        }

        $user = Users::where('email', $request->email)->first();
        if (!$user) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Email tidak terdaftar.']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return redirect('/login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk.');
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('login', ['mode' => 'login']);
    }

    public function showRegister(): View
    {
        return view('login', ['mode' => 'register']);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi salah.']);
        }

        $request->session()->put('user', [
            'id_user' => $user->id_user,
            'nama_user' => $user->nama_user,
            'email' => $user->email,
        ]);

        return redirect()->route('home');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_user' => 'required|string|max:100',
            'username' => 'required|string|max:20|unique:user,username',
            'email' => 'required|email|max:50|unique:user,email',
            'telp' => 'required|string|max:15',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'id_user' => $this->generateIdUser(),
            'nama_user' => $data['nama_user'],
            'username' => $data['username'],
            'email' => $data['email'],
            'telp' => $data['telp'],
            'password' => $data['password'],
        ]);

        $request->session()->put('user', [
            'id_user' => $user->id_user,
            'nama_user' => $user->nama_user,
            'email' => $user->email,
        ]);

        return redirect()->route('home');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('user');

        return redirect()->route('home');
    }

    private function generateIdUser(): string
    {
        $maxNumber = User::where('id_user', 'like', 'U%')
            ->pluck('id_user')
            ->map(fn (string $id) => (int) substr($id, 1))
            ->max() ?? 0;

        return 'U' . str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);
    }
}

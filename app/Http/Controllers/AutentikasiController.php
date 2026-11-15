<?php
/**
 * Controller untuk menangani proses autentikasi pengguna.
 *
 * Bertanggung jawab untuk:
 *
 * - Menerima email dan password dari pengguna.
 * - Mencari data akun berdasarkan email.
 * - Memeriksa kecocokan password menggunakan Hash::check().
 * - Membuat status login pengguna setelah autentikasi berhasil.
 * - Mengakhiri status login ketika pengguna melakukan logout.
 *
 * Controller ini menggunakan data akun sementara dari Session.
 * Nantinya mekanisme autentikasi perlu disesuaikan dengan
 * User Model serta metode autentikasi yang disepakati kelompok.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AutentikasiController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string']
        ]);

        $daftarPengguna = $request->session()->get('pengguna_uji', []);

        $penggunaDitemukan = null;

        foreach ($daftarPengguna as $pengguna) {
            if (
                strtolower($pengguna['email']) ===
                strtolower($data['email'])
                &&
                Hash::check($data['password'], $pengguna['password'])
            ) {
                $penggunaDitemukan = $pengguna;
                break;
            }
        }

        if ($penggunaDitemukan === null) {
            return response()->json([
                'pesan' => 'Email atau password tidak sesuai'
            ], 401);
        }

        $request->session()->regenerate();

        $dataLogin = [
            'id' => $penggunaDitemukan['id'],
            'nama' => $penggunaDitemukan['nama'],
            'email' => $penggunaDitemukan['email']
        ];

        $request->session()->put('pengguna_login', $dataLogin);

        return response()->json([
            'pesan' => 'Login berhasil',
            'data' => $dataLogin
        ]);
    }

    public function logout(Request $request)
    {
        $request->session()->forget('pengguna_login');

        $request->session()->regenerate();

        return response()->json([
            'pesan' => 'Logout berhasil'
        ]);
    }
}
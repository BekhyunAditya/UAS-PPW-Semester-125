<?php
/**
 * Controller untuk menangani proses pendaftaran akun pengguna.
 *
 * Bertanggung jawab untuk:
 *
 * - Menerima data pendaftaran pengguna.
 * - Memeriksa kelengkapan dan format data yang dikirim.
 * - Memeriksa apakah email sudah digunakan.
 * - Mengubah password menjadi hash menggunakan Hash::make().
 * - Menyimpan data pengguna.
 * - Mengembalikan informasi hasil pendaftaran tanpa
 *   mengirimkan password atau hash password ke response.
 *
 * Penyimpanan akun saat ini masih menggunakan Session sementara.
 * Nantinya akan diintegrasikan dengan User Model dan Database.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PendaftaranController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed']
        ]);

        $daftarPengguna = $request->session()->get('pengguna_uji', []);

        foreach ($daftarPengguna as $pengguna) {
            if (
                strtolower($pengguna['email']) ===
                strtolower($data['email'])
            ) {
                return response()->json([
                    'pesan' => 'Email sudah terdaftar'
                ], 409);
            }
        }

        $idBaru = 1;

        foreach ($daftarPengguna as $pengguna) {
            $idBaru = max($idBaru, $pengguna['id'] + 1);
        }

        $penggunaBaru = [
            'id' => $idBaru,
            'nama' => $data['nama'],
            'email' => $data['email'],
            'password' => Hash::make($data['password'])
        ];

        $daftarPengguna[] = $penggunaBaru;

        $request->session()->put(
            'pengguna_uji',
            $daftarPengguna
        );

        return response()->json([
            'pesan' => 'Pendaftaran berhasil',
            'data' => [
                'id' => $penggunaBaru['id'],
                'nama' => $penggunaBaru['nama'],
                'email' => $penggunaBaru['email']
            ]
        ], 201);
    }
}
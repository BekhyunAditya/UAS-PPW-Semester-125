<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder utama untuk mengisi data demo KantinKuy Preorder:
 * - 2 akun demo (1 Admin/Dapur & 1 Pembeli)
 * - 9 menu contoh terbagi rata di 3 kategori (3 Makanan, 3 Minuman, 3 Snack)
 *
 * Menggunakan updateOrCreate() agar idempoten (aman dijalankan berulang kali).
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Menjalankan seluruh seeder data demo.
     */
    public function run(): void
    {
        $this->seedDemoUsers();
        $this->seedDemoMenus();
    }

    /**
     * Membuat 2 akun demo: 1 Admin/Dapur dan 1 Pembeli.
     * Catatan: password otomatis di-hash oleh cast 'password' => 'hashed' pada Model User.
     */
    private function seedDemoUsers(): void
    {
        $users = [
            [
                'email' => 'admin@kantinkuy.test',
                'nama' => 'Admin Dapur KantinKuy',
                'password' => 'admin123',
                'nomor_induk' => 'ADM-2026001',
                'role' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ],
            [
                'email' => 'pembeli@kantinkuy.test',
                'nama' => 'Budi Santoso',
                'password' => 'pembeli123',
                'nomor_induk' => '230101001',
                'role' => User::ROLE_PEMBELI,
                'email_verified_at' => now(),
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }
    }

    /**
     * Membuat 9 menu contoh terbagi rata pada 3 kategori:
     * Makanan (3), Minuman (3), dan Snack (3).
     */
    private function seedDemoMenus(): void
    {
        $menus = [
            // === KATEGORI: MAKANAN (3) ===
            [
                'nama_menu' => 'Nasi Goreng Spesial Kantin',
                'kategori' => Menu::KATEGORI_MAKANAN,
                'deskripsi' => 'Nasi goreng bumbu rempah hangat dengan telur mata sapi, suwiran ayam, acar segar, dan kerupuk.',
                'harga' => 15000,
                'rating' => 4.9,
                'gambar' => null,
                'is_tersedia' => true,
            ],
            [
                'nama_menu' => 'Ayam Geprek Sambal Bawang',
                'kategori' => Menu::KATEGORI_MAKANAN,
                'deskripsi' => 'Ayam fillet krispi digeprek dengan sambal bawang pedas gurih, nasi putih pulen, dan lalapan timun.',
                'harga' => 18000,
                'rating' => 4.8,
                'gambar' => null,
                'is_tersedia' => true,
            ],
            [
                'nama_menu' => 'Mie Ayam Bakso Komplit',
                'kategori' => Menu::KATEGORI_MAKANAN,
                'deskripsi' => 'Mie telur kenyal dengan topping ayam kecap manis, sawi hijau, dua butir bakso sapi, dan kuah kaldu.',
                'harga' => 14000,
                'rating' => 4.7,
                'gambar' => null,
                'is_tersedia' => true,
            ],

            // === KATEGORI: MINUMAN (3) ===
            [
                'nama_menu' => 'Es Teh Manis Jumbo',
                'kategori' => Menu::KATEGORI_MINUMAN,
                'deskripsi' => 'Teh melati seduhan segar dengan gula asli dan es batu kristal dalam gelas ukuran jumbo.',
                'harga' => 5000,
                'rating' => 4.8,
                'gambar' => null,
                'is_tersedia' => true,
            ],
            [
                'nama_menu' => 'Es Jeruk Peras Segar',
                'kategori' => Menu::KATEGORI_MINUMAN,
                'deskripsi' => 'Perasan jeruk manis asli tanpa pemanis buatan, segar dinikmati saat jam istirahat siang.',
                'harga' => 7000,
                'rating' => 4.9,
                'gambar' => null,
                'is_tersedia' => true,
            ],
            [
                'nama_menu' => 'Kopi Susu Gula Aren',
                'kategori' => Menu::KATEGORI_MINUMAN,
                'deskripsi' => 'Perpaduan espresso house blend, susu UHT creamy, dan sirup gula aren organik yang seimbang.',
                'harga' => 12000,
                'rating' => 4.7,
                'gambar' => null,
                'is_tersedia' => true,
            ],

            // === KATEGORI: SNACK (3) ===
            [
                'nama_menu' => 'Risol Mayo Smoked Beef',
                'kategori' => Menu::KATEGORI_SNACK,
                'deskripsi' => 'Risoles kulit renyah berisi smoked beef, potongan telur rebus, keju cheddar, dan mayones gurih.',
                'harga' => 6000,
                'rating' => 4.8,
                'gambar' => null,
                'is_tersedia' => true,
            ],
            [
                'nama_menu' => 'Kentang Goreng Crispy',
                'kategori' => Menu::KATEGORI_SNACK,
                'deskripsi' => 'Potongan kentang shoestring digoreng renyah keemasan, disajikan hangat bersama saus sambal dan tomat.',
                'harga' => 10000,
                'rating' => 4.6,
                'gambar' => null,
                'is_tersedia' => true,
            ],
            [
                'nama_menu' => 'Pisang Cokelat Lumer',
                'kategori' => Menu::KATEGORI_SNACK,
                'deskripsi' => 'Pisang kepok manis berbalut kulit lumpia garing dengan isian cokelat lumer (isi 3 pcs per porsi).',
                'harga' => 8000,
                'rating' => 4.9,
                'gambar' => null,
                'is_tersedia' => true,
            ],
        ];

        foreach ($menus as $menuData) {
            Menu::updateOrCreate(
                ['nama_menu' => $menuData['nama_menu']],
                $menuData
            );
        }
    }
}

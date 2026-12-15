<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SEED_ADMIN_EMAIL', 'admin@matra.test');
        $existing = User::where('email', $email)->first();
        if ($existing) {
            if (! $existing->isAdmin()) throw new \RuntimeException('Email Admin sudah dipakai akun lain.');
            return; // Jangan reset password akun yang sudah ada.
        }
        $password = env('SEED_ADMIN_PASSWORD');
        if (app()->isProduction() && (! $password || $password === 'Admin#12345' || strlen($password) < 12)) {
            throw new \RuntimeException('Tentukan SEED_ADMIN_PASSWORD yang unik (minimal 12 karakter) untuk produksi.');
        }
        User::create(['email' => $email, 'name' => env('SEED_ADMIN_NAME', 'Admin MATRA'),
            'role' => User::ROLE_ADMIN, 'password' => $password ?: 'Admin#12345']);
    }
}

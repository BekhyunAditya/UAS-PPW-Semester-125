<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use App\Models\Products;

class ProductsSeeder extends Seeder
{
    public function run(): void
    {
        $this->copySeedImages();

        Products::create([
            'id_product'    => 'PRD001',
            'name_product'  => 'Buket Mawar Merah',
            'description'   => 'Buket 12 tangkai mawar merah segar',
            'product_price' => 150000,
            'img_product'   => 'mawar_merah.jpg',
            'is_available'  => true,
        ]);

        Products::create([
            'id_product'    => 'PRD002',
            'name_product'  => 'Buket Bunga Matahari',
            'description'   => 'Buket 5 tangkai bunga matahari',
            'product_price' => 120000,
            'img_product'   => 'matahari.jpg',
            'is_available'  => true,
        ]);

        Products::create([
            'id_product'    => 'PRD003',
            'name_product'  => 'Papan Bunga Ucapan',
            'description'   => 'Papan bunga ucapan selamat ukuran sedang',
            'product_price' => 350000,
            'img_product'   => 'papan_bunga.jpg',
            'is_available'  => true,
        ]);

        Products::create([
            'id_product'    => 'PRD004',
            'name_product'  => 'Buket Lily Putih',
            'description'   => 'Buket lily putih dengan baby breath',
            'product_price' => 175000,
            'img_product'   => null,
            'is_available'  => false,
        ]);
    }

    private function copySeedImages(): void
    {
        $source = database_path('seeders/seed_images');
        $dest   = public_path('images');

        if (!File::exists($source)) {
            return; 
        }

        if (!File::exists($dest)) {
            File::makeDirectory($dest, 0755, true);
        }

        foreach (File::files($source) as $file) {
            $target = $dest . DIRECTORY_SEPARATOR . $file->getFilename();
            if (!File::exists($target)) {
                File::copy($file->getPathname(), $target);
            }
        }
    }
}
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\custom_options;

class CustomOptionSeeder extends Seeder
{
    public function run(): void
    {
        $flowers = [
            ['mawar','Mawar','Melambangkan cinta dan gairah.','img_custom/Mawar.svg'],
            ['tulip','Tulip','Keceriaan dan kasih sayang.','img_custom/Tulip.svg'],
            ['lily','Lily','Kesucian dan kemurnian.','img_custom/Lily.svg'],
            ['anggrek','Anggrek','Keanggunan dan kemewahan.','img_custom/Orchid.svg'],
            ['peony','Peoni','Kelembutan dan keindahan.','img_custom/Peony.svg'],
            ['anyelir','Anyelir','Kekaguman dan rasa terima kasih.','img_custom/Carnation.svg'],
            ['daisy-krisan','Daisy','Kesan segar dan ceria.','img_custom/Daisy.svg'],
            ['specialty','Dahlia','Elegan dan penuh karakter.','img_custom/Dahlia.svg'],
            ['specialty','Lavender','Menenangkan dan menawan.','img_custom/Lavender.svg'],
            ['lily','Teratai','Ketenangan dan kemurnian.','img_custom/Lotus.svg'],
            ['filler',"Baby's Breath",'Bunga pengisi yang lembut & romantis.','img_custom/Baby Breath.svg'],
            ['specialty','Bunga Matahari','Kebahagiaan dan keceriaan.','img_custom/Matahari.svg'],
        ];

        $wrappers = [
            ['Pembungkus Gaya Korea','Pembungkus khas gaya Korea.',0,'img_custom/gaya-korea.svg'],
            ['Pembungkus Plastik Bening','Pembungkus plastik transparan.',0,'img_custom/plastik-bening.svg'],
            ['Pembungkus Kertas Kraft','Pembungkus kertas kraft.',0,'img_custom/kertas-kraft.svg'],
            ['Pembungkus Kain','Pembungkus kain premium.',10000,'img_custom/kain.svg'],
            ['Pembungkus Kertas Koran','Pembungkus kertas koran vintage.',0,'img_custom/kertas-koran.svg'],
        ];

        $addons = [
            ['Pita','Pita penghias buket.',5000,'img_custom/pita.svg'],
            ['Untaian Mutiara','Untaian mutiara elegan.',8000,'img_custom/mutiara.svg'],
            ['Kupu-kupu Buatan','Hiasan kupu-kupu.',10000,'img_custom/kupu-buatan.svg'],
            ['Serbuk Kilau','Serbuk kilau (glitter).',5000,'img_custom/Serbuk-Kilau.jpg'],
        ];

        $i = 1;
        foreach ($flowers as [$cat, $name, $desc, $img]) {
            custom_options::create([
                'id_custom' => 'FLW' . str_pad($i++, 3, '0', STR_PAD_LEFT),
                'option_category' => 'flower', 'flower_category' => $cat,
                'custom_name' => $name, 'description' => $desc,
                'custom_price' => 15000, 'img_option' => $img, 'is_available' => true,
            ]);
        }

        $i = 1;
        foreach ($wrappers as [$name, $desc, $price, $img]) {
            custom_options::create([
                'id_custom' => 'WRP' . str_pad($i++, 3, '0', STR_PAD_LEFT),
                'option_category' => 'wrapper',
                'custom_name' => $name, 'description' => $desc,
                'custom_price' => $price, 'img_option' => $img, 'is_available' => true,
            ]);
        }

        $i = 1;
        foreach ($addons as [$name, $desc, $price, $img]) {
            custom_options::create([
                'id_custom' => 'ACC' . str_pad($i++, 3, '0', STR_PAD_LEFT),
                'option_category' => 'accessory',
                'custom_name' => $name, 'description' => $desc,
                'custom_price' => $price, 'img_option' => $img, 'is_available' => true,
            ]);
        }
    }
}
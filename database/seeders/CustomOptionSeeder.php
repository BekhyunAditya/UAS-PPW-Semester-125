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

        $i = 1;
        foreach ($flowers as [$cat, $name, $desc, $img]) {
            custom_options::create([
                'id_custom'       => 'FLW' . str_pad($i++, 3, '0', STR_PAD_LEFT),
                'option_category' => 'flower',
                'flower_category' => $cat,
                'custom_name'     => $name,
                'description'     => $desc,
                'custom_price'    => 15000,
                'img_option'      => $img,
                'is_available'    => true,
            ]);
        }
    }
}
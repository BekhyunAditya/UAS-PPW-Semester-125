<?php

namespace App\Enums;

enum JabatanStruktur: string
{
    case KetuaBemp = 'Ketua BEMP';
    case WakilKetua = 'Wakil Ketua';
    case Sekretaris = 'Sekretaris';
    case Bendahara = 'Bendahara';
    case KetuaDivisi = 'Ketua Divisi';
    case Staf = 'Staf';

    public function hierarki(): int
    {
        return array_search($this, self::cases(), true);
    }

    /**
     * @return array<int, self>
     */
    public static function publik(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $jabatan) => $jabatan !== self::Staf,
        ));
    }
}

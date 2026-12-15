<?php

namespace App\Enums;

enum KategoriPengumuman: string
{
    case OPEN_RECRUITMENT = 'OPEN_RECRUITMENT';
    case RAPAT = 'RAPAT';
    case KEGIATAN = 'KEGIATAN';
    case AKADEMIK = 'AKADEMIK';
    case SOSIAL = 'SOSIAL';

    public function label(): string
    {
        return match ($this) {
            self::OPEN_RECRUITMENT => 'Open Recruitment',
            self::RAPAT => 'Rapat',
            self::KEGIATAN => 'Kegiatan',
            self::AKADEMIK => 'Akademik',
            self::SOSIAL => 'Sosial',
        };
    }
}

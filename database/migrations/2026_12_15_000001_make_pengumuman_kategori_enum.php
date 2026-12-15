<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Kategori pengumuman adalah topik isi, bukan keterangan akses
     * (akses diatur kolom visibilitas). Nilai-nilai lama yang selama ini
     * berupa teks bebas dipetakan ke enum topik yang sebenarnya:
     *
     * - "Rekrutmen"/"Open Recruitment" -> OPEN_RECRUITMENT
     * - "Internal"                     -> KEGIATAN (visibilitas tetap INTERNAL)
     * - "Pengumuman"                   -> baris testing generik, dihapus
     */
    public function up(): void
    {
        $normalized = "LOWER(TRIM(kategori))";

        DB::table('pengumuman')
            ->whereRaw("{$normalized} = 'pengumuman'")
            ->delete();

        $mappings = [
            'OPEN_RECRUITMENT' => ['rekrutmen', 'open recruitment', 'open_recruitment'],
            'RAPAT' => ['rapat'],
            'KEGIATAN' => ['kegiatan', 'internal'],
            'AKADEMIK' => ['akademik'],
            'SOSIAL' => ['sosial'],
        ];

        foreach ($mappings as $enumValue => $legacyValues) {
            $normalizedValues = array_values(array_unique([...$legacyValues, strtolower($enumValue)]));
            $placeholders = implode(', ', array_fill(0, count($normalizedValues), '?'));

            DB::table('pengumuman')
                ->whereRaw("{$normalized} IN ({$placeholders})", $normalizedValues)
                ->update(['kategori' => $enumValue]);
        }

        DB::statement("ALTER TABLE pengumuman MODIFY kategori ENUM('OPEN_RECRUITMENT', 'RAPAT', 'KEGIATAN', 'AKADEMIK', 'SOSIAL') NOT NULL");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE pengumuman MODIFY kategori VARCHAR(60) NOT NULL');
    }
};

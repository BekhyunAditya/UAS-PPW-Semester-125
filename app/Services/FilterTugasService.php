<?php

namespace App\Services;

use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class FilterTugasService
{
    public function daftarTugasTerfilter(int $userId, array $filter): Collection
    {
        $query = Task::query()->where('user_id', $userId);

        $this->terapkanFilter($query, $filter);
        $this->terapkanPengurutan($query, $filter);

        return $query->get();
    }

    public function terapkanFilter(Builder $query, array $filter): Builder
    {
        $status = $this->ambilNilai($filter, ['status']);
        if ($status !== null) {
            $query->where('status', $this->normalisasiStatus($status));
        }

        $mataKuliah = $this->ambilNilai( $filter, ['course_name', 'mata_kuliah', 'kategori'] );

        if ($mataKuliah !== null) { $query->where('course_name', 'like', '%' . $mataKuliah . '%'); }

        $jenisPekerjaan = $this->ambilNilai( $filter, ['work_type', 'jenis_pekerjaan'] );

        if ($jenisPekerjaan !== null) {
            $query->where('work_type', $this->normalisasiJenisPekerjaan($jenisPekerjaan));
        }

        $prioritas = $this->ambilNilai($filter, ['priority', 'prioritas']);
        if ($prioritas !== null) {
            $query->where('priority', $this->normalisasiPrioritas($prioritas));
        }

        $kataKunci = $this->ambilNilai($filter, ['search', 'q']);
        if ($kataKunci !== null) {
            $query->where(function (Builder $subQuery) use ($kataKunci): void {
                $subQuery->where('title', 'like', '%' . $kataKunci . '%')->orWhere('course_name', 'like', '%' . $kataKunci . '%')->orWhere('notes', 'like', '%' . $kataKunci . '%');
            });
        }

        $deadlineMulai = $this->ambilNilai($filter, ['deadline_from']);
        if ($deadlineMulai !== null) {
            $query->whereDate('deadline', '>=', $deadlineMulai);
        }

        $deadlineAkhir = $this->ambilNilai($filter, ['deadline_to']);
        if ($deadlineAkhir !== null) {
            $query->whereDate('deadline', '<=', $deadlineAkhir);
        }

        return $query;
    }

    public function terapkanPengurutan(Builder $query, array $filter): Builder
    {
        $kolom = $this->ambilNilai($filter, ['sort_by']) ?? 'deadline';
        $arah = strtolower($this->ambilNilai($filter, ['sort_direction']) ?? 'asc');
        $arah = in_array($arah, ['asc', 'desc'], true) ? $arah : 'asc';

        $kolomYangDiizinkan = [
            'deadline' => 'deadline',
            'title' => 'title',
            'course_name' => 'course_name',
            'estimated_minutes' => 'estimated_minutes',
            'remaining_minutes' => 'remaining_minutes',
            'created_at' => 'created_at',
        ];

        if ($kolom === 'priority' || $kolom === 'prioritas') {
            return $query->orderByRaw( "CASE priority WHEN 'Tinggi' THEN 1 WHEN 'Sedang' THEN 2 ELSE 3 END " . strtoupper($arah) )->orderBy('deadline');
        }

        $kolomDatabase = $kolomYangDiizinkan[$kolom] ?? 'deadline';

        return $query->orderBy($kolomDatabase, $arah);
    }

    public function filterArray(array $daftarTugas, array $filter): array
    {
        $status = $this->ambilNilai($filter, ['status']);
        $mataKuliah = $this->ambilNilai( $filter, ['course_name', 'mata_kuliah', 'kategori'] );
        $jenis = $this->ambilNilai($filter, ['work_type', 'jenis_pekerjaan']);
        $prioritas = $this->ambilNilai($filter, ['priority', 'prioritas']);
        $kataKunci = $this->ambilNilai($filter, ['search', 'q']);
        $deadlineMulai = $this->ambilNilai($filter, ['deadline_from']);
        $deadlineAkhir = $this->ambilNilai($filter, ['deadline_to']);

        $hasil = array_filter($daftarTugas, function (array $tugas) use (
            $status,
            $mataKuliah,
            $jenis,
            $prioritas,
            $kataKunci,
            $deadlineMulai,
            $deadlineAkhir
        ): bool {
            if ($status !== null) {
                $statusTugas = $tugas['status_api'] ?? $tugas['status'] ?? null;
                if ( $statusTugas === null || $this->normalisasiStatus((string) $statusTugas) !== $this->normalisasiStatus($status) ) {
                    return false;
                }
            }

            if ($mataKuliah !== null) {
                $nilai = (string) ($tugas['mata_kuliah'] ?? $tugas['course_name'] ?? '');
                if (!str_contains(mb_strtolower($nilai), mb_strtolower($mataKuliah))) {
                    return false;
                }
            }

            if ($jenis !== null) {
                $nilai = $tugas['jenis_pekerjaan'] ?? $tugas['work_type'] ?? '';
                if ( $this->normalisasiJenisPekerjaan((string) $nilai) !== $this->normalisasiJenisPekerjaan($jenis) ) {
                    return false;
                }
            }

            if ($prioritas !== null) {
                $nilai = $tugas['prioritas'] ?? $tugas['priority'] ?? '';
                if ( $this->normalisasiPrioritas((string) $nilai) !== $this->normalisasiPrioritas($prioritas) ) {
                    return false;
                }
            }

            if ($kataKunci !== null) {
                $teks = mb_strtolower( (string) ($tugas['judul'] ?? $tugas['title'] ?? '') . ' ' . (string) ($tugas['mata_kuliah'] ?? $tugas['course_name'] ?? '') 
                . ' ' . (string) ($tugas['catatan'] ?? $tugas['notes'] ?? '') );

                if (!str_contains($teks, mb_strtolower($kataKunci))) {
                    return false;
                }
            }

            $deadline = $tugas['deadline'] ?? null;
            $tanggalDeadline = is_string($deadline) ? substr($deadline, 0, 10) : null;

            if ($deadlineMulai !== null && ($tanggalDeadline === null || $tanggalDeadline < $deadlineMulai)) {
                return false;
            }

            if ($deadlineAkhir !== null && ($tanggalDeadline === null || $tanggalDeadline > $deadlineAkhir)) {
                return false;
            }

            return true;
        });

        return array_values($hasil);
    }

    public function normalisasiStatus(string $status): string
    {
        $nilai = strtolower(trim($status));
        $nilai = str_replace(['_', '-'], ' ', $nilai);
        $nilai = preg_replace('/\s+/', ' ', $nilai);

        return match ($nilai) {
            'belum terjadwal', 'belum terjadwalkan' => 'Belum Terjadwal',
            'terjadwal' => 'Terjadwal',
            'berisiko', 'berisiko deadline' => 'Berisiko',
            'selesai' => 'Selesai',
            default => throw ValidationException::withMessages([ 'status' => 'Status tugas yang dipilih tidak valid.', ]),
        };
    }

    public function normalisasiJenisPekerjaan(string $jenis): string
    {
        return match (strtolower(trim($jenis))) {
            'sprint' => 'Sprint',
            'flexible' => 'Flexible',
            default => throw ValidationException::withMessages([ 'work_type' => 'Jenis pekerjaan harus Sprint atau Flexible.', ]),
        };
    }

    public function normalisasiPrioritas(string $prioritas): string
    {
        return match (strtolower(trim($prioritas))) {
            'tinggi' => 'Tinggi',
            'sedang' => 'Sedang',
            'rendah' => 'Rendah',
            default => throw ValidationException::withMessages([ 'priority' => 'Prioritas harus Tinggi, Sedang, atau Rendah.', ]),
        };
    }

    private function ambilNilai(array $filter, array $namaKolom): ?string
    {
        foreach ($namaKolom as $nama) {
            if (!array_key_exists($nama, $filter) || !is_scalar($filter[$nama])) {
                continue;
            }

            $nilai = trim((string) $filter[$nama]);

            if ($nilai !== '') {
                return $nilai;
            }
        }

        return null;
    }
}
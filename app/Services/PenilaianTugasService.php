<?php

namespace App\Services;

use App\Models\Task;
use DateTimeImmutable;
use DateTimeInterface;

class PenilaianTugasService
{
    public function __construct( private KetersediaanService $ketersediaanService ) {}

    public function nilaiTugas(Task $tugas, int $userId): array
    {
        $menitTersedia = $this->ketersediaanService->hitungTotalMenitLuangSampaiDeadline( $userId, $tugas->deadline, $tugas->getKey() !== null ? (int) $tugas->getKey() : null );

        return $this->nilaiDenganKapasitas(
            [
                'deadline' => $tugas->deadline,
                'estimated_minutes' => (int) $tugas->estimated_minutes,
                'remaining_minutes' => (int) $tugas->remaining_minutes,
                'status' => $tugas->status,
            ], $menitTersedia);
    }

    public function nilaiDataTugas(array $data, int $userId): array
    {
        $tugas = new Task();
        $tugas->deadline = $data['deadline'] ?? now();

        if (isset($data['task_id']) && is_numeric($data['task_id'])) {
            $tugas->setAttribute($tugas->getKeyName(), (int) $data['task_id']);
        }

        $tugas->estimated_minutes = (int) ( $data['estimated_minutes'] ?? $data['estimasi_menit'] ?? 0 );
        $tugas->remaining_minutes = (int) ( $data['remaining_minutes'] ?? $data['sisa_estimasi_menit'] ?? $tugas->estimated_minutes );
        $tugas->status = $data['status'] ?? 'Belum Terjadwal';

        return $this->nilaiTugas($tugas, $userId);
    }

    public function nilaiDenganKapasitas( array $data, ?int $menitTersedia ): array {
        $deadline = $this->waktuDeadline($data['deadline'] ?? now());
        $sisaMenit = (int) ( $data['remaining_minutes'] ?? $data['sisa_estimasi_menit'] ?? $data['estimated_minutes'] ?? $data['estimasi_menit'] ?? 0 );

        $rasio = $menitTersedia === null ? null : $this->hitungRasioBeban($sisaMenit, $menitTersedia);

        $prioritas = $this->klasifikasiPrioritas( $rasio ?? 0.0, $deadline );

        $deadlineTerlewat = $deadline->getTimestamp() < now()->timestamp;

        $berisiko = $deadlineTerlewat || ( $menitTersedia !== null && $sisaMenit > $menitTersedia );

        $statusSaatIni = strtolower(trim((string) ($data['status'] ?? '')));
        $statusSaatIni = str_replace(['_', '-'], ' ', $statusSaatIni);

        $status = match (true) { $statusSaatIni === 'selesai' => 'Selesai', $deadlineTerlewat => 'Terlewat', $berisiko => 'Berisiko', default => 'Belum Terjadwal', };

        $skorUrgensi = $this->hitungSkorUrgensi( $prioritas, (float) ($rasio ?? 0), $deadline );

        return [
            'priority' => $prioritas,
            'status' => $status,
            'available_minutes_until_deadline' => $menitTersedia,
            'load_ratio_percent' => $rasio,
            'urgency_score' => $skorUrgensi,
            'total_menit_luang' => $menitTersedia,
            'rasio_beban' => $rasio,
            'berisiko' => $berisiko,
        ];
    }

    public function hitungRasioBeban( int $remainingMinutes, int $totalMenitLuang ): float {
        if ($totalMenitLuang <= 0) {
            return $remainingMinutes > 0 ? 100.0 : 0.0;
        }

        return round(($remainingMinutes / $totalMenitLuang) * 100, 2);
    }

    public function klasifikasiPrioritas( float $rasioBeban, DateTimeInterface|string $deadline ): string {
        $deadlineObjek = $deadline instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($deadline) : new DateTimeImmutable($deadline);

        if ($deadlineObjek->format('H:i:s') === '00:00:00') {
            $deadlineObjek = $deadlineObjek->setTime(23, 59, 59);
        }

        $hariTersisa = (int) floor( ($deadlineObjek->getTimestamp() - (new DateTimeImmutable('today'))->getTimestamp()) / 86400 );

        if ($hariTersisa <= 2 || $rasioBeban >= 75) {
            return 'Tinggi';
        }

        if ($hariTersisa <= 7 || $rasioBeban >= 40) {
            return 'Sedang';
        }

        return 'Rendah';
    }

    public function perbaruiPrioritas(Task $tugas, int $userId): array
    {
        $hasil = $this->nilaiTugas($tugas, $userId);

        $tugas->priority = $hasil['priority'];

        if ($tugas->status !== 'Selesai') {
            $tugas->status = $hasil['status'];
        }

        $tugas->save();

        return $hasil;
    }

    private function hitungSkorUrgensi( string $prioritas, float $rasio, DateTimeImmutable $deadline ): int {
        $skorPrioritas = match ($prioritas) { 'Tinggi' => 300, 'Sedang' => 200, default => 100, };

        if ($deadline->format('H:i:s') === '00:00:00') {
            $deadline = $deadline->setTime(23, 59, 59);
        }

        $hariIni = (new DateTimeImmutable('today'))->getTimestamp();
        $hariTersisa = (int) floor( ($deadline->getTimestamp() - $hariIni) / 86400 );

        return (int) round( $skorPrioritas + min(100, $rasio) + max(0, 30 - max(0, $hariTersisa)) );
    }

    private function waktuDeadline(mixed $deadline): DateTimeImmutable
    {
        if ($deadline instanceof DateTimeInterface) {
            $hasil = DateTimeImmutable::createFromInterface($deadline);
        } else {
            $hasil = new DateTimeImmutable((string) $deadline);
        }

        if ($hasil->format('H:i:s') === '00:00:00') {
            return $hasil->setTime(23, 59, 59);
        }

        return $hasil;
    }
}
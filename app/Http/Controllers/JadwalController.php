<?php

namespace App\Http\Controllers;

use App\Http\Controllers\KetersediaanController as KetersediaanData;
use App\Http\Controllers\TugasController as TugasData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    public function __construct(
        private KetersediaanData $ketersediaanController,
        private TugasData $tugasController
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $jadwal = $this->ambilDataJadwal($request);

        return response()->json([
            'pesan' => 'Menampilkan jadwal pengguna',
            'jumlah' => count($jadwal),
            'data' => $jadwal,
        ]);
    }

    public function rekomendasi(Request $request): JsonResponse
    {
        $hasil = $this->hitungUlangJadwal($request);

        return response()->json([
            'pesan' => $hasil['pesan'],
            'jumlah_blok_dibuat' => $hasil['jumlah_blok_dibuat'],
            'data' => $hasil['data'],
            'belum_terjadwalkan' => $hasil['belum_terjadwalkan'],
        ]);
    }

    /*
     * Menyediakan data jadwal bagi Dashboard dan SesiPomodoro.
     * Jika tugas atau ketersediaan berubah, jadwal masa depan dihitung ulang
     * pada request berikutnya. Tidak membutuhkan proses background.
     */
    public function ambilDataJadwal(Request $request): array
    {
        // Sinkronkan status blok terlebih dahulu. Perubahan input atau
        // blok yang baru terlewat akan memicu perhitungan ulang satu kali.
        $this->sinkronkanStatusJadwal($request);
        $signatureSekarang = $this->buatSignatureInputJadwal($request);
        $signatureTersimpan = $request->session()->get('jadwal_signature_uji');
        $adaBlokBaruTerlewat = (bool) $request->session()->get(
            'jadwal_perlu_dihitung_ulang_uji',
            false
        );

        if ($signatureSekarang !== $signatureTersimpan || $adaBlokBaruTerlewat) {
            $this->hitungUlangJadwal($request);
        }

        return $this->sinkronkanStatusJadwal($request);
    }

    public function ambilBlokUntukTugas(
        Request $request,
        int|string $idTugas,
        int|string|null $idJadwal = null,
        bool $harusSedangBerjalan = false
    ): ?array {
        foreach ($this->ambilDataJadwal($request) as $blok) {
            if ((string) ($blok['tugas_id'] ?? '') !== (string) $idTugas) {
                continue;
            }
            if ($idJadwal !== null && (string) ($blok['id'] ?? '') !== (string) $idJadwal) {
                continue;
            }

            $statusYangDiizinkan = $harusSedangBerjalan
                ? ['berjalan']
                : ['terjadwal', 'berjalan'];

            if (!in_array($blok['status'] ?? null, $statusYangDiizinkan, true)) {
                continue;
            }

            return $blok;
        }

        return null;
    }

    /*
     * Memperbarui blok kalender setelah sesi fokus selesai.
     * Flexible memakai satu blok untuk satu sesi fokus, sedangkan Sprint
     * mempertahankan satu blok utuh sampai seluruh estimasinya terpenuhi.
     */
    public function perbaruiBlokSetelahSesiFokus(
        Request $request,
        int|string $idJadwal,
        string $jenisPekerjaan,
        int $sisaEstimasi
    ): void {
        $daftarJadwal = $request->session()->get('jadwal_uji', []);
        $daftarJadwal = is_array($daftarJadwal) ? $daftarJadwal : [];

        foreach ($daftarJadwal as $index => $blok) {
            if ((string) ($blok['id'] ?? '') !== (string) $idJadwal) {
                continue;
            }

            $jenisPekerjaan = strtolower($jenisPekerjaan);
            $blokPerluDiselesaikan = $jenisPekerjaan === 'flexible' || $sisaEstimasi <= 0;

            if ($blokPerluDiselesaikan) {
                $waktuMulai = strtotime(
                    ($blok['tanggal'] ?? '') . ' ' . ($blok['jam_mulai'] ?? '')
                );
                $waktuSelesai = strtotime(
                    ($blok['tanggal'] ?? '') . ' ' . ($blok['jam_selesai'] ?? '')
                );
                $waktuSekarang = time();

                // Jika sesi selesai lebih cepat, sisa waktu blok dapat dipakai ulang.
                if (
                    $waktuMulai !== false &&
                    $waktuSelesai !== false &&
                    $waktuSekarang > $waktuMulai &&
                    $waktuSekarang < $waktuSelesai
                ) {
                    $blok['jam_selesai'] = date('H:i', $waktuSekarang);
                    $blok['durasi_blok_menit'] = max(
                        1,
                        (int) floor(($waktuSekarang - $waktuMulai) / 60)
                    );
                }

                $blok['status'] = 'selesai';
                $blok['selesai_pada'] = now()->toDateTimeString();
            } else {
                // Sprint tetap memakai satu blok utuh selama slotnya belum berakhir.
                $waktuSelesai = strtotime(
                    ($blok['tanggal'] ?? '') . ' ' . ($blok['jam_selesai'] ?? '')
                );

                if ($waktuSelesai !== false && $waktuSelesai > time()) {
                    $blok['status'] = 'berjalan';
                } else {
                    $blok['status'] = 'terlewat';
                    $request->session()->put('jadwal_perlu_dihitung_ulang_uji', true);
                }
            }

            $blok['diperbarui_pada'] = now()->toDateTimeString();
            $daftarJadwal[$index] = $blok;
            break;
        }

        $request->session()->put('jadwal_uji', array_values($daftarJadwal));
    }

    private function hitungUlangJadwal(Request $request): array
    {
        $jadwalLama = $this->sinkronkanStatusJadwal($request);
        $jadwalTetap = array_values(array_filter(
            $jadwalLama,
            fn (array $blok): bool => in_array(
                $blok['status'] ?? null,
                ['berjalan', 'selesai', 'terlewat'],
                true
            )
        ));

        $daftarTugas = $this->tugasController->hitungUlangPenilaian($request);

        // Sprint yang sedang berlangsung sudah memiliki satu blok kalender
        // untuk seluruh estimasi tersisa. Jangan menjadwalkan sisa tugas itu
        // sekali lagi saat progres salah satu sesi Pomodoro diperbarui.
        $idTugasSprintBerjalan = [];
        foreach ($jadwalTetap as $blokTetap) {
            if (
                ($blokTetap['status'] ?? null) === 'berjalan' &&
                strtolower((string) ($blokTetap['jenis_pekerjaan'] ?? '')) === 'sprint' &&
                isset($blokTetap['tugas_id'])
            ) {
                $idTugasSprintBerjalan[(string) $blokTetap['tugas_id']] = true;
                $this->tugasController->perbaruiStatusPenjadwalan(
                    $request,
                    $blokTetap['tugas_id'],
                    'terjadwal'
                );
            }
        }

        $tugasAktif = array_values(array_filter(
            $daftarTugas,
            fn (array $tugas): bool =>
                ($tugas['status'] ?? null) !== 'selesai' &&
                (int) ($tugas['sisa_estimasi_menit'] ?? 0) > 0 &&
                !isset($idTugasSprintBerjalan[(string) ($tugas['id'] ?? '')])
        ));

        if ($tugasAktif === []) {
            $request->session()->put('jadwal_uji', $jadwalTetap);
            $this->simpanSignatureJadwal($request);
            $request->session()->forget('jadwal_perlu_dihitung_ulang_uji');

            return [
                'pesan' => 'Belum ada tugas aktif yang perlu dijadwalkan',
                'jumlah_blok_dibuat' => 0,
                'data' => $jadwalTetap,
                'belum_terjadwalkan' => [],
            ];
        }

        if (!$this->ketersediaanController->adaKetersediaan($request)) {
            $belumTerjadwalkan = array_map(
                fn (array $tugas): array => $this->buatAlasanBelumTerjadwal(
                    $tugas,
                    'Ketersediaan waktu belum diatur.'
                ),
                $tugasAktif
            );

            $request->session()->put('jadwal_uji', $jadwalTetap);
            $this->simpanSignatureJadwal($request);
            $request->session()->forget('jadwal_perlu_dihitung_ulang_uji');

            return [
                'pesan' => 'Pengguna belum mengatur ketersediaan waktu',
                'jumlah_blok_dibuat' => 0,
                'data' => $jadwalTetap,
                'belum_terjadwalkan' => $belumTerjadwalkan,
            ];
        }

        $slotPerTanggal = $this->siapkanSlotPerTanggal(
            $request,
            $tugasAktif,
            $jadwalTetap
        );

        $blokBaru = [];
        $belumTerjadwalkan = [];
        $idBerikutnya = $this->idBerikutnya($jadwalLama);

        foreach ($tugasAktif as $tugas) {
            $idTugas = $tugas['id'] ?? null;
            $sisaEstimasi = (int) ($tugas['sisa_estimasi_menit'] ?? 0);
            $deadline = $this->waktuDeadline($tugas['deadline'] ?? null);
            $jenisPekerjaan = strtolower((string) ($tugas['jenis_pekerjaan'] ?? 'flexible'));

            if ($idTugas === null || $deadline === null || $sisaEstimasi <= 0) {
                $belumTerjadwalkan[] = $this->buatAlasanBelumTerjadwal(
                    $tugas,
                    'Data tugas belum lengkap untuk proses penjadwalan.'
                );
                continue;
            }

            if ($jenisPekerjaan === 'sprint') {
                $hasil = $this->jadwalkanSprint(
                    $tugas,
                    $slotPerTanggal,
                    $deadline,
                    $idBerikutnya
                );
                $alokasiFokus = $hasil['durasi_fokus'];

                if ($hasil['blok'] !== null) {
                    $blokBaru[] = $hasil['blok'];
                    $idBerikutnya++;
                }
            } else {
                $hasil = $this->jadwalkanFlexible(
                    $tugas,
                    $slotPerTanggal,
                    $deadline,
                    $idBerikutnya
                );
                $alokasiFokus = $hasil['durasi_fokus'];

                foreach ($hasil['blok'] as $blok) {
                    $blokBaru[] = $blok;
                    $idBerikutnya++;
                }
            }

            if ($alokasiFokus >= $sisaEstimasi) {
                $statusTugas = 'terjadwal';
            } elseif (
                $deadline < time() ||
                $alokasiFokus > 0 ||
                ($tugas['rasio_beban_persen'] ?? 0) >= 100
            ) {
                $statusTugas = 'berisiko_deadline';
            } else {
                $statusTugas = 'belum_terjadwalkan';
            }

            $this->tugasController->perbaruiStatusPenjadwalan(
                $request,
                $idTugas,
                $statusTugas
            );

            if ($alokasiFokus < $sisaEstimasi) {
                $belumTerjadwalkan[] = $this->buatAlasanBelumTerjadwal(
                    $tugas,
                    $alokasiFokus > 0
                        ? 'Sebagian estimasi dapat dijadwalkan, tetapi seluruh kebutuhan fokus belum tertampung.'
                        : 'Tidak ditemukan slot yang cukup sebelum deadline.'
                );
            }
        }

        $hasilAkhir = array_merge($jadwalTetap, $blokBaru);
        usort($hasilAkhir, fn (array $a, array $b): int =>
            [$a['tanggal'] ?? '', $a['jam_mulai'] ?? ''] <=>
            [$b['tanggal'] ?? '', $b['jam_mulai'] ?? '']
        );

        $request->session()->put('jadwal_uji', $hasilAkhir);
        $this->simpanSignatureJadwal($request);
        $request->session()->forget('jadwal_perlu_dihitung_ulang_uji');

        return [
            'pesan' => 'Rekomendasi jadwal berhasil dihitung ulang',
            'jumlah_blok_dibuat' => count($blokBaru),
            'data' => $hasilAkhir,
            'belum_terjadwalkan' => $belumTerjadwalkan,
        ];
    }

    private function siapkanSlotPerTanggal(
        Request $request,
        array $daftarTugas,
        array $jadwalTetap
    ): array {
        $timestampDeadlineTerjauh = 0;

        foreach ($daftarTugas as $tugas) {
            $deadline = $this->waktuDeadline($tugas['deadline'] ?? null);
            if ($deadline !== null) {
                $timestampDeadlineTerjauh = max($timestampDeadlineTerjauh, $deadline);
            }
        }

        $slotPerTanggal = [];
        if ($timestampDeadlineTerjauh === 0) {
            return $slotPerTanggal;
        }

        $tanggalMulai = new \DateTimeImmutable(date('Y-m-d'));
        $tanggalAkhir = new \DateTimeImmutable(date('Y-m-d', $timestampDeadlineTerjauh));

        for ($tanggal = $tanggalMulai; $tanggal <= $tanggalAkhir; $tanggal = $tanggal->modify('+1 day')) {
            $tanggalString = $tanggal->format('Y-m-d');
            $slot = $this->ketersediaanController->ambilSlotHarian(
                $request,
                $tanggalString,
                $jadwalTetap
            );

            if ($slot !== []) {
                $slotPerTanggal[$tanggalString] = $slot;
            }
        }

        return $slotPerTanggal;
    }

    private function jadwalkanSprint(
        array $tugas,
        array &$slotPerTanggal,
        int $deadline,
        int $idJadwal
    ): array {
        $sisaEstimasi = (int) $tugas['sisa_estimasi_menit'];
        $durasiBlok = $this->hitungDurasiBlokSprint($sisaEstimasi);

        foreach ($slotPerTanggal as $tanggal => &$daftarSlot) {
            foreach ($daftarSlot as $index => $slot) {
                $awal = strtotime($tanggal . ' ' . $slot['jam_mulai']);
                $akhirSlot = strtotime($tanggal . ' ' . $slot['jam_selesai']);
                if ($awal === false || $akhirSlot === false) {
                    continue;
                }

                $akhir = $awal + ($durasiBlok * 60);
                if ($akhir > $akhirSlot || $akhir > $deadline) {
                    continue;
                }

                $blok = $this->buatBlokJadwal(
                    $tugas,
                    $idJadwal,
                    $tanggal,
                    $awal,
                    $akhir,
                    $sisaEstimasi,
                    $durasiBlok
                );

                if ($akhir < $akhirSlot) {
                    $daftarSlot[$index]['jam_mulai'] = date('H:i', $akhir);
                    $daftarSlot[$index]['durasi_menit'] = (int) floor(
                        ($akhirSlot - $akhir) / 60
                    );
                } else {
                    unset($daftarSlot[$index]);
                }
                $daftarSlot = array_values($daftarSlot);

                return ['blok' => $blok, 'durasi_fokus' => $sisaEstimasi];
            }
        }
        unset($daftarSlot);

        return ['blok' => null, 'durasi_fokus' => 0];
    }

    private function jadwalkanFlexible(
        array $tugas,
        array &$slotPerTanggal,
        int $deadline,
        int $idJadwalAwal
    ): array {
        $sisa = (int) $tugas['sisa_estimasi_menit'];
        $durasiTerjadwal = 0;
        $blok = [];
        $idJadwal = $idJadwalAwal;

        foreach ($slotPerTanggal as $tanggal => &$daftarSlot) {
            foreach ($daftarSlot as $index => &$slot) {
                if ($sisa <= 0) {
                    break 2;
                }

                $awal = strtotime($tanggal . ' ' . $slot['jam_mulai']);
                $akhirSlot = strtotime($tanggal . ' ' . $slot['jam_selesai']);
                if ($awal === false || $akhirSlot === false || $awal >= $deadline) {
                    continue;
                }

                while ($sisa > 0) {
                    $menitTersedia = (int) floor(($akhirSlot - $awal) / 60);
                    $durasiFokus = min(25, $sisa);
                    if ($menitTersedia < $durasiFokus) {
                        break;
                    }

                    $akhir = $awal + ($durasiFokus * 60);
                    if ($akhir > $deadline) {
                        break;
                    }

                    $blok[] = $this->buatBlokJadwal(
                        $tugas,
                        $idJadwal,
                        $tanggal,
                        $awal,
                        $akhir,
                        $durasiFokus,
                        $durasiFokus
                    );
                    $idJadwal++;
                    $sisa -= $durasiFokus;
                    $durasiTerjadwal += $durasiFokus;
                    $awal = $akhir;

                    if ($sisa > 0) {
                        $awal += 5 * 60;
                    }
                }

                if ($awal >= $akhirSlot) {
                    unset($daftarSlot[$index]);
                } else {
                    $slot['jam_mulai'] = date('H:i', $awal);
                    $slot['durasi_menit'] = (int) floor(($akhirSlot - $awal) / 60);
                }
            }
            unset($slot);
            $daftarSlot = array_values($daftarSlot);
        }
        unset($daftarSlot);

        return ['blok' => $blok, 'durasi_fokus' => $durasiTerjadwal];
    }

    private function buatBlokJadwal(
        array $tugas,
        int $id,
        string $tanggal,
        int $waktuMulai,
        int $waktuSelesai,
        int $durasiFokus,
        int $durasiBlok
    ): array {
        return [
            'id' => $id,
            'tugas_id' => $tugas['id'],
            'judul' => $tugas['judul'],
            'tanggal' => $tanggal,
            'jam_mulai' => date('H:i', $waktuMulai),
            'jam_selesai' => date('H:i', $waktuSelesai),
            'durasi_fokus_menit' => $durasiFokus,
            'durasi_blok_menit' => $durasiBlok,
            'jenis_pekerjaan' => strtolower((string) ($tugas['jenis_pekerjaan'] ?? 'flexible')),
            'prioritas' => $tugas['prioritas'] ?? 'rendah',
            'status' => 'terjadwal',
            'dibuat_pada' => now()->toDateTimeString(),
        ];
    }

    private function hitungDurasiBlokSprint(int $durasiFokus): int
    {
        if ($durasiFokus <= 0) {
            return 0;
        }

        $jumlahSesi = (int) ceil($durasiFokus / 25);
        $jumlahJeda = max(0, $jumlahSesi - 1);

        return $durasiFokus + ($jumlahJeda * 5);
    }

    private function sinkronkanStatusJadwal(Request $request): array
    {
        $jadwal = $request->session()->get('jadwal_uji', []);
        $jadwal = is_array($jadwal) ? array_values(array_filter($jadwal, 'is_array')) : [];
        $sekarang = time();
        $berubah = false;

        foreach ($jadwal as &$blok) {
            if (!in_array($blok['status'] ?? null, ['terjadwal', 'berjalan'], true)) {
                continue;
            }

            $mulai = strtotime(($blok['tanggal'] ?? '') . ' ' . ($blok['jam_mulai'] ?? ''));
            $selesai = strtotime(($blok['tanggal'] ?? '') . ' ' . ($blok['jam_selesai'] ?? ''));
            if ($mulai === false || $selesai === false) {
                continue;
            }

            $tugas = isset($blok['tugas_id'])
                ? $this->tugasController->ambilTugasById($request, $blok['tugas_id'])
                : null;

            if (($tugas['status'] ?? null) === 'selesai') {
                $blok['status'] = 'selesai';
                $berubah = true;
            } elseif ($selesai <= $sekarang) {
                $blok['status'] = 'terlewat';
                $berubah = true;
                $request->session()->put('jadwal_perlu_dihitung_ulang_uji', true);
            } elseif ($mulai <= $sekarang && $sekarang < $selesai) {
                if (($blok['status'] ?? null) !== 'berjalan') {
                    $blok['status'] = 'berjalan';
                    $berubah = true;
                }
            }
        }
        unset($blok);

        if ($berubah) {
            $request->session()->put('jadwal_uji', $jadwal);
        }

        return $jadwal;
    }

    private function buatSignatureInputJadwal(Request $request): string
    {
        $tugas = $request->session()->get('tugas_uji', []);
        $ketersediaan = $request->session()->get('ketersediaan_uji', []);

        return hash('sha256', serialize([
            is_array($tugas) ? $tugas : [],
            is_array($ketersediaan) ? $ketersediaan : [],
        ]));
    }

    private function simpanSignatureJadwal(Request $request): void
    {
        $request->session()->put(
            'jadwal_signature_uji',
            $this->buatSignatureInputJadwal($request)
        );
    }

    private function waktuDeadline(mixed $deadline): ?int
    {
        if (!is_string($deadline) || trim($deadline) === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
            $deadline .= ' 23:59:59';
        }

        $timestamp = strtotime($deadline);
        return $timestamp === false ? null : $timestamp;
    }

    private function idBerikutnya(array $jadwal): int
    {
        $idTerbesar = 0;
        foreach ($jadwal as $blok) {
            $idTerbesar = max($idTerbesar, (int) ($blok['id'] ?? 0));
        }

        return $idTerbesar + 1;
    }

    private function buatAlasanBelumTerjadwal(array $tugas, string $alasan): array
    {
        return [
            'tugas_id' => $tugas['id'] ?? null,
            'judul' => $tugas['judul'] ?? null,
            'alasan' => $alasan,
        ];
    }
}

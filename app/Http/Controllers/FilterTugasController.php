<?php
/**
 * Controller untuk menyaring daftar tugas pengguna.
 *
 * Penyaringan yang disediakan:
 * - Status tugas.
 * - Kategori atau mata kuliah.
 * - Jenis pengerjaan (Sprint atau Flexible).
 *
 * Data tugas masih dibaca dari Session sementara. Controller ini tidak
 * membuat, memperbarui, atau menghapus data tugas.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FilterTugasController extends Controller
{
    /**
     * Menampilkan daftar tugas setelah filter diterapkan.
     *
     * Filter dibaca dari query string:
     * ?status=belum_selesai&kategori=Matematika&jenis_pekerjaan=sprint
     */
    public function index(Request $request): JsonResponse
    {
        $daftarTugas = $request->session()->get('tugas_uji', []);
        $daftarTugas = is_array($daftarTugas) ? $daftarTugas : [];

        // Kategori dapat dikirim dengan nama parameter kategori atau mata_kuliah.
        $status = $this->normalisasiFilter($request->query('status'));
        $kategori = $this->normalisasiFilter(
            $request->query('kategori', $request->query('mata_kuliah'))
        );
        $jenisPekerjaan = $this->normalisasiFilter(
            $request->query('jenis_pekerjaan')
        );

        $hasilFilter = array_filter(
            $daftarTugas,
            function ($tugas) use ($status, $kategori, $jenisPekerjaan) {
                if (!is_array($tugas)) {
                    return false;
                }

                // Filter berdasarkan status tugas.
                if (!$this->sesuaiFilter($status, $tugas['status'] ?? null)) {
                    return false;
                }

                // Data tugas dapat menggunakan field kategori atau mata_kuliah.
                $kategoriTugas = $tugas['kategori']
                    ?? $tugas['mata_kuliah']
                    ?? null;

                if (!$this->sesuaiFilter($kategori, $kategoriTugas)) {
                    return false;
                }

                // Filter berdasarkan jenis pengerjaan.
                if (!$this->sesuaiFilter(
                    $jenisPekerjaan,
                    $tugas['jenis_pekerjaan'] ?? null
                )) {
                    return false;
                }

                return true;
            }
        );

        $hasilFilter = array_values($hasilFilter);

        return response()->json([
            'pesan' => 'Daftar tugas berhasil difilter',
            'filter' => [
                'status' => $status,
                'kategori' => $kategori,
                'jenis_pekerjaan' => $jenisPekerjaan
            ],
            'jumlah_hasil' => count($hasilFilter),
            'data' => $hasilFilter
        ]);
    }

    /**
     * Mengubah nilai filter menjadi string yang dapat dibandingkan.
     */
    private function normalisasiFilter(mixed $nilai): ?string
    {
        if (!is_scalar($nilai)) {
            return null;
        }

        $nilai = trim((string) $nilai);

        return $nilai === '' ? null : $nilai;
    }

    /**
     * Membandingkan nilai filter dengan nilai pada data tugas.
     * Filter yang tidak diisi berarti tidak membatasi hasil.
     */
    private function sesuaiFilter(?string $filter, mixed $nilai): bool
    {
        if ($filter === null) {
            return true;
        }

        if (!is_scalar($nilai)) {
            return false;
        }

        return strcasecmp($filter, trim((string) $nilai)) === 0;
    }
}

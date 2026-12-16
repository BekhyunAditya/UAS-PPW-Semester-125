<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\HttpError;
use App\Core\Input;
use App\Core\Response;
use App\Middleware\Auth;
use App\Middleware\Session;
use App\Services\PengajuanService;
use App\Services\SesiService;
use PDO;

final class ApiController
{
    private readonly PengajuanService $applications;
    private readonly SesiService $sessions;

    public function __construct(PDO $db, private readonly ?array $actor)
    {
        $this->applications = new PengajuanService($db);
        $this->sessions = new SesiService($db);
    }

    public function create(): void
    {
        $actor = Auth::requireRole($this->actor, ['MAHASISWA']);
        $input = $this->input();
        $type = $input['jenis_layanan'] ?? '';
        if ($type === 'PAKET_MODUL') {
            $this->requireNumbers($input, ['modul_id', 'jumlah_modul']);
        } elseif (in_array($type, ['KONSULTASI', 'TUTORING'], true)) {
            $fields = [];
            foreach (['modul_id', 'jumlah_modul'] as $key) {
                if (array_key_exists($key, $input)) {
                    $fields[$key] = 'Isian ini hanya berlaku untuk paket modul.';
                }
            }
            if ($fields !== []) {
                throw new HttpError(422, 'INPUT_TIDAK_VALID', 'Periksa isian.', $fields);
            }
        }
        $result = $this->applications->create($actor, $input);
        header('Location: ' . \url('/api/pengajuan/' . $result['id']));
        Response::json(['data' => $result], 201);
    }

    public function detail(string $rawId): void
    {
        $actor = Auth::requireRole($this->actor, ['MAHASISWA', 'DOSEN', 'ADMIN_MASTER']);
        session_write_close();
        $result = $this->applications->detail($actor, Input::id($rawId));
        // Atribut kontrol tombol dan detail presentasi hanya diperlukan oleh PHP Views.
        unset($result['can_cancel']);
        if (isset($result['sesi'])) {
            unset($result['sesi']['can_catat'], $result['sesi']['can_cancel']);
        }
        Response::json(['data' => $result]);
    }

    public function transitionApplication(string $rawId): void
    {
        $actor = Auth::requireRole($this->actor, ['MAHASISWA', 'ADMIN_MASTER']);
        $id = Input::id($rawId);
        $input = $this->input();
        if (($input['aksi'] ?? '') === 'JADWALKAN' && $actor['peran'] === 'ADMIN_MASTER') {
            $this->requireNumbers($input, ['mentor_id', 'durasi_rencana_menit']);
        }
        $result = $this->applications->transition($actor, $id, $input);
        Response::json(['data' => $result]);
    }

    public function transitionSession(string $rawId): void
    {
        $actor = Auth::requireRole($this->actor, ['DOSEN', 'ADMIN_MASTER']);
        $id = Input::id($rawId);
        $input = $this->input();
        if (($input['aksi'] ?? '') === 'CATAT_TERLAKSANA' && $actor['peran'] === 'DOSEN') {
            $this->requireNumbers($input, ['durasi_aktual_menit']);
        } elseif (($input['aksi'] ?? '') === 'TUTUP_SESI' && $actor['peran'] === 'ADMIN_MASTER') {
            $this->requireNumbers($input, [], ['faktor_kesulitan']);
        }
        $result = $this->sessions->transition($actor, $id, $input);
        Response::json(['data' => $result]);
    }

    private function input(): array
    {
        Session::verify($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        // Operasi bisnis tidak menulis sesi PHP. Lepaskan lock cookie sebelum menunggu database.
        session_write_close();
        $mime = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
        if ($mime !== 'application/json') {
            throw new HttpError(400, 'JSON_RUSAK', 'Gunakan Content-Type: application/json.');
        }
        $body = file_get_contents('php://input', false, null, 0, 65537);
        if ($body === false || strlen($body) > 65536) {
            throw new HttpError(400, 'JSON_RUSAK', 'Body JSON melebihi batas 64 KiB.');
        }
        return Input::json($body);
    }

    private function requireNumbers(array $input, array $integers, array $decimals = []): void
    {
        $fields = [];
        foreach ($integers as $key) {
            if (array_key_exists($key, $input) && !is_int($input[$key])) {
                $fields[$key] = 'Gunakan bilangan bulat JSON.';
            }
        }
        foreach ($decimals as $key) {
            if (array_key_exists($key, $input) && !is_int($input[$key]) && !is_float($input[$key])) {
                $fields[$key] = 'Gunakan angka JSON.';
            }
        }
        if ($fields !== []) {
            throw new HttpError(422, 'INPUT_TIDAK_VALID', 'Periksa isian.', $fields);
        }
    }
}

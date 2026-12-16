<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AttachmentFile;
use App\Models\AttachmentModel;
use App\Models\HonorModel;
use PDO;

final class HonorService extends DomainService
{
    private readonly HonorModel $honors;
    private readonly AttachmentModel $attachments;

    public function __construct(PDO $db)
    {
        parent::__construct($db);
        $this->honors = new HonorModel($db);
        $this->attachments = new AttachmentModel($db);
    }

    public static function calculate(int $rate, int $minutes, int $factorPercent): int
    {
        return intdiv($rate * $minutes * $factorPercent + 3000, 6000);
    }

    public function listing(array $actor, ?string $status = null, array $filters = []): array
    {
        self::role($actor, self::ADMIN, self::LECTURER);
        if ($status && !in_array($status,['BELUM_DIBAYAR','SUDAH_DIBAYAR'],true)) \App\Validators\DomainInput::invalid('status','Status pembayaran tidak valid.');
        $mentor=$actor['peran']===self::LECTURER ? (int)$actor['id'] : (!empty($filters['dosen_id']) ? \App\Validators\DomainInput::integer($filters,'dosen_id','Dosen',1,4294967295) : null);
        foreach (['dari','sampai'] as $key) {
            if (!empty($filters[$key]) && (!is_string($filters[$key]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$filters[$key]) || !($date=\DateTimeImmutable::createFromFormat('!Y-m-d',$filters[$key])) || $date->format('Y-m-d')!==$filters[$key])) \App\Validators\DomainInput::invalid($key,'Gunakan tanggal yang valid.');
        }
        if (!empty($filters['dari']) && !empty($filters['sampai']) && $filters['dari']>$filters['sampai']) \App\Validators\DomainInput::invalid('sampai','Tanggal akhir mendahului tanggal awal.');
        $zone=new \DateTimeZone('Asia/Jakarta'); $utc=new \DateTimeZone('UTC');
        $from=!empty($filters['dari']) ? (new \DateTimeImmutable($filters['dari'].' 00:00:00',$zone))->setTimezone($utc)->format('Y-m-d H:i:s') : null;
        $to=!empty($filters['sampai']) ? (new \DateTimeImmutable($filters['sampai'].' 00:00:00',$zone))->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s') : null;
        return array_map(self::present(...), $this->honors->listing($status,$mentor,$from,$to));
    }

    public function detail(array $actor, int $id): array
    {
        self::role($actor, self::ADMIN, self::LECTURER);
        $row = $this->honors->detail($id) ?? self::missing('Honor');
        if ($actor['peran']===self::LECTURER && (int)$row['mentor_id']!==(int)$actor['id']) self::forbidden('Anda hanya dapat melihat honor sendiri.');
        return self::present($row);
    }

    public function pay(array $actor, int $id, array $input = [], ?AttachmentFile $proof = null): array
    {
        self::role($actor, self::ADMIN);
        $note=\App\Validators\DomainInput::text($input,'catatan_pembayaran','Catatan pembayaran',500,false);
        return AttachmentFile::save($proof, fn(?array $file): array => $this->transaction(function () use ($id, $actor, $note, $file): array {
            $honor = $this->honors->lock($id) ?? self::missing('Honor');
            if ($honor['status'] !== 'BELUM_DIBAYAR') {
                self::conflict('Honor sudah dibayar.');
            }
            $this->honors->pay($id, (int) $actor['id'], $note);
            $previous = $this->attachments->replace(AttachmentModel::HONOR, $id, $file);
            if (class_exists(AuditService::class)) (new AuditService($this->db))->record($actor,'BAYAR_HONOR','honor',$id,['status'=>'SUDAH_DIBAYAR']);
            return [$this->detail($actor, $id), $previous];
        }));
    }

    public function uploadProof(array $actor, int $id, AttachmentFile $proof): void
    {
        self::role($actor, self::ADMIN);
        AttachmentFile::save($proof, fn(array $file): array => $this->transaction(function () use ($actor, $id, $file): array {
            $honor = $this->honors->lock($id) ?? self::missing('Honor');
            if ($honor['status'] !== 'SUDAH_DIBAYAR') {
                self::conflict('Catat pembayaran honor terlebih dahulu.');
            }
            $previous = $this->attachments->replace(AttachmentModel::HONOR, $id, $file);
            (new AuditService($this->db))->record($actor, 'UNGGAH_BUKTI_HONOR', 'honor', $id);
            return [null, $previous];
        }));
    }

    private static function present(array $row): array
    {
        foreach (['id', 'sesi_id', 'pengajuan_id', 'durasi_aktual_menit', 'tarif_snapshot', 'nominal_rupiah'] as $key) {
            $row[$key] = (int) $row[$key];
        }
        $row['dicairkan_oleh_id'] = $row['dicairkan_oleh_id'] === null ? null : (int) $row['dicairkan_oleh_id'];
        $row['jadwal_mulai'] = self::jakartaTime($row['jadwal_mulai']);
        return $row;
    }
}

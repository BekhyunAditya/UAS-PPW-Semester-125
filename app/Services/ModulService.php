<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AttachmentFile;
use App\Models\AttachmentModel;
use App\Models\ModulModel;
use App\Validators\DomainInput;
use PDO;
use PDOException;

final class ModulService extends DomainService
{
    private readonly ModulModel $modules;
    private readonly AttachmentModel $attachments;

    public function __construct(PDO $db)
    {
        parent::__construct($db);
        $this->modules = new ModulModel($db);
        $this->attachments = new AttachmentModel($db);
    }

    public function listing(bool $onlyActive = true, ?array $actor = null): array
    {
        if (!$onlyActive) {
            self::role($actor ?? [], 'DOSEN', 'ADMIN_MASTER');
        }
        $owner = !$onlyActive && ($actor['peran'] ?? '') === 'DOSEN' ? (int)$actor['id'] : null;
        $rows = array_map(self::present(...), $this->modules->listing($onlyActive, $owner));
        return $onlyActive ? array_map(self::publicModule(...), $rows) : $rows;
    }

    public function detail(int $id, ?array $actor = null): array
    {
        $module = self::present($this->modules->detail($id) ?? self::missing('Modul'));
        if ($actor === null) {
            if ($module['aktif'] !== 1 || $module['kategori_aktif'] !== 1) self::missing('Modul');
            return self::publicModule($module);
        }
        self::authorize($actor, $module);
        $module['mutasi'] = $this->modules->mutations($id);
        $module['can_delete'] = $module['stok_fisik'] === 0 && !$this->modules->hasHistory($id);
        $module['can_deactivate'] = !$this->modules->hasOpenApplications($id);
        return $module;
    }

    public function create(array $actor, array $input, ?AttachmentFile $pdf = null): array
    {
        self::role($actor, 'DOSEN', 'ADMIN_MASTER');
        [$code, $title, $active, $course, $description] = self::masterInput($input + ['aktif' => 1]);

        try {
            return AttachmentFile::save($pdf, fn(?array $file): array => $this->transaction(function () use ($actor, $code, $title, $active, $course, $description, $file): array {
                $this->validateCourse($course, $active === 1);
                $id=$this->modules->create($code, $title, $active, $course, $description, (int)$actor['id']);
                $this->attachments->replace(AttachmentModel::MODULE, $id, $file);
                $this->audit($actor,'TAMBAH_MODUL',$id);
                return [$this->detail($id, $actor), null];
            }));
        } catch (PDOException $error) {
            self::rejectDuplicateCode($error);
        }
    }

    public function update(array $actor, int $id, array $input, ?AttachmentFile $pdf = null): array
    {
        self::role($actor, 'DOSEN', 'ADMIN_MASTER');
        [$code, $title, $active, $course, $description] = self::masterInput($input);

        try {
            return AttachmentFile::save($pdf, fn(?array $file): array => $this->transaction(function () use ($actor, $id, $code, $title, $active, $course, $description, $file): array {
                $module = $this->modules->lock($id) ?? self::missing('Modul');
                self::authorize($actor, $module);
                $this->validateCourse($course, $active === 1);
                if ((int) $module['aktif'] === 1 && $active === 0 && $this->modules->hasOpenApplications($id)) {
                    self::conflict('Selesaikan atau batalkan pengajuan aktif sebelum menonaktifkan modul.');
                }
                $this->modules->update($id, $code, $title, $active, $course, $description);
                $previous = $this->attachments->replace(AttachmentModel::MODULE, $id, $file);
                $this->audit($actor,'UBAH_MODUL',$id);
                return [$this->detail($id, $actor), $previous];
            }));
        } catch (PDOException $error) {
            self::rejectDuplicateCode($error);
        }
    }

    public function delete(array $actor, int $id): void
    {
        self::role($actor, 'DOSEN', 'ADMIN_MASTER');
        $previous = $this->transaction(function () use ($actor, $id): ?string {
            $module = $this->modules->lock($id) ?? self::missing('Modul');
            self::authorize($actor, $module);
            if ((int) $module['stok_fisik'] !== 0 || $this->modules->hasHistory($id)) {
                self::conflict('Modul hanya dapat dihapus jika saldonya nol dan belum memiliki riwayat.');
            }
            $pdf = $this->attachments->find(AttachmentModel::MODULE, $id);
            $this->modules->delete($id);
            $this->audit($actor,'HAPUS_MODUL',$id);
            return $pdf['storage_key'] ?? null;
        });
        AttachmentFile::remove($previous);
    }

    public function receive(array $actor, int $id, array $input): array
    {
        self::role($actor, 'DOSEN', 'ADMIN_MASTER');
        $quantity = DomainInput::integer($input, 'jumlah', 'Jumlah', 1, 4294967295);
        $ref = strtolower(DomainInput::text($input, 'ref_masuk', 'Referensi penerimaan', 36));
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $ref)) {
            DomainInput::invalid('ref_masuk', 'Referensi penerimaan tidak valid. Muat ulang formulir.');
        }
        try {
            return $this->transaction(function () use ($actor, $id, $quantity, $ref): array {
                $module = $this->modules->lock($id) ?? self::missing('Modul');
                self::authorize($actor, $module);
                if ((int) $module['stok_fisik'] + $quantity > 4294967295) {
                    DomainInput::invalid('jumlah', 'Penerimaan melebihi batas kapasitas penyimpanan saldo.');
                }
                $this->modules->receive($id, $quantity, $ref, (int) $actor['id']);
                $this->audit($actor,'STOK_MASUK',$id);
                return $this->detail($id, $actor);
            });
        } catch (PDOException $error) {
            if (self::duplicate($error)) {
                self::conflict('Penerimaan dengan referensi ini sudah dicatat.');
            }
            throw $error;
        }
    }

    private static function masterInput(array $input): array
    {
        return [
            strtoupper(DomainInput::text($input, 'kode', 'Kode modul', 24)),
            DomainInput::text($input, 'judul', 'Judul modul', 120),
            DomainInput::integer($input, 'aktif', 'Status aktif', 0, 1),
            DomainInput::integer($input, 'mata_kuliah_id', 'Mata kuliah', 1, 4294967295),
            DomainInput::text($input, 'deskripsi', 'Deskripsi materi', 5000, false),
        ];
    }

    private static function rejectDuplicateCode(PDOException $error): never
    {
        if (self::duplicate($error)) {
            DomainInput::invalid('kode', 'Kode modul sudah digunakan.');
        }
        throw $error;
    }

    private static function present(array $module): array
    {
        foreach (['id', 'stok_fisik', 'stok_terreservasi', 'stok_tersedia', 'aktif', 'mata_kuliah_id', 'semester_id', 'semester_nomor', 'kategori_aktif'] as $key) {
            $module[$key] = (int) $module[$key];
        }
        $module['pembuat_id'] = $module['pembuat_id'] === null ? null : (int)$module['pembuat_id'];
        return $module;
    }

    private static function authorize(array $actor, array $module): void
    {
        self::role($actor, 'DOSEN', 'ADMIN_MASTER');
        if ($actor['peran'] === 'DOSEN' && (int)($module['pembuat_id'] ?? 0) !== (int)$actor['id']) {
            self::forbidden('Dosen hanya dapat mengelola modul yang dibuatnya sendiri.');
        }
    }

    private function validateCourse(int $id, bool $mustBeActive): void
    {
        $statement = $this->db->prepare('SELECT k.aktif, s.aktif AS semester_aktif FROM mata_kuliah k
            JOIN semester s ON s.id=k.semester_id WHERE k.id=? FOR UPDATE');
        $statement->execute([$id]);
        $course = $statement->fetch();
        if (!$course || ($mustBeActive && ((int)$course['aktif'] !== 1 || (int)$course['semester_aktif'] !== 1))) {
            DomainInput::invalid('mata_kuliah_id', 'Pilih mata kuliah dan semester yang aktif.');
        }
    }

    private function audit(array $actor,string $action,int $id): void
    {
        $this->db->prepare('INSERT INTO audit_log(aktor_id,aksi,objek,objek_id,dibuat_pada) VALUES(?,?,\'modul\',?,UTC_TIMESTAMP())')
            ->execute([(int)$actor['id'],$action,$id]);
    }

    public static function publicModule(array $module): array
    {
        return array_intersect_key($module, array_flip(['id','kode','judul','mata_kuliah_id','mata_kuliah_nama',
            'mata_kuliah_kode','semester_id','semester_nomor','semester_nama','deskripsi','stok_tersedia','aktif','dibuat_pada']));
    }
}

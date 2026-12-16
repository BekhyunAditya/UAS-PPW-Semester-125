<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ModulModel;
use App\Validators\DomainInput;
use PDO;
use PDOException;

final class ModulService extends DomainService
{
    private readonly ModulModel $modules;

    public function __construct(PDO $db)
    {
        parent::__construct($db);
        $this->modules = new ModulModel($db);
    }

    public function listing(bool $onlyActive = true): array
    {
        return array_map(self::present(...), $this->modules->listing($onlyActive));
    }

    public function detail(int $id): array
    {
        $module = self::present($this->modules->detail($id) ?? self::missing('Modul'));
        $module['mutasi'] = $this->modules->mutations($id);
        $module['can_delete'] = $module['stok_fisik'] === 0 && !$this->modules->hasHistory($id);
        $module['can_deactivate'] = !$this->modules->hasOpenApplications($id);
        return $module;
    }

    public function create(array $actor, array $input): array
    {
        self::role($actor, self::OPERATIONS);
        [$code, $title, $active] = self::masterInput($input + ['aktif' => 1]);

        try {
            return $this->transaction(function () use ($code, $title, $active): array {
                return $this->detail($this->modules->create($code, $title, $active));
            });
        } catch (PDOException $error) {
            self::rejectDuplicateCode($error);
        }
    }

    public function update(array $actor, int $id, array $input): array
    {
        self::role($actor, self::OPERATIONS);
        [$code, $title, $active] = self::masterInput($input);

        try {
            return $this->transaction(function () use ($id, $code, $title, $active): array {
                $module = $this->modules->lock($id) ?? self::missing('Modul');
                if ((int) $module['aktif'] === 1 && $active === 0 && $this->modules->hasOpenApplications($id)) {
                    self::conflict('Selesaikan atau batalkan pengajuan aktif sebelum menonaktifkan modul.');
                }
                $this->modules->update($id, $code, $title, $active);
                return $this->detail($id);
            });
        } catch (PDOException $error) {
            self::rejectDuplicateCode($error);
        }
    }

    public function delete(array $actor, int $id): void
    {
        self::role($actor, self::OPERATIONS);
        $pdfs = new PdfAttachmentService($this->db);
        $storageKey = $this->transaction(function () use ($id, $pdfs): ?string {
            $module = $this->modules->lock($id) ?? self::missing('Modul');
            if ((int) $module['stok_fisik'] !== 0 || $this->modules->hasHistory($id)) {
                self::conflict('Modul hanya dapat dihapus jika saldonya nol dan belum memiliki riwayat.');
            }
            $storageKey = $pdfs->moduleStorageKey($id);
            $this->modules->delete($id);
            return $storageKey;
        });
        $pdfs->removeStoredFile($storageKey);
    }

    public function receive(array $actor, int $id, array $input): array
    {
        self::role($actor, self::OPERATIONS);
        $quantity = DomainInput::integer($input, 'jumlah', 'Jumlah', 1, 4294967295);
        $ref = strtolower(DomainInput::text($input, 'ref_masuk', 'Referensi penerimaan', 36));
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $ref)) {
            DomainInput::invalid('ref_masuk', 'Referensi penerimaan tidak valid. Muat ulang formulir.');
        }
        try {
            return $this->transaction(function () use ($actor, $id, $quantity, $ref): array {
                $module = $this->modules->lock($id) ?? self::missing('Modul');
                if ((int) $module['stok_fisik'] + $quantity > 4294967295) {
                    DomainInput::invalid('jumlah', 'Penerimaan melebihi batas kapasitas penyimpanan saldo.');
                }
                $this->modules->receive($id, $quantity, $ref, (int) $actor['id']);
                return $this->detail($id);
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
        foreach (['id', 'stok_fisik', 'stok_terreservasi', 'stok_tersedia', 'aktif'] as $key) {
            $module[$key] = (int) $module[$key];
        }
        return $module;
    }
}

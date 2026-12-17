<?php
declare(strict_types=1);

namespace App\Models;

final class AttachmentModel extends Model
{
    public const MODULE = 'modul_pdf';
    public const HONOR = 'honor_bukti';

    public function find(string $table, int $id): ?array
    {
        return $this->one("SELECT storage_key, mime FROM `$table` WHERE record_id = ?", [$id]);
    }

    public function existingIds(string $table, array $ids): array
    {
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }
        $params = implode(', ', array_fill(0, count($ids), '?'));
        $rows = $this->rows("SELECT record_id FROM `$table` WHERE record_id IN ($params)", $ids);
        return array_fill_keys(array_column($rows, 'record_id'), true);
    }

    // The parent row must already be locked by the transaction that replaces the attachment.
    public function replace(string $table, int $id, ?array $file): ?string
    {
        if ($file === null) {
            return null;
        }
        $previous = $this->find($table, $id);
        $this->execute("INSERT INTO `$table` (record_id, storage_key, mime) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE storage_key = VALUES(storage_key), mime = VALUES(mime)",
            [$id, $file['storage_key'], $file['mime']]);
        return $previous['storage_key'] ?? null;
    }
}

<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

/** Audit accepts metadata, never a complete request or user record. */
final class AuditService
{
    private const KEYS = ['status', 'previous_status', 'kategori_id', 'dosen_id', 'peran', 'previous_role', 'aktif', 'changed_fields', 'expires_at', 'semester_id', 'mata_kuliah_id'];

    public function __construct(private readonly PDO $db) {}

    public function record(?array $actor, string $action, string $object, ?int $objectId, array $details = []): void
    {
        if (!preg_match('/^[A-Za-z0-9_.-]{1,80}$/D', $action) || !preg_match('/^[A-Za-z0-9_.-]{1,80}$/D', $object)) {
            throw new \InvalidArgumentException('Identitas tindakan audit tidak valid.');
        }
        $safe = [];
        foreach (self::KEYS as $key) {
            if (!array_key_exists($key, $details)) { continue; }
            $value = $details[$key];
            if ($key === 'changed_fields' && is_array($value)) {
                $safe[$key] = array_values(array_intersect($value, ['nama', 'email', 'nim', 'peran', 'aktif', 'judul', 'kategori', 'status', 'pertanyaan', 'jawaban', 'urutan']));
            } elseif (is_bool($value) || is_int($value) || $value === null) {
                $safe[$key] = $value;
            } elseif (is_string($value) && strlen($value) <= 80 && !preg_match('/[\x00-\x1F\x7F]/', $value)) {
                $safe[$key] = $value;
            }
        }
        $statement = $this->db->prepare('INSERT INTO audit_log (aktor_id, aksi, objek, objek_id, detail, dibuat_pada) VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())');
        $statement->execute([isset($actor['id']) ? (int) $actor['id'] : null, $action, $object, $objectId, $safe === [] ? null : json_encode($safe, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }
}

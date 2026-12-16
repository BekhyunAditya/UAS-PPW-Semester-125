<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpError;
use PDO;
use Throwable;

/** Fixed-window, database-backed counters; identifiers are stored only as SHA-256 hashes. */
final class RateLimiter
{
    public function __construct(private readonly PDO $db) {}

    public static function requestKey(string $purpose, string $identifier = ''): string
    {
        // Do not trust X-Forwarded-For supplied by public clients.
        return $purpose . '|' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'local') . '|' . $identifier;
    }

    public function hit(string $key, int $limit, int $windowSeconds): void
    {
        if ($limit < 1 || $windowSeconds < 1 || $windowSeconds > 86400) {
            throw new \InvalidArgumentException('Batas percobaan tidak valid.');
        }
        $hash = hash('sha256', $key);
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) { $this->db->beginTransaction(); }
        try {
            $insert = $this->db->prepare('INSERT INTO rate_limit (kunci, percobaan, mulai_pada) VALUES (?, 0, UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE kunci=VALUES(kunci)');
            $insert->execute([$hash]);
            $select = $this->db->prepare('SELECT percobaan, UNIX_TIMESTAMP(mulai_pada) AS mulai FROM rate_limit WHERE kunci=? FOR UPDATE');
            $select->execute([$hash]);
            $row = $select->fetch();
            $expired = (int) $row['mulai'] <= time() - $windowSeconds;
            $attempts = $expired ? 1 : min((int) $row['percobaan'] + 1, 4294967295);
            $update = $this->db->prepare('UPDATE rate_limit SET percobaan=?, mulai_pada=IF(?, UTC_TIMESTAMP(), mulai_pada) WHERE kunci=?');
            $update->execute([$attempts, $expired ? 1 : 0, $hash]);
            if ($ownsTransaction) { $this->db->commit(); }
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $error;
        }
        if ($attempts > $limit) {
            throw new HttpError(429, 'TERLALU_BANYAK_PERCOBAAN', 'Terlalu banyak percobaan. Tunggu beberapa saat sebelum mencoba kembali.');
        }
    }
}

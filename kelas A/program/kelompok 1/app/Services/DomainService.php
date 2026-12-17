<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpError;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;
use Throwable;

abstract class DomainService
{
    protected const STUDENT = 'MAHASISWA';
    protected const LECTURER = 'DOSEN';
    protected const ADMIN = 'ADMIN_MASTER';

    public function __construct(protected readonly PDO $db)
    {
    }

    protected function transaction(callable $action): mixed
    {
        for ($attempt = 0; ; $attempt++) {
            $this->db->beginTransaction();
            try {
                $result = $action();
                $this->db->commit();
                return $result;
            } catch (Throwable $error) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                if (!$error instanceof PDOException || !in_array((int) ($error->errorInfo[1] ?? 0), [1205, 1213], true)) {
                    throw $error;
                }
                if ($attempt === 1) {
                    throw new HttpError(409, 'KONFLIK_STATUS', 'Data sedang diproses. Muat ulang dan coba kembali.');
                }
            }
        }
    }

    protected static function role(array $actor, string ...$allowed): void
    {
        if (!in_array($actor['peran'] ?? '', $allowed, true)) {
            self::forbidden();
        }
    }

    protected static function forbidden(string $message = 'Akses ditolak.'): never
    {
        throw new HttpError(403, 'AKSES_DITOLAK', $message);
    }

    protected static function missing(string $subject): never
    {
        throw new HttpError(404, 'DATA_TIDAK_DITEMUKAN', "$subject tidak ditemukan.");
    }

    protected static function conflict(string $message = 'Aksi tidak tersedia pada status saat ini.'): never
    {
        throw new HttpError(409, 'KONFLIK_STATUS', $message);
    }

    protected static function nowSql(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    protected static function jakartaTime(string $utc): string
    {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('Asia/Jakarta'))
            ->format(DATE_ATOM);
    }

    protected static function duplicate(PDOException $error): bool
    {
        return (int) ($error->errorInfo[1] ?? 0) === 1062;
    }
}

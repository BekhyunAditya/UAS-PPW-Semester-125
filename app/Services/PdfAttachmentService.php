<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpError;
use PDO;
use Throwable;
use finfo;

final class PdfAttachmentService extends DomainService
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const DIRECTORY = __DIR__ . '/../../storage/pdf';

    public function moduleInfo(int $id): ?array
    {
        return $this->info('modul_pdf', 'modul_id', $id);
    }

    public function receiptInfo(int $id): ?array
    {
        return $this->info('honor_bukti_pdf', 'honor_id', $id);
    }

    /** @return list<int> */
    public function moduleIds(): array
    {
        $rows = $this->db->query('SELECT modul_id FROM modul_pdf ORDER BY modul_id');
        return array_map('intval', $rows->fetchAll(PDO::FETCH_COLUMN));
    }

    public function saveModule(int $id, int $userId, array $file): void
    {
        $this->save('modul', 'modul_pdf', 'modul_id', 'Modul', $id, $userId, $file);
    }

    public function saveReceipt(int $id, int $userId, array $file): void
    {
        $this->save('honor', 'honor_bukti_pdf', 'honor_id', 'Honor', $id, $userId, $file);
    }

    /** @return array{nama_file:string, ukuran_byte:int, stream:resource} */
    public function moduleDownload(int $id, bool $activeOnly): array
    {
        $sql = 'SELECT p.storage_key, p.nama_file, p.ukuran_byte
                FROM modul_pdf p JOIN modul m ON m.id = p.modul_id WHERE p.modul_id = ?';
        if ($activeOnly) {
            $sql .= ' AND m.aktif = 1';
        }
        return $this->download($sql, $id, 'PDF modul');
    }

    /** @return array{nama_file:string, ukuran_byte:int, stream:resource} */
    public function receiptDownload(int $id): array
    {
        $sql = 'SELECT storage_key, nama_file, ukuran_byte FROM honor_bukti_pdf WHERE honor_id = ?';
        return $this->download($sql, $id, 'Bukti honor');
    }

    public function moduleStorageKey(int $id): ?string
    {
        return $this->storageKey('modul_pdf', 'modul_id', $id);
    }

    public function removeStoredFile(?string $key): void
    {
        if (self::validKey($key)) {
            $path = self::DIRECTORY . '/' . $key;
            if (!@unlink($path) && is_file($path)) {
                error_log('Academic Care: file PDF lama belum dapat dibersihkan.');
            }
        }
    }

    private function info(string $table, string $idColumn, int $id): ?array
    {
        $statement = $this->db->prepare("SELECT nama_file, ukuran_byte, diunggah_pada FROM $table WHERE $idColumn = ?");
        $statement->execute([$id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        $row['ukuran_byte'] = (int) $row['ukuran_byte'];
        return $row;
    }

    private function save(string $parent, string $table, string $idColumn, string $subject, int $id, int $userId, array $file): void
    {
        $bytes = self::uploadedPdf($file);
        $name = self::fileName($file['name'] ?? null);
        $key = bin2hex(random_bytes(16)) . '.pdf';
        $this->writeFile($key, $bytes);
        $size = strlen($bytes);
        unset($bytes);

        try {
            $oldKey = $this->transaction(function () use ($parent, $table, $idColumn, $subject, $id, $userId, $key, $name, $size): ?string {
                $owner = $this->db->prepare("SELECT id FROM $parent WHERE id = ? FOR UPDATE");
                $owner->execute([$id]);
                if ($owner->fetchColumn() === false) {
                    self::missing($subject);
                }

                $previous = $this->storageKey($table, $idColumn, $id);
                $write = $this->db->prepare(
                    "INSERT INTO $table ($idColumn, storage_key, nama_file, ukuran_byte, diunggah_pada, diunggah_oleh_id)
                     VALUES (?, ?, ?, ?, UTC_TIMESTAMP(), ?)
                     ON DUPLICATE KEY UPDATE storage_key = VALUES(storage_key), nama_file = VALUES(nama_file),
                         ukuran_byte = VALUES(ukuran_byte), diunggah_pada = VALUES(diunggah_pada),
                         diunggah_oleh_id = VALUES(diunggah_oleh_id)"
                );
                $write->execute([$id, $key, $name, $size, $userId]);
                return $previous;
            });
        } catch (Throwable $error) {
            $this->removeStoredFile($key);
            throw $error;
        }

        $this->removeStoredFile($oldKey);
    }

    private function storageKey(string $table, string $idColumn, int $id): ?string
    {
        $statement = $this->db->prepare("SELECT storage_key FROM $table WHERE $idColumn = ? FOR UPDATE");
        $statement->execute([$id]);
        $key = $statement->fetchColumn();
        return is_string($key) ? $key : null;
    }

    private function download(string $query, int $id, string $subject): array
    {
        // Open the file while the attachment row is locked. A replacement can then
        // publish a new key without interrupting the already opened download.
        return $this->transaction(function () use ($query, $id, $subject): array {
            $statement = $this->db->prepare($query . ' FOR UPDATE');
            $statement->execute([$id]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);
            if ($row === false || !self::validKey($row['storage_key'])) {
                self::missing($subject);
            }

            $path = self::DIRECTORY . '/' . $row['storage_key'];
            $stream = is_link($path) ? false : @fopen($path, 'rb');
            if ($stream === false) {
                self::missing($subject);
            }
            $stat = fstat($stream);
            $size = (int) $row['ukuran_byte'];
            if ($stat === false || $stat['size'] !== $size) {
                fclose($stream);
                self::missing($subject);
            }
            return ['nama_file' => $row['nama_file'], 'ukuran_byte' => $size, 'stream' => $stream];
        });
    }

    private function writeFile(string $key, string $bytes): void
    {
        if (!is_dir(self::DIRECTORY) && !@mkdir(self::DIRECTORY, 0700, true) && !is_dir(self::DIRECTORY)) {
            self::storageError();
        }
        $stream = @fopen(self::DIRECTORY . '/' . $key, 'xb');
        if ($stream === false) {
            self::storageError();
        }

        try {
            $complete = @fwrite($stream, $bytes) === strlen($bytes) && @fflush($stream);
        } finally {
            fclose($stream);
        }
        if (!$complete) {
            $this->removeStoredFile($key);
            self::storageError();
        }
    }

    private static function uploadedPdf(array $file): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            self::invalidPdf('Ukuran PDF maksimum 5 MiB.');
        }
        if ($error !== UPLOAD_ERR_OK) {
            self::invalidPdf($error === UPLOAD_ERR_NO_FILE ? 'Pilih file PDF untuk diunggah.' : 'Unggahan tidak lengkap. Coba unggah kembali.');
        }

        $temporary = $file['tmp_name'] ?? null;
        if (!is_string($temporary) || !is_uploaded_file($temporary)) {
            self::invalidPdf('File unggahan tidak dapat dibaca.');
        }
        if (is_int($file['size'] ?? null) && $file['size'] > self::MAX_BYTES) {
            self::invalidPdf('Ukuran PDF maksimum 5 MiB.');
        }

        $bytes = @file_get_contents($temporary, false, null, 0, self::MAX_BYTES + 1);
        if ($bytes === false) {
            self::invalidPdf('File unggahan tidak dapat dibaca.');
        }
        if (strlen($bytes) > self::MAX_BYTES) {
            self::invalidPdf('Ukuran PDF maksimum 5 MiB.');
        }
        if (!self::validStructure($bytes)
            || (extension_loaded('fileinfo') && (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes) !== 'application/pdf')) {
            self::invalidPdf('Pilih dokumen PDF yang valid.');
        }
        return $bytes;
    }

    private static function validStructure(string $bytes): bool
    {
        if (!preg_match('/\A%PDF-[12]\.[0-9](?:\r\n|\r|\n)/', $bytes)) {
            return false;
        }
        $space = '[\x00\x09\x0a\x0c\x0d\x20]';
        if (!preg_match("/startxref{$space}+([0-9]{1,10}){$space}+%%EOF{$space}*\\z/", substr($bytes, -1024), $xref)) {
            return false;
        }

        $offset = (int) $xref[1];
        if ($offset === 0 || $offset >= strlen($bytes)) {
            return false;
        }
        $target = substr($bytes, $offset, 64);
        return str_starts_with($target, 'xref') || preg_match('/\A[0-9]+\s+[0-9]+\s+obj\b/', $target) === 1;
    }

    private static function fileName(mixed $uploadName): string
    {
        if (!is_string($uploadName)) {
            return 'dokumen.pdf';
        }
        $parts = explode('/', str_replace('\\', '/', $uploadName));
        $leaf = preg_replace('/[\p{Cc}\p{Cf}]/u', '', end($parts)) ?? '';
        $stem = trim(preg_replace('/\.pdf\z/i', '', $leaf) ?? '', ' .');
        if ($stem === '') {
            return 'dokumen.pdf';
        }

        preg_match('/\A.{1,156}/us', $stem, $truncated);
        return $truncated[0] . '.pdf';
    }

    private static function validKey(?string $key): bool
    {
        return $key !== null && preg_match('/\A[a-f0-9]{32}\.pdf\z/', $key) === 1;
    }

    private static function invalidPdf(string $message): never
    {
        throw new HttpError(422, 'INPUT_TIDAK_VALID', 'Periksa isian.', ['pdf' => $message]);
    }

    private static function storageError(): never
    {
        throw new HttpError(500, 'KESALAHAN_SERVER', 'Penyimpanan PDF tidak dapat ditulis. Hubungi administrator.');
    }
}

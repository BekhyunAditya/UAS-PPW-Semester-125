<?php
declare(strict_types=1);

namespace App\Core;

use App\Validators\DomainInput;
use finfo;
use RuntimeException;
use Throwable;

final class AttachmentFile
{
    private const LIMIT = 5 * 1024 * 1024;
    private const DIRECTORY = __DIR__ . '/../../storage/uploads';
    private const EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    private function __construct(private readonly string $temporaryPath, private readonly string $mime) {}

    public static function fromRequest(string $field, bool $allowImages = false, bool $required = false): ?self
    {
        $file = $_FILES[$field] ?? ['error' => UPLOAD_ERR_NO_FILE];
        $error = $file['error'] ?? null;
        if ($error === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                DomainInput::invalid($field, 'Pilih file yang akan diunggah.');
            }
            return null;
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            DomainInput::invalid($field, 'Ukuran file melebihi batas unggahan (maksimal 5 MB).');
        }
        $path = $file['tmp_name'] ?? null;
        if ($error !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)) {
            DomainInput::invalid($field, 'Unggahan gagal. Pilih satu file dan coba lagi.');
        }
        $size = filesize($path);
        if ($size === false || $size < 1 || $size > self::LIMIT) {
            DomainInput::invalid($field, 'File harus berisi data dan berukuran maksimal 5 MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($mime !== 'application/pdf' && (!$allowImages || !in_array($mime, ['image/jpeg', 'image/png'], true))) {
            DomainInput::invalid($field, $allowImages ? 'Gunakan file PDF, JPG, atau PNG.' : 'Gunakan file PDF.');
        }
        return new self($path, $mime);
    }

    // The callback commits the database reference and returns [result, previous storage key].
    public static function save(?self $upload, callable $persist): mixed
    {
        if ($upload === null) {
            return $persist(null)[0];
        }
        if (!is_dir(self::DIRECTORY) && !@mkdir(self::DIRECTORY, 0700, true) && !is_dir(self::DIRECTORY)) {
            throw new RuntimeException('Direktori lampiran tidak dapat dibuat.');
        }
        $key = bin2hex(random_bytes(24));
        if (!move_uploaded_file($upload->temporaryPath, self::path($key))) {
            throw new RuntimeException('Lampiran tidak dapat disimpan.');
        }
        try {
            [$result, $previous] = $persist(['storage_key' => $key, 'mime' => $upload->mime]);
        } catch (Throwable $error) {
            self::remove($key);
            throw $error;
        }
        self::remove($previous);
        return $result;
    }

    public static function download(?array $file, string $name, bool $inline = false): void
    {
        $extension = self::EXTENSIONS[$file['mime'] ?? ''] ?? null;
        $handle = $extension !== null ? @fopen(self::path($file['storage_key']), 'rb') : false;
        if ($handle === false) {
            throw new HttpError(404, 'DATA_TIDAK_DITEMUKAN', 'Lampiran tidak ditemukan.');
        }
        header('Content-Type: ' . $file['mime']);
        header('Cache-Control: private, no-store');
        $disposition = $inline ? 'inline' : 'attachment';
        header('Content-Disposition: ' . $disposition . '; filename="' . $name . '.' . $extension . '"');
        try {
            fpassthru($handle);
        } finally {
            fclose($handle);
        }
    }

    public static function remove(?string $key): void
    {
        if ($key !== null && !@unlink(self::path($key))) {
            error_log('Academic Care: file lampiran lama atau gagal tidak dapat dibersihkan.');
        }
    }

    private static function path(string $key): string
    {
        if (!preg_match('/^[a-f0-9]{48}$/D', $key)) {
            throw new RuntimeException('Identitas penyimpanan lampiran tidak valid.');
        }
        return self::DIRECTORY . '/' . $key;
    }
}

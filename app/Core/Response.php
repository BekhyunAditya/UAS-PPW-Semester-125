<?php
namespace App\Core;

/**
 * Response — satu tempat untuk membalas request, dengan format JSON yang seragam
 * (success, message, data / errors) sesuai Bagian 7.1 dokumen rancangan.
 */
class Response
{
    public static function json(array $isi, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Balasan berhasil. */
    public static function sukses(string $pesan, $data = null, int $status = 200): void
    {
        $isi = ['success' => true, 'message' => $pesan];
        if ($data !== null) {
            $isi['data'] = $data;
        }
        self::json($isi, $status);
    }

    /** Balasan gagal. $errors berisi pesan per kolom (untuk status 422). */
    public static function gagal(string $pesan, int $status = 400, array $errors = []): void
    {
        $isi = ['success' => false, 'message' => $pesan];
        if ($errors) {
            $isi['errors'] = $errors;
        }
        self::json($isi, $status);
    }

    public static function html(string $isi, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        echo $isi;
    }

    /** Mengalihkan browser. URL internal (diawali "/") otomatis diberi folder dasar. */
    public static function redirect(string $url): void
    {
        if (strpos($url, '/') === 0 && strpos($url, '//') !== 0) {
            $url = url($url);
        }
        header('Location: ' . $url);
    }
}
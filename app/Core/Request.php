<?php
namespace App\Core;

/**
 * Request — membungkus semua input yang masuk, agar Controller
 * tidak menyentuh $_GET, $_POST, atau $_SERVER secara langsung.
 */
class Request
{
    private string $metode;
    private string $path;
    private array $query;
    private array $form;
    private array $json;
    private bool $jsonRusak;
    private array $params = [];

    public function __construct(string $metode, string $path, array $query, array $form, array $json, bool $jsonRusak)
    {
        $this->metode    = $metode;
        $this->path      = $path;
        $this->query     = $query;
        $this->form      = $form;
        $this->json      = $json;
        $this->jsonRusak = $jsonRusak;
    }

    /**
     * Folder tempat public/ berada relatif terhadap domain, tanpa garis miring di akhir.
     * Kosong ('') jika public/ adalah document root (php -S ... -t public atau virtual host).
     * Contoh di subfolder XAMPP: '/Projek PPW + Basdat/kleanly/public'.
     */
    public static function basePath(): string
    {
        if (PHP_SAPI === 'cli-server') {
            return '';
        }
        return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    }

    /** Membuat Request dari variabel global PHP. */
    public static function dariGlobal(): self
    {
        $metode = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        // REQUEST_URI masih ter-encode (%20), sedangkan SCRIPT_NAME sudah berupa spasi.
        // Karena itu URI di-decode dulu sebelum dibandingkan dengan folder dasar.
        $uri  = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $base = self::basePath();
        if ($base !== '' && strpos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }

        $path = '/' . trim($uri, '/');

        // Terima juga bentuk http://host/.../index.php/masuk.html
        if (stripos($path, '/index.php/') === 0) {
            $path = substr($path, strlen('/index.php'));
        } elseif (strcasecmp($path, '/index.php') === 0) {
            $path = '/';
        }

        // Body JSON hanya dibaca jika Content-Type-nya JSON
        $json      = [];
        $jsonRusak = false;
        $tipe      = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($tipe, 'application/json') !== false) {
            $mentah = file_get_contents('php://input');
            if ($mentah !== false && $mentah !== '') {
                $hasil = json_decode($mentah, true);
                if (is_array($hasil)) {
                    $json = $hasil;
                } else {
                    $jsonRusak = true;
                }
            }
        }

        return new self($metode, $path, $_GET, $_POST, $json, $jsonRusak);
    }

    public function metode(): string { return $this->metode; }
    public function path(): string   { return $this->path; }

    /** True jika URL diawali /api (dipakai untuk memilih respons JSON atau HTML). */
    public function adalahApi(): bool
    {
        return stripos($this->path, '/api') === 0;
    }

    /** True jika body bertipe JSON tetapi isinya rusak (dibalas 400). */
    public function jsonRusak(): bool { return $this->jsonRusak; }

    /** Satu nilai dari query string saja (?kunci=nilai). */
    public function query(string $kunci, $bawaan = null)
    {
        return $this->query[$kunci] ?? $bawaan;
    }

    /** Satu nilai input dari JSON, form, atau query (urutan prioritas: JSON > form > query). */
    public function input(string $kunci, $bawaan = null)
    {
        return $this->semua()[$kunci] ?? $bawaan;
    }

    public function semua(): array
    {
        return array_merge($this->query, $this->form, $this->json);
    }

    /** Membaca header request, contoh: header('X-CSRF-Token'). */
    public function header(string $nama): ?string
    {
        $kunci = 'HTTP_' . strtoupper(str_replace('-', '_', $nama));
        return $_SERVER[$kunci] ?? null;
    }

    /** Parameter dari URL, misalnya {id}. Diisi oleh Router. */
    public function setParams(array $params): void { $this->params = $params; }
    public function param(string $kunci, $bawaan = null) { return $this->params[$kunci] ?? $bawaan; }
}
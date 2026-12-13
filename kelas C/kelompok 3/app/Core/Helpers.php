<?php
/**
 * Fungsi bantu global untuk View dan Controller.
 */

/** Escape teks sebelum ditampilkan di HTML (mencegah XSS). Wajib di semua teks dinamis. */
function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

/** Format angka menjadi Rupiah, contoh: 195000 -> Rp 195.000 */
function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/** Input tersembunyi berisi token CSRF. Taruh di setiap form POST. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(\App\Core\Auth::tokenCsrf()) . '">';
}

/**
 * Membuat URL internal yang benar baik saat public/ adalah document root maupun
 * saat aplikasi dibuka dari subfolder. Contoh: url('/beranda').
 */
function url(string $path = ''): string
{
    $base = implode('/', array_map('rawurlencode', explode('/', \App\Core\Request::basePath())));
    return $base . '/' . ltrim($path, '/');
}

/**
 * Membaca pengaturan dari config/app.php (ditimpa config/app.local.php bila ada).
 * Contoh: config('google_client_id')
 */
function config(string $kunci, $bawaan = null)
{
    static $data = null;
    if ($data === null) {
        $data  = require BASE_PATH . '/config/app.php';
        $lokal = BASE_PATH . '/config/app.local.php';
        if (is_file($lokal)) {
            $data = array_merge($data, require $lokal);
        }
    }
    return $data[$kunci] ?? $bawaan;
}

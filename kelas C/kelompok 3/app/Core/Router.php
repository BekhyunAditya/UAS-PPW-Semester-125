<?php
namespace App\Core;

/**
 * Router — resepsionis: mencocokkan metode HTTP + URL dengan route,
 * menjalankan Middleware, lalu memanggil method Controller.
 *
 * Bentuk: $router->get('/url/{param}', [Kelas::class, 'aksi'], ['auth', 'role:admin']);
 *
 * Route pertama yang cocok yang dipakai, jadi tulis route statis
 * (/pesanan/estimasi) SEBELUM route berparameter (/pesanan/{id}).
 */
class Router
{
    private array $routes = [];

    public function get(string $pola, array $handler, array $mw = []): void    { $this->tambah('GET', $pola, $handler, $mw); }
    public function post(string $pola, array $handler, array $mw = []): void   { $this->tambah('POST', $pola, $handler, $mw); }
    public function put(string $pola, array $handler, array $mw = []): void    { $this->tambah('PUT', $pola, $handler, $mw); }
    public function patch(string $pola, array $handler, array $mw = []): void  { $this->tambah('PATCH', $pola, $handler, $mw); }
    public function delete(string $pola, array $handler, array $mw = []): void { $this->tambah('DELETE', $pola, $handler, $mw); }

    private function tambah(string $metode, string $pola, array $handler, array $mw): void
    {
        // Bagian tetap di-escape (tanda titik di '/masuk.html' berarti titik, bukan "huruf apa saja"),
        // sedangkan {id} diubah menjadi ekspresi reguler dengan nama: (?P<id>[^/]+).
        // Flag 'i' membuat URL tidak peka huruf besar-kecil (/Masuk.html sama dengan /masuk.html).
        $bagian = preg_split('#(\{[a-zA-Z_]+\})#', $pola, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $isi    = '';
        foreach ($bagian as $b) {
            if (preg_match('#^\{([a-zA-Z_]+)\}$#', $b, $m)) {
                $isi .= '(?P<' . $m[1] . '>[^/]+)';
            } else {
                $isi .= preg_quote($b, '#');
            }
        }
        $regex = '#^' . $isi . '$#i';

        $this->routes[] = [
            'metode'     => $metode,
            'regex'      => $regex,
            'handler'    => $handler,
            'middleware' => $mw,
        ];
    }

    public function dispatch(Request $request): void
    {
        $pathCocok = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path(), $cocok)) {
                continue;
            }
            $pathCocok = true;

            if ($route['metode'] !== $request->metode()) {
                continue;
            }

            // Pemeriksaan login, peran, dan CSRF SEBELUM Controller disentuh
            if (!Middleware::jalankan($route['middleware'], $request)) {
                return;
            }

            // Ambil parameter bernama saja ({id}), buang indeks angka
            $params = array_filter($cocok, 'is_string', ARRAY_FILTER_USE_KEY);
            $request->setParams($params);

            [$kelas, $aksi] = $route['handler'];
            if (!class_exists($kelas) || !method_exists($kelas, $aksi)) {
                throw new \RuntimeException("Controller atau method tidak ditemukan: $kelas@$aksi");
            }

            $controller = new $kelas($request);
            $controller->$aksi(...array_values($params));
            return;
        }

        // Tidak ada yang cocok: 405 jika URL-nya ada tapi metodenya salah, selain itu 404
        $status = $pathCocok ? 405 : 404;
        $pesan  = $pathCocok ? 'Metode tidak diizinkan' : 'Halaman tidak ditemukan';

        if ($request->adalahApi()) {
            Response::gagal($pesan, $status);
        } else {
            $base = htmlspecialchars(Request::basePath(), ENT_QUOTES, 'UTF-8');
            $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
                . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
                . '<title>' . $status . ' - ' . htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') . '</title>'
                . '<link rel="stylesheet" href="' . $base . '/css/bootstrap.min.css">'
                . '</head><body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh">'
                . '<div class="text-center p-4 bg-white rounded-4 shadow-sm" style="max-width:420px;width:90%">'
                . '<h1 class="display-5 fw-bold text-primary mb-2">' . $status . '</h1>'
                . '<p class="text-muted mb-4">' . htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<a href="' . $base . '/" class="btn btn-primary rounded-pill px-4">Kembali ke Halaman Awal</a>'
                . '</div></body></html>';
            Response::html($html, $status);
        }
    }
}
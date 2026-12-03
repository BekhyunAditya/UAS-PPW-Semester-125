<?php
namespace App\Core;

/**
 * Router — resepsionis: mencocokkan metode HTTP + URL dengan route,
 * lalu memanggil method Controller yang ditunjuk.
 *
 * Catatan: route pertama yang cocok yang dipakai, jadi tulis route statis
 * (/pesanan/estimasi) SEBELUM route berparameter (/pesanan/{id}).
 * Belum ada middleware (login, peran); itu tahap berikutnya.
 */
class Router
{
    private array $routes = [];

    public function get(string $pola, array $handler): void    { $this->tambah('GET', $pola, $handler); }
    public function post(string $pola, array $handler): void   { $this->tambah('POST', $pola, $handler); }
    public function put(string $pola, array $handler): void    { $this->tambah('PUT', $pola, $handler); }
    public function patch(string $pola, array $handler): void  { $this->tambah('PATCH', $pola, $handler); }
    public function delete(string $pola, array $handler): void { $this->tambah('DELETE', $pola, $handler); }

    private function tambah(string $metode, string $pola, array $handler): void
    {
        // Ubah {id} menjadi ekspresi reguler dengan nama: (?P<id>[^/]+)
        $regex = '#^' . preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $pola) . '$#';

        $this->routes[] = [
            'metode'  => $metode,
            'regex'   => $regex,
            'handler' => $handler,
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
            Response::html("$status - $pesan", $status);
        }
    }
}
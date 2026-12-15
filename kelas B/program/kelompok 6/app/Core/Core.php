<?php
function base_path_url(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    return rtrim($dir, '/');
}

function url(string $path = '/'): string
{
    $path = ltrim($path, '/');
    return base_path_url() . '/index.php' . ($path === '' ? '' : '/' . $path);
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file    = BASE_PATH . '/public/' . $path;
    $versi   = is_file($file) ? filemtime($file) : 1;
    $urlPath = implode('/', array_map('rawurlencode', explode('/', $path)));

    return base_path_url() . '/' . $urlPath . '?v=' . $versi;
}

function pengguna(): ?array
{
    return $_SESSION['pengguna'] ?? null;
}

function wajibLogin(): void
{
    if (pengguna() === null) {
        header('Location: ' . url('/login'));
        exit;
    }
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

class Router
{
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, array $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function patch(string $path, array $handler): void
    {
        $this->routes['PATCH'][$path] = $handler;
    }

    public function delete(string $path, array $handler): void
    {
        $this->routes['DELETE'][$path] = $handler;
    }

    private function cocokkan(string $method, string $path): ?array
    {
        $segPath = explode('/', trim($path, '/'));
        foreach ($this->routes[$method] ?? [] as $pola => $handler) {
            $segPola = explode('/', trim($pola, '/'));
            if (count($segPola) !== count($segPath)) {
                continue;
            }
            $param = [];
            foreach ($segPola as $i => $seg) {
                if ($seg !== '' && $seg[0] === '{') {
                    $param[] = urldecode($segPath[$i]);
                } elseif ($seg !== $segPath[$i]) {
                    continue 2;
                }
            }
            return [$handler, $param];
        }
        return null;
    }

    public function dispatch(string $method, string $requestUri): void
    {
        $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';

        $base = base_path_url();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');

        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
            $path = '/' . trim($path, '/');
        }

        $hasil = $this->cocokkan($method, $path);

        if ($hasil === null) {
            $metodeLain = false;
            foreach (array_keys($this->routes) as $m) {
                if ($m !== $method && $this->cocokkan($m, $path) !== null) {
                    $metodeLain = true;
                    break;
                }
            }
            $kode = $metodeLain ? 405 : 404;
            http_response_code($kode);

            if (str_starts_with($path, '/api')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'status'  => 'error',
                    'message' => $metodeLain ? 'Metode HTTP tidak diizinkan untuk endpoint ini.'
                                             : 'Endpoint tidak ditemukan.',
                ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            } else {
                echo $metodeLain ? '405 - Metode tidak diizinkan' : '404 - Halaman belum tersedia';
            }
            return;
        }

        [[$class, $action], $param] = $hasil;
        (new $class())->$action(...$param);
    }
}

class Controller
{
    public function render(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require BASE_PATH . '/app/Views/' . $view . '.php';
    }
}

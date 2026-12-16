<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, callable $handler): void
    {
        $pattern = str_replace('\{id\}', '([^/]+)', preg_quote($path, '~'));
        $this->routes[] = [$method, '~^' . $pattern . '$~D', $handler];
    }

    public function dispatch(string $method, string $path): mixed
    {
        $allowed = [];
        foreach ($this->routes as [$verb, $pattern, $handler]) {
            if (!preg_match($pattern, $path, $values)) {
                continue;
            }
            if ($verb !== $method && !($method === 'HEAD' && $verb === 'GET')) {
                $allowed[] = $verb;
                continue;
            }
            return $handler(...array_slice($values, 1));
        }
        if ($allowed !== []) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            throw new HttpError(405, 'METODE_TIDAK_DIIZINKAN', 'Metode HTTP ini tidak tersedia.');
        }
        throw new HttpError(404, 'DATA_TIDAK_DITEMUKAN', 'Halaman atau data tidak ditemukan.');
    }
}

<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function redirect(string $path, int $status = 303): void
    {
        http_response_code($status);
        header('Location: ' . \url($path));
    }

    public static function json(array $body, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public static function jsonError(HttpError $error): void
    {
        $body = ['code' => $error->errorCode, 'message' => $error->getMessage()];
        if ($error->fields !== []) {
            $body['fields'] = $error->fields;
        }
        self::json(['error' => $body], $error->status);
    }

    public static function pdfAttachment(array $attachment, string $fallbackName): void
    {
        $stream = $attachment['stream'];
        try {
            session_write_close();
            header('Content-Type: application/pdf');
            header('Content-Length: ' . (int) $attachment['ukuran_byte']);
            header('Content-Disposition: attachment; filename="' . $fallbackName .
                '"; filename*=UTF-8\'\'' . rawurlencode($attachment['nama_file']));
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
                fpassthru($stream);
            }
        } finally {
            fclose($stream);
        }
    }

    public static function view(string $view, string $title, array $data = [], ?array $actor = null): void
    {
        $views = dirname(__DIR__) . '/Views';
        $flash = $_SESSION['flash'] ?? null;
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['flash'], $_SESSION['errors'], $_SESSION['old']);

        require_once $views . '/components/presentation.php';
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $views . '/' . $view . '.php';
            $content = ob_get_clean();
        } catch (\Throwable $error) {
            ob_end_clean();
            throw $error;
        }
        header('Content-Type: text/html; charset=utf-8');
        require $views . '/layouts/main.php';
    }
}

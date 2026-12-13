
<?php

class ApiResponse {

    public static function success(
        string $message,
        mixed $data = null,
        int $status = 200
    ): void {

        http_response_code($status);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    public static function error(
        string $message,
        int $status,
        mixed $data = null
    ): void {

        http_response_code($status);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => $message,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }
}

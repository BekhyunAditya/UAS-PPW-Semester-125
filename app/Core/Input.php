<?php
declare(strict_types=1);

namespace App\Core;

use JsonException;
use stdClass;

final class Input
{
    public static function id(string $value): int
    {
        if (!preg_match('/^[0-9]{1,10}$/D', $value) || (int) $value < 1 || (int) $value > 4294967295) {
            throw new HttpError(422, 'INPUT_TIDAK_VALID', 'Periksa isian.', [
                'id' => 'ID harus bilangan bulat positif dalam rentang yang didukung.',
            ]);
        }
        return (int) $value;
    }

    public static function json(string $body): array
    {
        try {
            $decoded = json_decode($body, false, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $decoded = null;
        }
        if (!$decoded instanceof stdClass) {
            throw new HttpError(400, 'JSON_RUSAK', 'Body permintaan harus berupa objek JSON yang valid.');
        }
        return (array) $decoded;
    }

    public static function query(string $key, int $limit = 120): ?string
    {
        $value = $_GET[$key] ?? null;
        return is_string($value) ? mb_substr(trim($value), 0, $limit) : null;
    }
}

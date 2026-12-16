<?php

declare(strict_types=1);

namespace App\Validators;

use App\Core\HttpError;
use DateTimeImmutable;
use DateTimeZone;

final class DomainInput
{
    public static function text(array $input, string $key, string $label, int $max, bool $required = true): ?string
    {
        $value = $input[$key] ?? null;
        if ($value !== null) {
            if (!is_string($value)) {
                self::invalid($key, "$label harus berupa teks.");
            }
            $value = preg_replace('/^\s+|\s+$/uD', '', trim($value));
            if ($value === null) {
                self::invalid($key, "$label harus berupa teks UTF-8.");
            }
        }
        if ($value === null || $value === '') {
            if ($required) {
                self::invalid($key, "$label wajib diisi.");
            }
            return null;
        }
        if (preg_match_all('/./us', $value) > $max) {
            self::invalid($key, "$label maksimal $max karakter UTF-8.");
        }
        return $value;
    }

    public static function integer(array $input, string $key, string $label, int $min, int $max): int
    {
        $value = $input[$key] ?? null;
        if (is_string($value) && preg_match('/^[0-9]+$/D', $value)) {
            $value = (int) $value;
        }
        if (!is_int($value) || $value < $min || $value > $max) {
            self::invalid($key, "$label harus berupa bilangan bulat antara $min dan $max.");
        }
        return $value;
    }

    public static function choice(array $input, string $key, string $label, array $allowed): string
    {
        $value = $input[$key] ?? null;
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            self::invalid($key, "$label tidak valid.");
        }
        return $value;
    }

    public static function isoDate(array $input, string $key): DateTimeImmutable
    {
        $value = $input[$key] ?? null;
        $isoPattern = '/^(\d{4})-(\d{2})-(\d{2})T(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9](?:\.\d{1,6})?)?(?:Z|[+-](?:(?:0[0-9]|1[0-3]):[0-5][0-9]|14:00))$/D';
        if (!is_string($value) || !preg_match($isoPattern, $value, $m)
            || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            self::invalid($key, 'Jadwal mulai harus berformat ISO 8601 dengan zona waktu.');
        }

        $date = (new DateTimeImmutable($value))->setTimezone(new DateTimeZone('UTC'));
        $year = (int) $date->format('Y');
        if ($year < 1000 || $year > 9999) {
            self::invalid($key, 'Jadwal berada di luar rentang tanggal yang didukung.');
        }
        // The schema stores DATETIME at second precision.
        return $date->setTime((int) $date->format('H'), (int) $date->format('i'), (int) $date->format('s'));
    }

    public static function factorPercent(array $input): int
    {
        $value = $input['faktor_kesulitan'] ?? null;
        return match ($value) {
            1, 1.0, '1', '1.00' => 100,
            1.25, '1.25' => 125,
            default => self::invalid('faktor_kesulitan', 'Pilih faktor 1,00 atau 1,25.'),
        };
    }

    public static function invalid(string $key, string $message): never
    {
        throw new HttpError(422, 'INPUT_TIDAK_VALID', 'Periksa isian.', [$key => $message]);
    }
}

<?php
declare(strict_types=1);

use App\Middleware\Session;

function e(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path): string
{
    return (defined('APP_BASE') ? APP_BASE : '') . '/' . ltrim($path, '/');
}

function csrf_token(): string
{
    return Session::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function wib(?string $date, string $format = 'd/m/Y H:i'): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    return (new DateTimeImmutable($date, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Jakarta'))
        ->format($format);
}

function rupiah(int|float|string|null $amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

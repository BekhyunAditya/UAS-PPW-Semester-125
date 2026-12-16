<?php

function label_status(?string $status): string
{
    return match ($status) {
        'DIAJUKAN' => 'Diajukan', 'DITOLAK' => 'Ditolak', 'TERJADWAL' => 'Terjadwal',
        'TERESERVASI' => 'Tereservasi', 'TERLAKSANA' => 'Terlaksana', 'SELESAI' => 'Selesai',
        'DIBATALKAN' => 'Dibatalkan', 'AKTIF' => 'Aktif', 'DILEPAS' => 'Dilepas',
        'DISERAHKAN' => 'Diserahkan', 'BELUM_DICAIRKAN' => 'Belum dicairkan',
        'DICAIRKAN' => 'Dicairkan', 'NONAKTIF' => 'Nonaktif',
        default => $status === null ? 'Belum tersedia' : ucfirst(strtolower(str_replace('_', ' ', $status))),
    };
}

function label_service(string $service): string
{
    return match ($service) {
        'KONSULTASI' => 'Konsultasi akademik', 'TUTORING' => 'Tutoring', 'PAKET_MODUL' => 'Paket modul',
        default => $service,
    };
}

function label_role(string $role): string
{
    return match ($role) {
        'MAHASISWA' => 'Mahasiswa', 'MENTOR' => 'Mentor / Tutor',
        'ADMIN_OPERASIONAL' => 'Admin Operasional', 'ADMIN_KEUANGAN' => 'Admin Keuangan',
        default => $role,
    };
}

function status_badge(?string $status): string
{
    $tone = match ($status) {
        'DIAJUKAN', 'BELUM_DICAIRKAN' => 'warning',
        'TERJADWAL', 'TERESERVASI', 'TERLAKSANA', 'AKTIF' => 'info',
        'SELESAI', 'DISERAHKAN', 'DICAIRKAN' => 'success',
        'DITOLAK', 'DIBATALKAN' => 'danger', default => 'neutral',
    };
    return '<span class="status status--' . $tone . '">' . e(label_status($status)) . '</span>';
}

function field_error(array $errors, string $field, string $id = ''): string
{
    return empty($errors[$field]) ? '' : '<span class="field-error" id="' . e(($id ?: $field) . '-error') . '">' . e($errors[$field]) . '</span>';
}

function field_state(array $errors, string $field, string $id = '', ?string $description = null): string
{
    if (empty($errors[$field])) {
        return $description ? ' aria-describedby="' . e($description) . '"' : '';
    }
    $ids = (($id ?: $field) . '-error') . ($description ? ' ' . $description : '');
    return ' aria-invalid="true" aria-describedby="' . e($ids) . '"';
}

function ui_icon(string $name, string $class = ''): string
{
    $paths = [
        'logo' => '<path d="M12 7.5C9 5 6 4.5 3 5v12c3.5-.5 6.5.25 9 2.5 2.5-2.25 5.5-3 9-2.5V5c-3-.5-6 0-9 2.5Zm0 0v12"/><path d="M7 9.5c1.2 0 2.2.3 3 1M17 9.5c-1.2 0-2.2.3-3 1"/>',
        'arrow' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'back' => '<path d="M20 12H5m6 6-6-6 6-6"/>',
        'grid' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1"/><rect x="13.5" y="3.5" width="7" height="7" rx="1"/><rect x="3.5" y="13.5" width="7" height="7" rx="1"/><rect x="13.5" y="13.5" width="7" height="7" rx="1"/>',
        'book' => '<path d="M5 18.5A2.5 2.5 0 0 1 7.5 16H19M7.5 3H19v18H7.5A2.5 2.5 0 0 1 5 18.5v-13A2.5 2.5 0 0 1 7.5 3ZM9 7h6m-6 4h4"/>',
        'people' => '<path d="M15.5 19.5v-1.75a3.25 3.25 0 0 0-3.25-3.25h-6.5a3.25 3.25 0 0 0-3.25 3.25v1.75m19 0v-1.75a3.25 3.25 0 0 0-2.5-3.15M16 4.7a3.25 3.25 0 0 1 0 6.3"/><circle cx="9" cy="8" r="3.25"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M16 3.5v4M8 3.5v4m-4.5 3h17M8 15h3m2 0h3"/>',
        'list' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8m-8 4h8m-8 4h5"/>',
        'wallet' => '<path d="M19.5 7V4H6a3 3 0 0 0 0 6h14.5v10H6a3 3 0 0 1-3-3V7m18 6h-5a2 2 0 0 0 0 4h5"/>',
        'box' => '<path d="m3 7.5 9-4.5 9 4.5v9l-9 4.5-9-4.5v-9Zm0 0 9 4.5 9-4.5M12 12v9M7.5 5.25l9 4.5"/>',
        'logout' => '<path d="M10 5H5v14h5m3-11 4 4-4 4m-4-4h11"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'check' => '<path d="m5 12 4.5 4.5L19 7"/>',
        'add' => '<path d="M12 5v14M5 12h14"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.3 9.5a2.7 2.7 0 1 1 4.4 2.1c-.9.7-1.7 1.1-1.7 2.4m0 2.7h.01"/>',
        'download' => '<path d="M12 3v12m-4-4 4 4 4-4m4 5v4H4v-4"/>',
    ];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? $paths['list']) . '</svg>';
}

function ui_active(string $path, bool $nested = false): string
{
    $request = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $target = rtrim((string) parse_url(url($path), PHP_URL_PATH), '/');
    return $request === $target || ($nested && str_starts_with($request, $target . '/')) ? ' aria-current="page"' : '';
}

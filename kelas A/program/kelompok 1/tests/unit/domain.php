<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Services\HonorService;
use App\Validators\DomainInput;

check(class_exists(HonorService::class), 'Honor service available');
check(HonorService::calculate(75000, 47, 125) === 73438, 'Exact half-rupiah rounds up to Rp73.438');
check(HonorService::calculate(75000, 60, 100) === 75000, 'Sixty regular minutes use the hourly rate');
check(HonorService::calculate(9999999999, 240, 125) === 49999999995, 'Largest valid inputs fit 64-bit arithmetic');

check(class_exists(DomainInput::class), 'Domain input validator available');
check(DomainInput::text(['topik' => '  Aljabar 📚  '], 'topik', 'Topik', 9) === 'Aljabar 📚', 'Text is trimmed and Unicode length is measured in characters');
check(DomainInput::text([], 'catatan', 'Catatan', 1000, false) === null, 'Optional text is nullable');
expectError(422, 'INPUT_TIDAK_VALID', fn() => DomainInput::text(['topik' => '   '], 'topik', 'Topik', 120), 'Blank required text is rejected');
expectError(422, 'INPUT_TIDAK_VALID', fn() => DomainInput::text(['topik' => "\u{00A0}\u{2003}"], 'topik', 'Topik', 120), 'Required text rejects whitespace-only Unicode input');
expectError(422, 'INPUT_TIDAK_VALID', fn() => DomainInput::integer(['jumlah' => '1.0'], 'jumlah', 'Jumlah', 1, 8), 'A decimal string is rejected for an integer');
expectError(422, 'INPUT_TIDAK_VALID', fn() => DomainInput::integer(['jumlah' => '99999999999999999999'], 'jumlah', 'Jumlah', 1, 4294967295), 'Oversized digit strings are rejected');
check(DomainInput::integer(['jumlah' => '065535'], 'jumlah', 'Jumlah', 1, 65535) === 65535, 'The inclusive upper integer bound is accepted');
check(DomainInput::isoDate(['jadwal_mulai' => '2026-12-01T13:00:00+07:00'], 'jadwal_mulai')->format('Y-m-d H:i:s') === '2026-12-01 06:00:00', 'ISO datetime is normalized to UTC');
expectError(422, 'INPUT_TIDAK_VALID', fn() => DomainInput::isoDate(['jadwal_mulai' => '2026-02-30T13:00:00+07:00'], 'jadwal_mulai'), 'Impossible calendar date is rejected');
expectError(422, 'INPUT_TIDAK_VALID', fn() => DomainInput::isoDate(['jadwal_mulai' => '2026-12-01T13:00:00'], 'jadwal_mulai'), 'An ISO offset is required');
expectError(422, 'INPUT_TIDAK_VALID', fn() => DomainInput::isoDate(['jadwal_mulai' => '2026-12-01T13:00:00+18:90'], 'jadwal_mulai'), 'Out-of-range ISO offset is rejected');

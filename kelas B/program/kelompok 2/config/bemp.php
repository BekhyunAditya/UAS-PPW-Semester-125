<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Password Seragam Akun Staf Baru (Open Recruitment)
    |--------------------------------------------------------------------------
    |
    | Semua akun staf yang dibuat dari pendaftar LOLOS memakai password
    | awal yang sama ini, dengan must_change_password = true sehingga
    | staf wajib menggantinya saat login pertama.
    |
    */

    'staff_temp_password' => env('STAFF_TEMP_PASSWORD', 'bemp-staf-2026'),
];

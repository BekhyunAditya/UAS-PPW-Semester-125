<?php
declare(strict_types=1);

return [
    'dsn' => getenv('ACADEMIC_CARE_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=academic_care_v2_demo;charset=utf8mb4',
    'username' => getenv('ACADEMIC_CARE_DB_USER') !== false ? getenv('ACADEMIC_CARE_DB_USER') : 'root',
    'password' => getenv('ACADEMIC_CARE_DB_PASSWORD') !== false ? getenv('ACADEMIC_CARE_DB_PASSWORD') : '',
];

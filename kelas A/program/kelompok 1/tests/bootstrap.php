<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

function check(bool $passed, string $label): void
{
    if (!$passed) {
        throw new RuntimeException($label);
    }
    echo "PASS $label\n";
}

function expectError(int $status, string $code, callable $action, string $label): void
{
    try {
        $action();
    } catch (\App\Core\HttpError $error) {
        check($error->status === $status && $error->errorCode === $code, $label);
        return;
    }
    check(false, $label);
}

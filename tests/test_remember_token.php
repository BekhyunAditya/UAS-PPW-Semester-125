<?php
declare(strict_types=1);

// Run after updating schema.sql:
// C:\\php\\php.exe tests/test_remember_token.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/UserModel.php';
require_once __DIR__ . '/../app/models/RememberTokenModel.php';

$userModel = new UserModel($pdo);
$tokens = new RememberTokenModel($pdo);
$pdo->beginTransaction();

try {
    $email = 'remember-test-' . bin2hex(random_bytes(4)) . '@example.test';
    $userId = $userModel->create('Remember Token Test', $email, 'PetRideTest123!', '081234567890');
    $created = $tokens->createForUser($userId, 30);
    $found = $tokens->findBySelector($created['selector']);

    if ($found === null || (int) $found['id_user'] !== $userId) {
        throw new RuntimeException('Remember token could not be retrieved.');
    }
    if (!hash_equals($found['token_hash'], hash('sha256', $created['validator']))) {
        throw new RuntimeException('Remember token hash does not match.');
    }
    echo "[PASS] Remember token is stored as a hash." . PHP_EOL;

    $newValidator = bin2hex(random_bytes(32));
    $newExpiry = gmdate('Y-m-d H:i:s', time() + 30 * 86400);
    $tokens->rotate((int) $found['id_token'], $newValidator, $newExpiry);
    $rotated = $tokens->findBySelector($created['selector']);
    if ($rotated === null || !hash_equals($rotated['token_hash'], hash('sha256', $newValidator))) {
        throw new RuntimeException('Remember token rotation failed.');
    }
    echo "[PASS] Remember token can be rotated." . PHP_EOL;

    $tokens->deleteById((int) $found['id_token']);
    if ($tokens->findBySelector($created['selector']) !== null) {
        throw new RuntimeException('Remember token could not be revoked.');
    }
    echo "[PASS] Remember token can be revoked." . PHP_EOL;

    $pdo->rollBack();
    echo PHP_EOL . "All RememberTokenModel tests passed. No test account or token was saved." . PHP_EOL;
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'RememberTokenModel test failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}

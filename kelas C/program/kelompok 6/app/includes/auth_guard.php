<?php
declare(strict_types=1);

/**
 * Shared page guard for authenticated PetRide views.
 *
 * Set $requiredRole before including this file, for example:
 * $requiredRole = 'admin';
 * require_once __DIR__ . '/../includes/auth_guard.php';
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Prevent protected pages from being restored from a browser cache after logout.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$requiredRole = isset($requiredRole) ? (string) $requiredRole : '';
$validRoles = ['admin', 'courier', 'customer'];

if (!in_array($requiredRole, $validRoles, true)) {
    http_response_code(500);
    exit('PetRide page access was not configured correctly.');
}

// Restore a remembered login before deciding whether this page is public.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/RememberTokenModel.php';
require_once __DIR__ . '/remember_auth.php';

$userModel = new UserModel($pdo);
$rememberTokenModel = new RememberTokenModel($pdo);
petRideRestoreRememberedSession($userModel, $rememberTokenModel);

$sessionUser = $_SESSION['user'] ?? null;
$sessionUserId = is_array($sessionUser)
    ? filter_var($sessionUser['id_user'] ?? null, FILTER_VALIDATE_INT)
    : false;

if ($sessionUserId === false || $sessionUserId === null || $sessionUserId <= 0) {
    header('Location: login.php?reason=auth_required');
    exit;
}

// Re-read the account so deleted accounts or changed roles cannot keep using
// a stale session to access a protected page.
$currentUser = $userModel->findById((int) $sessionUserId);

if ($currentUser === null) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php?reason=auth_required');
    exit;
}

$currentRole = (string) ($currentUser['role'] ?? '');
if (!in_array($currentRole, $validRoles, true)) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php?reason=auth_required');
    exit;
}

// Keep only safe, current profile fields in the session.
$_SESSION['user'] = [
    'id_user' => (int) $currentUser['id_user'],
    'nama' => (string) $currentUser['nama'],
    'email' => (string) $currentUser['email'],
    'role' => $currentRole,
];

if ($currentRole !== $requiredRole) {
    $dashboardByRole = [
        'admin' => 'admin-dashboard.php',
        'courier' => 'courier-dashboard.php',
        'customer' => 'dashboard.php',
    ];

    header('Location: ' . $dashboardByRole[$currentRole]);
    exit;
}

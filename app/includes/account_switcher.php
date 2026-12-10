<?php
declare(strict_types=1);

/**
 * Shared account switcher for primary PetRide pages.
 *
 * Pass $accountSwitcherUser or use the authenticated $currentUser / $homeUser.
 * All linked pages live in app/views, so dashboard destinations are relative.
 */
$accountSwitcherUser = $accountSwitcherUser ?? $currentUser ?? $homeUser ?? null;

if (!is_array($accountSwitcherUser)) {
    return;
}

$accountSwitcherRoles = [
    'admin' => 'Administrator',
    'courier' => 'Courier',
    'customer' => 'Customer',
];

$accountSwitcherDashboards = [
    'admin' => 'admin-dashboard.php',
    'courier' => 'courier-dashboard.php',
    'customer' => 'dashboard.php',
];

$accountSwitcherRole = (string) ($accountSwitcherUser['role'] ?? '');
if (!isset($accountSwitcherDashboards[$accountSwitcherRole])) {
    return;
}

$accountSwitcherName = htmlspecialchars(
    (string) ($accountSwitcherUser['nama'] ?? 'PetRide User'),
    ENT_QUOTES,
    'UTF-8'
);
$accountSwitcherEmail = htmlspecialchars(
    (string) ($accountSwitcherUser['email'] ?? ''),
    ENT_QUOTES,
    'UTF-8'
);
$accountSwitcherSafeRole = htmlspecialchars($accountSwitcherRole, ENT_QUOTES, 'UTF-8');
$accountSwitcherRoleLabel = $accountSwitcherRoles[$accountSwitcherRole];
$accountSwitcherDashboardUrl = $accountSwitcherDashboards[$accountSwitcherRole];
?>
<div class="account-switcher" data-account-switcher
    data-current-email="<?= $accountSwitcherEmail ?>"
    data-current-role="<?= $accountSwitcherSafeRole ?>"
    data-dashboard-url="<?= htmlspecialchars($accountSwitcherDashboardUrl, ENT_QUOTES, 'UTF-8') ?>">
    <button class="account-switcher-trigger" data-account-toggle type="button"
        aria-expanded="false" aria-controls="account-switcher-menu">
        <span class="account-switcher-avatar" aria-hidden="true">👤</span>
        <span class="account-switcher-trigger-copy">
            <strong><?= $accountSwitcherName ?></strong>
            <small data-en="Account" data-id="Akun">Account</small>
        </span>
        <span class="account-switcher-chevron" aria-hidden="true">⌄</span>
    </button>

    <div class="account-switcher-menu" id="account-switcher-menu" data-account-menu hidden>
        <div class="account-switcher-current">
            <strong><?= $accountSwitcherName ?></strong>
            <span><?= $accountSwitcherEmail ?></span>
            <small data-en="<?= htmlspecialchars($accountSwitcherRoleLabel, ENT_QUOTES, 'UTF-8') ?>"
                data-id="<?= $accountSwitcherRole === 'courier' ? 'Kurir' : ($accountSwitcherRole === 'customer' ? 'Pelanggan' : 'Administrator') ?>">
                <?= htmlspecialchars($accountSwitcherRoleLabel, ENT_QUOTES, 'UTF-8') ?>
            </small>
        </div>

        <p class="account-switcher-heading"
            data-en="Switch to another account"
            data-id="Beralih ke akun lain">Switch to another account</p>
        <div class="account-switcher-list" data-account-list></div>

        <button class="account-switcher-add" data-account-add type="button">
            <span class="account-plus" aria-hidden="true">+</span>
            <span data-en="Add another account" data-id="Tambah akun lain">Add another account</span>
        </button>

        <a class="account-switcher-dashboard"
            href="<?= htmlspecialchars($accountSwitcherDashboardUrl, ENT_QUOTES, 'UTF-8') ?>"
            data-en="Open dashboard" data-id="Buka dasbor">Open dashboard</a>
        <button class="account-switcher-signout" data-account-signout type="button"
            data-en="Sign out" data-id="Keluar">Sign out</button>
    </div>
</div>

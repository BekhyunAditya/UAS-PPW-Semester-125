<?php
declare(strict_types=1);

$requiredRole = 'admin';
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../controllers/DatabaseController.php';

$actor = $currentUser;
$databaseController = new DatabaseController($pdo);
$overviewResponse = $databaseController->getOverview($actor);

function databaseViewerEscape(mixed $value): string
{
    if ($value === null) {
        return '—';
    }

    if (is_bool($value)) {
        $value = $value ? 'Yes' : 'No';
    } elseif (!is_scalar($value)) {
        $value = json_encode($value, JSON_UNESCAPED_UNICODE) ?: '';
    }

    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if (empty($overviewResponse['success'])) {
    $status = (int) ($overviewResponse['http_status'] ?? 403);
    http_response_code($status);
    $message = (string) ($overviewResponse['message'] ?? 'Access denied.');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Access | PetRide</title>
        <link rel="stylesheet" href="../../public/css/style.css">
        <link rel="stylesheet" href="../../public/css/database-viewer.css">
    </head>
    <body class="database-page">
        <main class="database-access-card">
            <div class="database-lock-icon">🔒</div>
            <span class="eyebrow">PETRIDE ADMINISTRATION</span>
            <h1>Admin access required</h1>
            <p><?= databaseViewerEscape($message) ?></p>
            <p class="database-access-help">
                Sign in with an administrator account to view database records.
            </p>
            <a class="btn btn-primary" href="login.php">Go to Login</a>
            <a class="database-back-link" href="admin-dashboard.php">Back to Admin Dashboard</a>
        </main>
    </body>
    </html>
    <?php
    exit;
}

$tables = $overviewResponse['data']['tables'] ?? [];
$selectedTable = trim((string) ($_GET['table'] ?? 'users'));
$pageNumber = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$pageNumber = $pageNumber === false ? 1 : max(1, $pageNumber);

$tableResponse = $databaseController->getTableData(
    $actor,
    $selectedTable,
    $pageNumber,
    25
);

$tableData = !empty($tableResponse['success'])
    ? $tableResponse['data']
    : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Viewer | PetRide</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/database-viewer.css">
</head>
<body class="database-page">

    <header class="navbar database-navbar">
        <a href="admin-dashboard.php" class="logo">Pet<span>Ride</span></a>
        <div class="database-nav-actions">
            <a href="admin-dashboard.php" class="database-back-link">← Back to Admin</a>
            <button id="language-toggle" class="language-toggle" type="button">🇬🇧 EN</button>
            <a href="login.php?switch=1" class="login-link" data-logout data-switch-account>Switch Account</a>
            <a href="home.php" class="login-link" data-logout>Log Out</a>
        </div>
    </header>

    <main class="database-main">
        <section class="database-heading">
            <div>
                <span class="eyebrow">ADMINISTRATION / DATABASE</span>
                <h1>Database Viewer</h1>
                <p>Browse the records currently stored in your local PetRide SQLite database.</p>
            </div>
            <span class="database-readonly-badge">Read only</span>
        </section>

        <section class="database-summary-grid" aria-label="Database summary">
            <article class="database-summary-card">
                <span>Database tables</span>
                <strong><?= (int) ($overviewResponse['data']['table_count'] ?? 0) ?></strong>
            </article>
            <article class="database-summary-card">
                <span>Selected table</span>
                <strong><?= $tableData !== null ? databaseViewerEscape($tableData['label']) : '—' ?></strong>
            </article>
            <article class="database-summary-card">
                <span>Records in selected table</span>
                <strong><?= $tableData !== null ? (int) $tableData['total'] : '—' ?></strong>
            </article>
        </section>

        <section class="database-browser">
            <aside class="database-sidebar">
                <div class="database-sidebar-heading">
                    <span class="eyebrow">STRUCTURE</span>
                    <h2>Tables</h2>
                </div>

                <nav class="database-table-list" aria-label="Database tables">
                    <?php foreach ($tables as $table): ?>
                        <a
                            class="database-table-link <?= $selectedTable === $table['name'] ? 'active' : '' ?>"
                            href="?table=<?= rawurlencode($table['name']) ?>"
                        >
                            <span>
                                <strong><?= databaseViewerEscape($table['label']) ?></strong>
                                <small><?= databaseViewerEscape($table['name']) ?></small>
                            </span>
                            <span class="database-row-count"><?= (int) $table['count'] ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </aside>

            <section class="database-table-panel">
                <?php if ($tableData === null): ?>
                    <div class="database-empty-state">
                        <h2>Table unavailable</h2>
                        <p><?= databaseViewerEscape($tableResponse['message'] ?? 'Choose a table from the list.') ?></p>
                    </div>
                <?php else: ?>
                    <div class="database-panel-heading">
                        <div>
                            <span class="eyebrow">TABLE CONTENTS</span>
                            <h2><?= databaseViewerEscape($tableData['label']) ?></h2>
                            <p>
                                <?= databaseViewerEscape($tableData['table']) ?>
                                · <?= (int) $tableData['total'] ?> records
                            </p>
                        </div>
                        <span class="database-page-label">
                            Page <?= (int) $tableData['page'] ?> of <?= (int) $tableData['total_pages'] ?>
                        </span>
                    </div>

                    <?php if ($tableData['table'] === 'users'): ?>
                        <p class="database-security-note">
                            🔒 Password hashes are intentionally hidden from this viewer.
                        </p>
                    <?php endif; ?>

                    <div class="database-grid-wrap">
                        <table class="database-grid">
                            <thead>
                                <tr>
                                    <?php foreach ($tableData['columns'] as $column): ?>
                                        <th><?= databaseViewerEscape($column) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($tableData['rows']) === 0): ?>
                                    <tr>
                                        <td class="database-no-records" colspan="<?= count($tableData['columns']) ?>">
                                            No records in this table yet.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($tableData['rows'] as $row): ?>
                                        <tr>
                                            <?php foreach ($tableData['columns'] as $column): ?>
                                                <td><?= databaseViewerEscape($row[$column] ?? null) ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="database-pagination">
                        <span>
                            Showing <?= count($tableData['rows']) ?> of <?= (int) $tableData['total'] ?> records
                        </span>
                        <div>
                            <?php if ($tableData['page'] > 1): ?>
                                <a href="?table=<?= rawurlencode($selectedTable) ?>&page=<?= (int) $tableData['page'] - 1 ?>">← Previous</a>
                            <?php endif; ?>
                            <?php if ($tableData['page'] < $tableData['total_pages']): ?>
                                <a href="?table=<?= rawurlencode($selectedTable) ?>&page=<?= (int) $tableData['page'] + 1 ?>">Next →</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </section>

        <p class="database-footer-note">
            This page is a read-only view of the six PetRide tables. Changes must be made through the application.
        </p>
    </main>

    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/session.js"></script>
</body>
</html>

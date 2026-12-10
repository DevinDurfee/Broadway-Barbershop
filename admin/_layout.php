<?php
/** Shared admin page frame. Call admin_header() then admin_footer(). */
require_once __DIR__ . '/../includes/auth.php';
$ENTITIES = require __DIR__ . '/../includes/entities.php';

function admin_header(string $title, string $active = ''): void
{
    global $ENTITIES;
    $groups = [
        'Website content' => ['services', 'categories', 'hours', 'contact'],
        'People'          => ['barbers', 'barber_schedule', 'barber_services'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="pole-bar" aria-hidden="true"></div>
<div class="admin-shell">
    <aside class="admin-side">
        <a class="brand" href="index.php"><span class="brand-text">Admin</span></a>
        <a href="index.php"<?= $active === 'dashboard' ? ' class="is-active"' : '' ?>>Dashboard</a>
        <a href="reports.php"<?= $active === 'reports' ? ' class="is-active"' : '' ?>>Reports</a>
        <?php foreach ($groups as $heading => $keys): ?>
            <h4><?= e($heading) ?></h4>
            <?php foreach ($keys as $key): ?>
                <a href="manage.php?e=<?= e($key) ?>"<?= $active === $key ? ' class="is-active"' : '' ?>><?= e($ENTITIES[$key]['plural']) ?></a>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <h4>Account</h4>
        <a href="../index.php" target="_blank" rel="noopener">View public site ↗</a>
        <a href="logout.php">Sign out (<?= e($_SESSION['admin_name'] ?? '') ?>)</a>
    </aside>
    <main class="admin-main">
        <?php foreach (take_flashes() as $f): ?>
            <div class="flash flash-<?= $f['type'] === 'error' ? 'error' : 'ok' ?>" role="status"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    ?>
    </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
<?php
}

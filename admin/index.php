<?php
require_once __DIR__ . '/_layout.php';
require_admin();

admin_header('Dashboard', 'dashboard');
?>
<h1>Dashboard</h1>
<p class="muted">Pick a list to add, edit or delete records. Changes show on the public site immediately.</p>

<div class="stat-grid">
    <?php foreach ($ENTITIES as $key => $entity): ?>
        <a class="stat" href="manage.php?e=<?= e($key) ?>">
            <strong><?= (int)query_value("SELECT COUNT(*) FROM {$entity['table']}") ?></strong>
            <?= e($entity['plural']) ?>
        </a>
    <?php endforeach; ?>
</div>

<h2 style="margin-top:2rem">Reports</h2>
<p><a class="btn" href="reports.php">Open the three reports</a></p>
<?php admin_footer(); ?>

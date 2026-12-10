<?php
$pageTitle = 'Our Barbers';
$active = 'barbers';
require __DIR__ . '/includes/header.php';

$barbers = query_all('SELECT * FROM barbers WHERE is_active = 1 ORDER BY barber_id');

// Work days per barber, in weekday order (the ENUM sorts Monday..Sunday)
$schedule = [];
foreach (query_all('SELECT barber_id, day_of_week, note FROM barber_schedule ORDER BY day_of_week') as $r) {
    $schedule[$r['barber_id']][] = $r;
}
?>
<section class="page-head">
    <h1>Meet the team</h1>
    <p>Everyone takes walk-ins. These are the usual work days: call the shop if you want to be sure someone is in.</p>
</section>

<section class="section">
    <div class="barber-grid">
        <?php foreach ($barbers as $b): ?>
            <?php $days = $schedule[$b['barber_id']] ?? []; ?>
            <article class="barber-card" id="barber-<?= (int)$b['barber_id'] ?>">
                <div class="avatar avatar-lg"><?= e(initials($b)) ?></div>
                <h2><?= e(barber_name($b)) ?></h2>
                <p class="muted"><?= e($b['role']) ?><?= $b['years_experience'] !== null ? ' · ' . (int)$b['years_experience'] . ' years experience' : '' ?></p>

                <?php if ($days): ?>
                    <ul class="tags work-days" aria-label="Work days">
                        <?php foreach ($days as $d): ?>
                            <li><?= e(substr($d['day_of_week'], 0, 3)) ?><?= $d['note'] ? ' <small>(' . e($d['note']) . ')</small>' : '' ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="muted">Call the shop for this barber's days.</p>
                <?php endif; ?>

                <?php if ($b['bio']): ?><p><?= e($b['bio']) ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

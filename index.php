<?php
$pageTitle = 'Walk-in Haircuts & Beard Trims';
$active = 'home';
require __DIR__ . '/includes/header.php';

$hours = weekly_hours();
$todayName = date('l');

// Services with their lowest price among active barbers (unpriced services are left out)
$popular = query_all(
    'SELECT s.name, s.description, MIN(bs.price) AS low_price
       FROM services s
       JOIN barber_services bs ON bs.service_id = s.service_id
       JOIN barbers b ON b.barber_id = bs.barber_id AND b.is_active = 1
   GROUP BY s.service_id
   ORDER BY s.service_id'
);

$barbers = query_all('SELECT * FROM barbers WHERE is_active = 1 ORDER BY barber_id');
?>
<section class="hero">
    <div class="hero-inner">
        <p class="eyebrow">Walk-ins welcome · No appointment needed</p>
        <h1>Walk in.<br>Sit down.<br>Look sharp.</h1>
        <p class="lead"><?= e($contact['About'] ?? 'A friendly walk-in barbershop on Broadway.') ?></p>
        <div class="hero-actions">
            <a class="btn" href="location.php">Hours &amp; directions</a>
            <a class="btn btn-ghost" href="services.php">See services</a>
        </div>
        <p class="open-badge" id="open-badge"
           data-timezone="<?= e($cfg['timezone']) ?>"
           data-hours='<?= e(json_encode(array_map(fn($h) => [
               'day' => $h['day_of_week'], 'closed' => (bool)$h['is_closed'],
               'open' => $h['open_time'], 'close' => $h['close_time'],
           ], $hours))) ?>'>
            <?php $t = array_values(array_filter($hours, fn($h) => $h['day_of_week'] === $todayName))[0] ?? null; ?>
            Today (<?= e($todayName) ?>): <?= $t ? e(fmt_hours($t)) : 'see hours' ?>
        </p>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <h2>Services</h2>
        <a href="services.php">Full price list →</a>
    </div>
    <div class="card-grid">
        <?php foreach ($popular as $s): ?>
            <article class="card">
                <h3><?= e($s['name']) ?></h3>
                <p><?= e($s['description']) ?></p>
                <p class="card-meta"><span class="price"><?= e(price_label($s['low_price'])) ?></span></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="section section-alt">
    <div class="section-head">
        <h2>The team</h2>
        <a href="barbers.php">Who works when →</a>
    </div>
    <div class="barber-strip">
        <?php foreach ($barbers as $b): ?>
            <a class="barber-chip" href="barbers.php#barber-<?= (int)$b['barber_id'] ?>">
                <span class="avatar"><?= e(initials($b)) ?></span>
                <strong><?= e($b['first_name']) ?></strong>
                <small><?= e($b['role']) ?></small>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

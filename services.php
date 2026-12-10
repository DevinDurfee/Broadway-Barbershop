<?php
$pageTitle = 'Services & Prices';
$active = 'services';
require __DIR__ . '/includes/header.php';

$categories = query_all('SELECT category_id, name, description FROM service_categories ORDER BY category_id');

// One row per service with the price range actually charged by active barbers.
// Services with no listed price still appear (LEFT JOINs) and show "Ask in shop".
$services = query_all(
    'SELECT s.service_id, s.category_id, s.name, s.description, s.base_price,
            MIN(bs.price) AS low_price, MAX(bs.price) AS high_price
       FROM services s
  LEFT JOIN barber_services bs ON bs.service_id = s.service_id
  LEFT JOIN barbers b ON b.barber_id = bs.barber_id AND b.is_active = 1
   GROUP BY s.service_id
   ORDER BY s.service_id'
);

// Which barbers offer each service, with their own price
$offerings = [];
foreach (query_all(
    'SELECT bs.service_id, b.first_name, bs.price
       FROM barber_services bs JOIN barbers b ON b.barber_id = bs.barber_id
      WHERE b.is_active = 1 ORDER BY b.barber_id'
) as $o) {
    $offerings[$o['service_id']][] = $o;
}

$byCategory = [];
foreach ($services as $s) {
    $byCategory[$s['category_id']][] = $s;
}
?>
<section class="page-head">
    <h1>Services &amp; prices</h1>
    <p>Prices start at the amount shown. Open a service to see who offers it.</p>
    <div class="filters" role="group" aria-label="Filter by category">
        <button class="chip is-on" data-filter="all">All</button>
        <?php foreach ($categories as $c): ?>
            <button class="chip" data-filter="cat-<?= (int)$c['category_id'] ?>"><?= e($c['name']) ?></button>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <?php foreach ($categories as $c): ?>
        <?php if (empty($byCategory[$c['category_id']])) continue; ?>
        <div class="category" data-category="cat-<?= (int)$c['category_id'] ?>">
            <h2><?= e($c['name']) ?></h2>
            <?php if ($c['description']): ?><p class="muted"><?= e($c['description']) ?></p><?php endif; ?>
            <ul class="menu">
                <?php foreach ($byCategory[$c['category_id']] as $s): ?>
                    <?php $priceText = price_label($s['low_price'] ?? $s['base_price'], $s['high_price'] ?? $s['base_price']); ?>
                    <li>
                        <details>
                            <summary>
                                <span class="menu-name"><?= e($s['name']) ?></span>
                                <span class="menu-dots" aria-hidden="true"></span>
                                <span class="price"><?= e($priceText) ?></span>
                            </summary>
                            <p><?= e($s['description']) ?></p>
                            <?php if (!empty($offerings[$s['service_id']])): ?>
                                <p class="offered-by"><strong>Offered by:</strong>
                                    <?= e(implode(', ', array_map(fn($o) => $o['first_name'], $offerings[$s['service_id']]))) ?></p>
                            <?php else: ?>
                                <p class="offered-by">Ask in the shop for pricing and availability.</p>
                            <?php endif; ?>
                        </details>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

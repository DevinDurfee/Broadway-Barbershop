<?php
$pageTitle = 'Hours & Location';
$active = 'location';
require __DIR__ . '/includes/header.php';

$hours = weekly_hours();
$today = date('l');
$address = $contact['Address'] ?? '';
$mapQuery = rawurlencode($address);
?>
<section class="page-head">
    <h1>Hours &amp; location</h1>
    <p><?= e($contact['Walk-in policy'] ?? 'Walk-ins welcome.') ?></p>
</section>

<section class="section two-col">
    <div>
        <h2>Hours</h2>
        <table class="hours-table">
            <?php foreach ($hours as $h): ?>
                <tr<?= $h['day_of_week'] === $today ? ' class="today"' : '' ?>>
                    <th scope="row"><?= e($h['day_of_week']) ?></th>
                    <td><?= e(fmt_hours($h)) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <h2>Contact</h2>
        <dl class="contact-list">
            <?php foreach ($contact as $label => $value): ?>
                <?php if (in_array($label, ['Walk-in policy', 'About', 'Location note'], true)) continue; ?>
                <dt><?= e($label) ?></dt>
                <dd>
                    <?php if ($label === 'Address' && !empty($contact['Location note'])): ?>
                        <?= e($value) ?><br><span class="muted"><?= e($contact['Location note']) ?></span>
                    <?php elseif ($label === 'Phone'): ?>
                        <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $value)) ?>"><?= e($value) ?></a>
                    <?php elseif ($label === 'Email'): ?>
                        <a href="mailto:<?= e($value) ?>"><?= e($value) ?></a>
                    <?php else: ?>
                        <?= e($value) ?>
                    <?php endif; ?>
                </dd>
            <?php endforeach; ?>
        </dl>
    </div>

    <?php if ($address): ?>
    <div>
        <h2>Find us</h2>
        <iframe class="map" title="Map showing <?= e($address) ?>" loading="lazy"
                src="https://maps.google.com/maps?q=<?= $mapQuery ?>&amp;output=embed"></iframe>
        <p><a class="btn" target="_blank" rel="noopener"
              href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= $mapQuery ?>">Get directions</a></p>
    </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

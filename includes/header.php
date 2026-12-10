<?php
/**
 * Public site header. Set these before including:
 *   $pageTitle  - text for the <title>
 *   $active     - 'home' | 'services' | 'barbers' | 'location'
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
$cfg = require __DIR__ . '/config.php';
date_default_timezone_set($cfg['timezone']);
$contact = contact_items();
$nav = [
    'home'     => ['index.php',    'Home'],
    'services' => ['services.php', 'Services & Prices'],
    'barbers'  => ['barbers.php',  'Our Barbers'],
    'location' => ['location.php', 'Hours & Location'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Broadway Barbershop') ?> | Broadway Barbershop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="pole-bar" aria-hidden="true"></div>
<header class="site-header">
    <a class="brand" href="index.php">
        <span class="brand-mark" aria-hidden="true"></span>
        <span class="brand-text">Broadway <em>Barbershop</em></span>
    </a>
    <button class="nav-toggle" aria-label="Menu" aria-expanded="false" aria-controls="site-nav">Menu</button>
    <nav id="site-nav" class="site-nav">
        <?php foreach ($nav as $key => [$href, $label]): ?>
            <a href="<?= $href ?>"<?= ($active ?? '') === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</header>
<main>

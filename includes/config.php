<?php
/**
 * Database settings.
 * Defaults match a fresh XAMPP / phpMyAdmin install (user "root", no password).
 * Override with environment variables, or edit the values below.
 */
return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'name' => getenv('DB_NAME') ?: 'broadway_barbershop',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    // The shop's local time zone, used for the "Open now" badge.
    'timezone' => 'America/Denver',
];

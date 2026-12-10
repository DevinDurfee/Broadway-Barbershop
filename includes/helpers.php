<?php
/** Small formatting helpers shared by the public site and the admin area. */

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($amount): string
{
    $amount = (float)$amount;
    return '$' . number_format($amount, $amount == floor($amount) ? 0 : 2);
}

function fmt_time(?string $time): string
{
    return $time ? date('g:i A', strtotime($time)) : '';
}

/** "9:00 AM - 6:00 PM" or "Closed" */
function fmt_hours(array $row): string
{
    if ($row['is_closed']) {
        return 'Closed';
    }
    return fmt_time($row['open_time']) . ' – ' . fmt_time($row['close_time']);
}

/** "Dawn Durfee", or just "Nicole" when there is no last name on file. */
function barber_name(array $barber): string
{
    return trim($barber['first_name'] . ' ' . ($barber['last_name'] ?? ''));
}

function initials(array $barber): string
{
    return strtoupper(mb_substr($barber['first_name'], 0, 1) . mb_substr($barber['last_name'] ?? '', 0, 1));
}

/** "from $21", or "Ask in shop" when the shop lists no price. */
function price_label($low, $high = null): string
{
    if ($low === null) {
        return 'Ask in shop';
    }
    $high = $high ?? $low;
    return $low == $high ? 'from ' . money($low) : money($low) . '–' . money($high);
}

/** Contact items as [label => value]. */
function contact_items(): array
{
    $items = [];
    foreach (query_all('SELECT label, value FROM contact_info ORDER BY display_order, label') as $r) {
        $items[$r['label']] = $r['value'];
    }
    return $items;
}

function weekly_hours(): array
{
    return query_all('SELECT * FROM business_hours ORDER BY day_of_week');
}

<?php
/**
 * Three parameterised reports. Each joins at least three tables, takes a value from
 * the user, and shows names instead of ids. Reports 2 and 3 aggregate with GROUP BY
 * and filter the groups with HAVING. All the work happens in SQL.
 */
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/crud.php';
require_admin();

$categoryOptions = query_all('SELECT category_id, name FROM service_categories ORDER BY category_id');
$barberOptions   = query_all("SELECT barber_id, CONCAT_WS(' ', first_name, last_name) AS name FROM barbers ORDER BY barber_id");
$weekdays        = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

/** Read an integer parameter from the query string, falling back to a default. */
function param_int(string $name, int $default, int $min, int $max): int
{
    $n = filter_var($_GET[$name] ?? null, FILTER_VALIDATE_INT);
    return ($n === false || $n === null || $n < $min || $n > $max) ? $default : $n;
}

// ---- parameters (defaults make each report show results on first load) ----
$r1Category = param_int('r1_category', (int)$categoryOptions[0]['category_id'], 1, 1000000);
$r2Barber   = param_int('r2_barber', 0, 0, 1000000);               // 0 = every barber
$r2Min      = param_int('r2_min', 3, 1, 100);
$r3Day      = in_array($_GET['r3_day'] ?? '', $weekdays, true) ? $_GET['r3_day'] : '';   // '' = every day
$r3Min      = param_int('r3_min', 2, 1, 20);

// ---- Report 1: who offers what in a category, and for how much ----
// Joins: barber_services + barbers + services + service_categories (4 tables)
$sql1 = "SELECT s.name AS service,
                CONCAT_WS(' ', b.first_name, b.last_name) AS barber,
                bs.price AS price
           FROM barber_services bs
           JOIN barbers b ON b.barber_id = bs.barber_id
           JOIN services s ON s.service_id = bs.service_id
           JOIN service_categories c ON c.category_id = s.category_id
          WHERE c.category_id = ? AND b.is_active = 1
       ORDER BY s.service_id, bs.price, b.barber_id";
$rows1 = query_all($sql1, [$r1Category]);

// ---- Report 2: price summary per category (GROUP BY + aggregates + HAVING) ----
// Joins: service_categories + services + barber_services + barbers (4 tables)
$sql2 = "SELECT c.name AS category,
                COUNT(DISTINCT s.service_id) AS priced_services,
                ROUND(AVG(bs.price), 2) AS average_price,
                MIN(bs.price) AS lowest_price,
                MAX(bs.price) AS highest_price
           FROM service_categories c
           JOIN services s ON s.category_id = c.category_id
           JOIN barber_services bs ON bs.service_id = s.service_id
           JOIN barbers b ON b.barber_id = bs.barber_id
          WHERE b.is_active = 1 AND (? = 0 OR b.barber_id = ?)
       GROUP BY c.category_id, c.name
         HAVING COUNT(DISTINCT s.service_id) >= ?
       ORDER BY average_price DESC, category";
$rows2 = query_all($sql2, [$r2Barber, $r2Barber, $r2Min]);

// ---- Report 3: who is working each day (GROUP BY + COUNT + HAVING) ----
// Joins: business_hours + barber_schedule + barbers (3 tables)
$sql3 = "SELECT h.day_of_week AS day,
                h.open_time AS opens,
                h.close_time AS closes,
                COUNT(b.barber_id) AS barbers_working,
                GROUP_CONCAT(b.first_name ORDER BY b.barber_id SEPARATOR ', ') AS who_is_in
           FROM business_hours h
           JOIN barber_schedule sc ON sc.day_of_week = h.day_of_week
           JOIN barbers b ON b.barber_id = sc.barber_id
          WHERE b.is_active = 1 AND h.is_closed = 0 AND (? = '' OR h.day_of_week = ?)
       GROUP BY h.hours_id, h.day_of_week, h.open_time, h.close_time
         HAVING COUNT(b.barber_id) >= ?
       ORDER BY h.hours_id";
$rows3 = query_all($sql3, [$r3Day, $r3Day, $r3Min]);

/** Print a result table, with names and labels instead of keys. */
function report_table(array $rows, array $columns): void
{
    if (!$rows): ?>
        <p class="flash flash-error">No results for those choices. Try loosening the filter.</p>
    <?php return; endif; ?>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><?php foreach ($columns as [$heading]): ?><th><?= e($heading) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr><?php foreach ($columns as $col => $spec): ?>
                <td><?= e(crud_format($row[$col] ?? null, $spec[1] ?? null)) ?></td>
            <?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p class="muted"><?= count($rows) ?> row(s)</p>
    <?php
}

admin_header('Reports', 'reports');
?>
<h1>Reports</h1>
<p class="muted">Change a value and press Run. Each report is a single SQL query; the query behind it is shown under each result.</p>

<!-- ============ Report 1 ============ -->
<section class="report-card">
    <h2>1 · Price list by category</h2>
    <p>Which barber offers each service in a category, and what they charge.</p>
    <form class="report-form" method="get" action="reports.php#r1" id="r1">
        <input type="hidden" name="r2_barber" value="<?= $r2Barber ?>"><input type="hidden" name="r2_min" value="<?= $r2Min ?>">
        <input type="hidden" name="r3_day" value="<?= e($r3Day) ?>"><input type="hidden" name="r3_min" value="<?= $r3Min ?>">
        <div class="field">
            <label for="r1_category">Category</label>
            <select name="r1_category" id="r1_category">
                <?php foreach ($categoryOptions as $o): ?>
                    <option value="<?= (int)$o['category_id'] ?>"<?= $r1Category === (int)$o['category_id'] ? ' selected' : '' ?>><?= e($o['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit">Run report</button>
    </form>
    <?php report_table($rows1, ['service' => ['Service'], 'barber' => ['Barber'], 'price' => ['Price', 'money']]); ?>
    <details><summary>Show the SQL</summary><pre><?= e($sql1) ?></pre></details>
</section>

<!-- ============ Report 2 ============ -->
<section class="report-card">
    <h2>2 · Price summary by category</h2>
    <p>Average, lowest and highest price in each category for one barber (or everyone), keeping only categories with at least the number of priced services you choose.</p>
    <form class="report-form" method="get" action="reports.php#r2" id="r2">
        <input type="hidden" name="r1_category" value="<?= $r1Category ?>">
        <input type="hidden" name="r3_day" value="<?= e($r3Day) ?>"><input type="hidden" name="r3_min" value="<?= $r3Min ?>">
        <div class="field">
            <label for="r2_barber">Barber</label>
            <select name="r2_barber" id="r2_barber">
                <option value="0">All barbers</option>
                <?php foreach ($barberOptions as $o): ?>
                    <option value="<?= (int)$o['barber_id'] ?>"<?= $r2Barber === (int)$o['barber_id'] ? ' selected' : '' ?>><?= e($o['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="r2_min">At least this many priced services</label>
            <input type="number" name="r2_min" id="r2_min" min="1" max="100" value="<?= $r2Min ?>">
        </div>
        <button class="btn" type="submit">Run report</button>
    </form>
    <?php report_table($rows2, ['category' => ['Category'], 'priced_services' => ['Priced services'], 'average_price' => ['Average price', 'money'],
                                'lowest_price' => ['Lowest price', 'money'], 'highest_price' => ['Highest price', 'money']]); ?>
    <details><summary>Show the SQL</summary><pre><?= e($sql2) ?></pre></details>
</section>

<!-- ============ Report 3 ============ -->
<section class="report-card">
    <h2>3 · Who is working each day</h2>
    <p>For each open day, how many barbers are scheduled and who they are, keeping only days with at least the number of barbers you choose.</p>
    <form class="report-form" method="get" action="reports.php#r3" id="r3">
        <input type="hidden" name="r1_category" value="<?= $r1Category ?>">
        <input type="hidden" name="r2_barber" value="<?= $r2Barber ?>"><input type="hidden" name="r2_min" value="<?= $r2Min ?>">
        <div class="field">
            <label for="r3_day">Day</label>
            <select name="r3_day" id="r3_day">
                <option value="">Every day</option>
                <?php foreach ($weekdays as $d): ?>
                    <option value="<?= e($d) ?>"<?= $r3Day === $d ? ' selected' : '' ?>><?= e($d) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="r3_min">At least this many barbers</label>
            <input type="number" name="r3_min" id="r3_min" min="1" max="20" value="<?= $r3Min ?>">
        </div>
        <button class="btn" type="submit">Run report</button>
    </form>
    <?php report_table($rows3, ['day' => ['Day'], 'opens' => ['Opens', 'time'], 'closes' => ['Closes', 'time'],
                                'barbers_working' => ['Barbers scheduled'], 'who_is_in' => ['Who']]); ?>
    <details><summary>Show the SQL</summary><pre><?= e($sql3) ?></pre></details>
</section>
<?php admin_footer(); ?>

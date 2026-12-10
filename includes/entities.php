<?php
/**
 * Describes every table the admin can manage. admin/manage.php reads this
 * to build the list, create, edit and delete screens, so adding a new
 * entity means adding one block here.
 *
 * Keys per entity
 *   table, pk       - table name and primary key column
 *   title, plural   - names shown in the interface
 *   label_sql       - SQL expression that names a row in messages ("Haircuts")
 *   list_sql        - SELECT for the list screen; must return the pk AS id
 *   columns         - list columns: result key => [heading, format]
 *   fields          - form fields: column => [label, type, options...]
 *   guards          - delete is REFUSED if one of these counts is above zero
 *   cascades        - rows that are removed on purpose along with the record
 *                     (the foreign keys in schema.sql do the actual delete)
 *   validate        - optional closure(array $values): array of [field => error]
 *   normalize       - optional closure(array $values): array of cleaned values
 */

// "Dawn Durfee", or just "Nicole" when no last name is on file
$barberName = "CONCAT_WS(' ', first_name, last_name)";

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

return [

    'services' => [
        'table' => 'services', 'pk' => 'service_id',
        'title' => 'Service', 'plural' => 'Services',
        'label_sql' => 'name',
        'list_sql' => 'SELECT s.service_id AS id, s.name, c.name AS category, s.base_price AS price
                         FROM services s JOIN service_categories c ON c.category_id = s.category_id
                     ORDER BY c.category_id, s.name',
        'columns' => ['name' => ['Service'], 'category' => ['Category'], 'price' => ['"From" price', 'money']],
        'fields' => [
            'name'        => ['Name', 'text', 'required' => true, 'max' => 80],
            'category_id' => ['Category', 'select', 'required' => true,
                              'options_sql' => 'SELECT category_id, name FROM service_categories ORDER BY name'],
            'description' => ['Description', 'textarea', 'max' => 255],
            'base_price'  => ['"From" price ($)', 'decimal', 'min' => 0, 'max' => 9999,
                              'hint' => 'Leave blank for services with no listed price: the site shows "Ask in shop".'],
        ],
        'guards' => [],
        'cascades' => [
            ['sql' => 'SELECT COUNT(*) FROM barber_services WHERE service_id = ?', 'noun' => 'barber price listing(s)'],
        ],
    ],

    'categories' => [
        'table' => 'service_categories', 'pk' => 'category_id',
        'title' => 'Service category', 'plural' => 'Service categories',
        'label_sql' => 'name',
        'list_sql' => 'SELECT c.category_id AS id, c.name, c.description, COUNT(s.service_id) AS services
                         FROM service_categories c LEFT JOIN services s ON s.category_id = c.category_id
                     GROUP BY c.category_id ORDER BY c.category_id',
        'columns' => ['name' => ['Category'], 'description' => ['Description'], 'services' => ['Services']],
        'fields' => [
            'name'        => ['Name', 'text', 'required' => true, 'max' => 60],
            'description' => ['Description', 'text', 'max' => 255],
        ],
        'guards' => [
            ['sql' => 'SELECT COUNT(*) FROM services WHERE category_id = ?',
             'message' => "Can't delete the category “%s”; it still has %d service(s). Move or delete those services first."],
        ],
        'cascades' => [],
    ],

    'hours' => [
        'table' => 'business_hours', 'pk' => 'hours_id',
        'title' => 'Opening hours', 'plural' => 'Opening hours',
        'label_sql' => 'day_of_week',
        'list_sql' => 'SELECT hours_id AS id, day_of_week AS day, open_time, close_time, is_closed
                         FROM business_hours ORDER BY day_of_week',
        'columns' => ['day' => ['Day'], 'open_time' => ['Opens', 'time'], 'close_time' => ['Closes', 'time'],
                      'is_closed' => ['Closed all day', 'yesno']],
        'fields' => [
            'day_of_week' => ['Day', 'enum', 'required' => true, 'options' => $days],
            'is_closed'   => ['Closed all day', 'bool'],
            'open_time'   => ['Opens', 'time', 'hint' => 'Leave blank if closed all day.'],
            'close_time'  => ['Closes', 'time'],
        ],
        'guards' => [],
        'cascades' => [],
        'validate' => function (array $v): array {
            $errors = [];
            if (!$v['is_closed']) {
                if ($v['open_time'] === null)  $errors['open_time']  = 'Enter an opening time, or tick "Closed all day".';
                if ($v['close_time'] === null) $errors['close_time'] = 'Enter a closing time, or tick "Closed all day".';
                if ($v['open_time'] !== null && $v['close_time'] !== null && $v['open_time'] >= $v['close_time']) {
                    $errors['close_time'] = 'Closing time must be after opening time.';
                }
            }
            return $errors;
        },
        'normalize' => function (array $v): array {
            if ($v['is_closed']) {
                $v['open_time'] = $v['close_time'] = null;
            }
            return $v;
        },
    ],

    'contact' => [
        'table' => 'contact_info', 'pk' => 'info_id',
        'title' => 'Business info item', 'plural' => 'Business info',
        'label_sql' => 'label',
        'list_sql' => 'SELECT info_id AS id, label, value, display_order AS position
                         FROM contact_info ORDER BY display_order, label',
        'columns' => ['label' => ['Label'], 'value' => ['Shown on the site as'], 'position' => ['Order']],
        'fields' => [
            'label'         => ['Label', 'text', 'required' => true, 'max' => 40,
                                'hint' => 'These labels get special treatment on the site: Address (map), Location note, Phone and Email (links), Walk-in policy and About (home page).'],
            'value'         => ['Value', 'text', 'required' => true, 'max' => 255],
            'display_order' => ['Order', 'int', 'required' => true, 'min' => 0, 'max' => 255, 'default' => 10],
        ],
        'guards' => [],
        'cascades' => [],
    ],

    'barbers' => [
        'table' => 'barbers', 'pk' => 'barber_id',
        'title' => 'Barber', 'plural' => 'Barbers',
        'label_sql' => $barberName,
        'list_sql' => "SELECT b.barber_id AS id, CONCAT_WS(' ', b.first_name, b.last_name) AS name, b.role,
                              COUNT(DISTINCT bs.service_id) AS services, b.is_active AS active
                         FROM barbers b LEFT JOIN barber_services bs ON bs.barber_id = b.barber_id
                     GROUP BY b.barber_id ORDER BY b.barber_id",
        'columns' => ['name' => ['Barber'], 'role' => ['Role'], 'services' => ['Services'],
                      'active' => ['Shown on site', 'yesno']],
        'fields' => [
            'first_name'       => ['First name', 'text', 'required' => true, 'max' => 40],
            'last_name'        => ['Last name', 'text', 'max' => 40, 'hint' => 'Optional.'],
            'role'             => ['Role', 'text', 'required' => true, 'max' => 40, 'default' => 'Barber'],
            'years_experience' => ['Years of experience', 'int', 'min' => 0, 'max' => 70, 'hint' => 'Optional. Shown on the site only when filled in.'],
            'bio'              => ['Bio / note', 'textarea', 'max' => 2000],
            'is_active'        => ['Show on the public site', 'bool', 'default' => 1],
        ],
        'guards' => [],
        'cascades' => [
            ['sql' => 'SELECT COUNT(*) FROM barber_services WHERE barber_id = ?', 'noun' => 'service price listing(s)'],
            ['sql' => 'SELECT COUNT(*) FROM barber_schedule WHERE barber_id = ?', 'noun' => 'scheduled day(s)'],
        ],
    ],

    'barber_schedule' => [
        'table' => 'barber_schedule', 'pk' => 'schedule_id',
        'title' => 'Work day', 'plural' => 'Barber schedule',
        'label_sql' => "CONCAT('this work day (#', schedule_id, ')')",
        'list_sql' => "SELECT sc.schedule_id AS id, CONCAT_WS(' ', b.first_name, b.last_name) AS barber,
                              sc.day_of_week AS day, sc.note
                         FROM barber_schedule sc JOIN barbers b ON b.barber_id = sc.barber_id
                     ORDER BY b.barber_id, sc.day_of_week",
        'columns' => ['barber' => ['Barber'], 'day' => ['Day'], 'note' => ['Note']],
        'fields' => [
            'barber_id'   => ['Barber', 'select', 'required' => true,
                              'options_sql' => "SELECT barber_id, $barberName FROM barbers ORDER BY barber_id"],
            'day_of_week' => ['Day', 'enum', 'required' => true, 'options' => $days],
            'note'        => ['Note', 'text', 'max' => 40, 'hint' => 'Optional, e.g. "every other week" or "shared Saturdays".'],
        ],
        'guards' => [],
        'cascades' => [],
    ],

    'barber_services' => [
        'table' => 'barber_services', 'pk' => 'offering_id',
        'title' => 'Barber price listing', 'plural' => 'Barber prices',
        'label_sql' => "CONCAT('this price listing (#', offering_id, ')')",
        'list_sql' => "SELECT bs.offering_id AS id, CONCAT_WS(' ', b.first_name, b.last_name) AS barber,
                              s.name AS service, bs.price
                         FROM barber_services bs
                         JOIN barbers b ON b.barber_id = bs.barber_id
                         JOIN services s ON s.service_id = bs.service_id
                     ORDER BY b.barber_id, s.service_id",
        'columns' => ['barber' => ['Barber'], 'service' => ['Service'], 'price' => ['Their price', 'money']],
        'fields' => [
            'barber_id'  => ['Barber', 'select', 'required' => true,
                             'options_sql' => "SELECT barber_id, $barberName FROM barbers ORDER BY barber_id"],
            'service_id' => ['Service', 'select', 'required' => true,
                             'options_sql' => 'SELECT service_id, name FROM services ORDER BY name'],
            'price'      => ['Price ($)', 'decimal', 'required' => true, 'min' => 0, 'max' => 9999],
        ],
        'guards' => [],
        'cascades' => [],
    ],
];

<?php
/**
 * Generic create / retrieve / update / delete logic driven by includes/entities.php.
 * Nothing here is specific to one table.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/** Options for a select field as [id => label]. */
function crud_options(array $def): array
{
    if (isset($def['options'])) {                       // fixed list (enum)
        return array_combine($def['options'], $def['options']);
    }
    $out = [];
    foreach (query_all($def['options_sql']) as $row) {
        $vals = array_values($row);
        $out[$vals[0]] = $vals[1];
    }
    return $out;
}

/**
 * Read, clean and validate the submitted form.
 * Returns [values, errors]. Values are ready to bind to a query.
 */
function crud_read_form(array $entity): array
{
    $values = [];
    $errors = [];

    foreach ($entity['fields'] as $col => $def) {
        $label = $def[0];
        $type = $def[1];
        $raw = $_POST[$col] ?? '';
        $raw = is_string($raw) ? trim($raw) : '';

        if ($type === 'bool') {
            $values[$col] = isset($_POST[$col]) ? 1 : 0;
            continue;
        }

        if ($raw === '') {
            if (!empty($def['required']) && $col !== 'open_time' && $col !== 'close_time') {
                $errors[$col] = "$label is required.";
            }
            $values[$col] = null;
            continue;
        }

        switch ($type) {
            case 'text':
            case 'textarea':
                if (isset($def['max']) && mb_strlen($raw) > $def['max']) {
                    $errors[$col] = "$label can be at most {$def['max']} characters.";
                }
                $values[$col] = $raw;
                break;

            case 'int':
                $n = filter_var($raw, FILTER_VALIDATE_INT);
                if ($n === false) {
                    $errors[$col] = "$label must be a whole number.";
                } elseif ((isset($def['min']) && $n < $def['min']) || (isset($def['max']) && $n > $def['max'])) {
                    $errors[$col] = "$label must be between {$def['min']} and {$def['max']}.";
                }
                $values[$col] = $raw;
                break;

            case 'decimal':
                if (!is_numeric($raw)) {
                    $errors[$col] = "$label must be a number.";
                } elseif ((float)$raw < $def['min'] || (float)$raw > $def['max']) {
                    $errors[$col] = "$label must be between {$def['min']} and {$def['max']}.";
                }
                $values[$col] = $raw;
                break;

            case 'date':
                $d = DateTime::createFromFormat('Y-m-d', $raw);
                if (!$d || $d->format('Y-m-d') !== $raw) {
                    $errors[$col] = "$label must be a valid date.";
                }
                $values[$col] = $raw;
                break;

            case 'time':
                if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $raw)) {
                    $errors[$col] = "$label must be a valid time.";
                }
                $values[$col] = $raw;
                break;

            case 'select':
            case 'enum':
                // Only accept values that really are in the list
                if (!array_key_exists($raw, crud_options($def))) {
                    $errors[$col] = "Choose a valid $label.";
                }
                $values[$col] = $raw;
                break;
        }
    }

    // Entity-specific rules (for example, opening time must be before closing time)
    if (!$errors && isset($entity['validate'])) {
        $errors = $entity['validate']($values);
    }
    if (!$errors && isset($entity['normalize'])) {
        $values = $entity['normalize']($values);
    }
    return [$values, $errors];
}

/** Insert (no $id) or update ($id). Returns an error message or null on success. */
function crud_save(array $entity, array $values, int $id = 0): ?string
{
    $cols = array_keys($entity['fields']);
    try {
        if ($id === 0) {
            $sql = 'INSERT INTO ' . $entity['table'] . ' (' . implode(', ', $cols) . ') VALUES ('
                 . implode(', ', array_fill(0, count($cols), '?')) . ')';
            db()->prepare($sql)->execute(array_values($values));
        } else {
            $sql = 'UPDATE ' . $entity['table'] . ' SET '
                 . implode(', ', array_map(fn($c) => "$c = ?", $cols))
                 . ' WHERE ' . $entity['pk'] . ' = ?';
            db()->prepare($sql)->execute([...array_values($values), $id]);
        }
    } catch (PDOException $ex) {
        return crud_friendly_error($ex, $entity);
    }
    return null;
}

/** Turn a database error into something a person can act on. */
function crud_friendly_error(PDOException $ex, array $entity): string
{
    $code = $ex->errorInfo[1] ?? 0;
    return match (true) {
        $code === 1062 => 'That entry already exists. Names, days and barber/service pairs must be unique.',
        $code === 1451 => 'This record is still used by other records, so it was not deleted.',
        $code === 1452 => 'The barber, service or category you chose does not exist.',
        $code === 4025, $code === 3819 => 'One of the values is outside the allowed range.',
        default => 'Something went wrong saving that record. Nothing was changed.',
    };
}

/**
 * Delete a record the careful way.
 *  1. If a guard finds dependants, refuse with a readable message.
 *  2. Otherwise delete, and tell the user what was removed along with it.
 * Returns [success(bool), message].
 */
function crud_delete(array $entity, int $id): array
{
    $label = query_value("SELECT {$entity['label_sql']} FROM {$entity['table']} WHERE {$entity['pk']} = ?", [$id]);
    if ($label === null) {
        return [false, 'That record no longer exists.'];
    }

    foreach ($entity['guards'] as $guard) {
        $count = (int)query_value($guard['sql'], [$id]);
        if ($count > 0) {
            return [false, sprintf($guard['message'], $label, $count)];
        }
    }

    $removedAlong = [];
    foreach ($entity['cascades'] as $cascade) {
        $count = (int)query_value($cascade['sql'], [$id]);
        if ($count > 0) {
            $removedAlong[] = "$count {$cascade['noun']}";
        }
    }

    try {
        db()->prepare("DELETE FROM {$entity['table']} WHERE {$entity['pk']} = ?")->execute([$id]);
    } catch (PDOException $ex) {
        return [false, crud_friendly_error($ex, $entity)];
    }

    $message = "Deleted “{$label}”.";   // braces matter: PHP would read “$label”” as one variable name
    if ($removedAlong) {
        $message .= ' Also removed ' . implode(' and ', $removedAlong) . '.';
    }
    return [true, $message];
}

/** Format one cell of the list screen. */
function crud_format($value, ?string $format): string
{
    if ($value === null || $value === '') {
        return '';
    }
    return match ($format) {
        'money' => money($value),
        'yesno' => $value ? 'Yes' : 'No',
        'time'  => fmt_time($value),
        'stars' => str_repeat('★', (int)$value) . str_repeat('☆', 5 - (int)$value),
        default => (string)$value,
    };
}

/** Render one form control with its label and error. */
function crud_render_field(string $col, array $def, $value, ?string $error): void
{
    $label = $def[0];
    $type = $def[1];
    $id = 'f_' . $col;
    $value = $value ?? ($def['default'] ?? '');
    ?>
    <div class="field">
        <?php if ($type === 'bool'): ?>
            <label class="check" for="<?= e($id) ?>">
                <input type="checkbox" id="<?= e($id) ?>" name="<?= e($col) ?>" value="1"<?= $value ? ' checked' : '' ?>>
                <?= e($label) ?>
            </label>
        <?php else: ?>
            <label for="<?= e($id) ?>"><?= e($label) ?><?= !empty($def['required']) && $type !== 'time' ? ' *' : '' ?></label>
            <?php if ($type === 'textarea'): ?>
                <textarea id="<?= e($id) ?>" name="<?= e($col) ?>" rows="4"<?= isset($def['max']) ? ' maxlength="' . (int)$def['max'] . '"' : '' ?>><?= e($value) ?></textarea>
            <?php elseif ($type === 'select' || $type === 'enum'): ?>
                <select id="<?= e($id) ?>" name="<?= e($col) ?>">
                    <option value="">Choose…</option>
                    <?php foreach (crud_options($def) as $optValue => $optLabel): ?>
                        <option value="<?= e($optValue) ?>"<?= (string)$value === (string)$optValue ? ' selected' : '' ?>><?= e($optLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else:
                $inputType = match ($type) {
                    'int', 'decimal' => 'number', 'date' => 'date', 'time' => 'time', default => 'text',
                };
                if ($type === 'time' && $value) {
                    $value = substr((string)$value, 0, 5);   // 09:00:00 -> 09:00
                }
                ?>
                <input type="<?= $inputType ?>" id="<?= e($id) ?>" name="<?= e($col) ?>" value="<?= e($value) ?>"
                    <?= $type === 'decimal' ? ' step="0.01"' : '' ?>
                    <?= isset($def['min']) ? ' min="' . e($def['min']) . '"' : '' ?>
                    <?= isset($def['max']) && in_array($type, ['int', 'decimal'], true) ? ' max="' . e($def['max']) . '"' : '' ?>
                    <?= isset($def['max']) && $type === 'text' ? ' maxlength="' . (int)$def['max'] . '"' : '' ?>>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (!empty($def['hint'])): ?><div class="hint"><?= e($def['hint']) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="field-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    </div>
    <?php
}

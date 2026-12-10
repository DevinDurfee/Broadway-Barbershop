<?php
/**
 * One screen for every entity:
 *   manage.php?e=services                 list (retrieve)
 *   manage.php?e=services&action=new      create form
 *   manage.php?e=services&action=edit&id= update form
 *   POST action=save / action=delete      create+update / delete
 */
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/crud.php';
require_admin();

$key = $_GET['e'] ?? '';
if (!isset($ENTITIES[$key])) {
    http_response_code(404);
    exit('Unknown list. <a href="index.php">Back to the dashboard</a>');
}
$entity = $ENTITIES[$key];
$listUrl = 'manage.php?e=' . urlencode($key);

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$values = [];
$errors = [];

// ---------- handle form posts ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $postAction = $_POST['action'] ?? '';
    $postId = (int)($_POST['id'] ?? 0);

    if ($postAction === 'delete') {
        [$ok, $message] = crud_delete($entity, $postId);
        flash($ok ? 'ok' : 'error', $message);
        header("Location: $listUrl");
        exit;
    }

    if ($postAction === 'save') {
        [$values, $errors] = crud_read_form($entity);
        if (!$errors) {
            $problem = crud_save($entity, $values, $postId);
            if ($problem === null) {
                flash('ok', ($postId ? 'Saved changes to ' : 'Added ') . strtolower($entity['title']) . '.');
                header("Location: $listUrl");
                exit;
            }
            $errors['_form'] = $problem;
        }
        // Validation failed: show the form again with what the user typed
        $action = $postId ? 'edit' : 'new';
        $id = $postId;
    }
}

// ---------- form screen (create / update) ----------
if ($action === 'new' || $action === 'edit') {
    if ($action === 'edit' && !$values) {
        $values = query_one("SELECT * FROM {$entity['table']} WHERE {$entity['pk']} = ?", [$id]);
        if (!$values) {
            flash('error', 'That record no longer exists.');
            header("Location: $listUrl");
            exit;
        }
    }
    admin_header(($action === 'new' ? 'Add ' : 'Edit ') . $entity['title'], $key);
    ?>
    <h1><?= $action === 'new' ? 'Add' : 'Edit' ?> <?= e(strtolower($entity['title'])) ?></h1>
    <div class="form-card">
        <?php if (!empty($errors['_form'])): ?><div class="flash flash-error" role="alert"><?= e($errors['_form']) ?></div><?php endif; ?>
        <form method="post" action="<?= e($listUrl) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $action === 'edit' ? $id : 0 ?>">
            <?php foreach ($entity['fields'] as $col => $def): ?>
                <?php crud_render_field($col, $def, $values[$col] ?? null, $errors[$col] ?? null); ?>
            <?php endforeach; ?>
            <div class="form-actions">
                <button class="btn" type="submit">Save</button>
                <a class="btn btn-plain" href="<?= e($listUrl) ?>">Cancel</a>
            </div>
        </form>
    </div>
    <?php
    admin_footer();
    exit;
}

// ---------- list screen (retrieve) ----------
$rows = query_all($entity['list_sql']);
admin_header($entity['plural'], $key);
?>
<div class="admin-bar">
    <h1><?= e($entity['plural']) ?></h1>
    <a class="btn" href="<?= e($listUrl) ?>&amp;action=new">+ Add <?= e(strtolower($entity['title'])) ?></a>
</div>

<div class="table-wrap">
<table class="data-table">
    <thead>
        <tr>
            <?php foreach ($entity['columns'] as [$heading]): ?><th><?= e($heading) ?></th><?php endforeach; ?>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
        <tr><td colspan="<?= count($entity['columns']) + 1 ?>">Nothing here yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
        <tr>
            <?php foreach ($entity['columns'] as $col => $spec): ?>
                <td><?= e(crud_format($row[$col] ?? null, $spec[1] ?? null)) ?></td>
            <?php endforeach; ?>
            <td class="actions">
                <a class="btn btn-small btn-plain" href="<?= e($listUrl) ?>&amp;action=edit&amp;id=<?= (int)$row['id'] ?>">Edit</a>
                <form method="post" action="<?= e($listUrl) ?>" data-confirm="Delete this <?= e(strtolower($entity['title'])) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <button class="btn btn-small btn-danger" type="submit">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php admin_footer(); ?>

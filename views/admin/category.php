<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_admin();
$rows = (new ProductController())->getEveryCategory();
require_once __DIR__ . '/../layout/header.php';
?>
<h1>Manage Categories</h1>
<p class="meta">Groups customers browse by, e.g. Pain and Fever.</p>
<?php show_messages(); ?>

<form class="admin-form inline-form" action="../../actions/add_category_action.php" method="POST">
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="new-category">New category name</label>
        <input type="text" id="new-category" name="cat_name" required maxlength="100">
    </div>
    <button type="submit">Add Category</button>
</form>

<h2>All Categories</h2>
<table>
    <thead><tr><th>ID</th><th>Name (edit and press Save)</th></tr></thead>
    <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="2">None yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= (int)$row['cat_id'] ?></td>
                <td>
                    <form class="inline-edit" action="../../actions/update_category_action.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="cat_id" value="<?= (int)$row['cat_id'] ?>">
                        <input type="text" name="cat_name" value="<?= e($row['cat_name']) ?>" required maxlength="100" aria-label="Category name">
                        <button type="submit" class="btn-small">Save</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>

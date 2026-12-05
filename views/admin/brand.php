<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_admin();
$rows = (new ProductController())->getEveryBrand();
require_once __DIR__ . '/../layout/header.php';
?>
<h1>Manage Brands</h1>
<p class="meta">Manufacturers of the medicines you sell.</p>
<?php show_messages(); ?>

<form class="admin-form inline-form" action="../../actions/add_brand_action.php" method="POST">
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="new-brand">New brand name</label>
        <input type="text" id="new-brand" name="brand_name" required maxlength="100">
    </div>
    <button type="submit">Add Brand</button>
</form>

<h2>All Brands</h2>
<table>
    <thead><tr><th>ID</th><th>Name (edit and press Save)</th></tr></thead>
    <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="2">None yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= (int)$row['brand_id'] ?></td>
                <td>
                    <form class="inline-edit" action="../../actions/update_brand_action.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="brand_id" value="<?= (int)$row['brand_id'] ?>">
                        <input type="text" name="brand_name" value="<?= e($row['brand_name']) ?>" required maxlength="100" aria-label="Brand name">
                        <button type="submit" class="btn-small">Save</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>

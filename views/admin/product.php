<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_admin();

$controller = new ProductController();
$categories = $controller->getEveryCategory();
$brands = $controller->getEveryBrand();
$products = $controller->getEveryProduct();

// Edit mode: ?edit_id=N loads that medicine into the form
$editProduct = null;
$editId = filter_input(INPUT_GET, 'edit_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($editId) {
    $editProduct = $controller->productById($editId);
}
// Value for a form field: the medicine's value when editing, empty when adding
function field($product, $key, $default = '') {
    return $product ? e($product[$key]) : e($default);
}
require_once __DIR__ . '/../layout/header.php';
?>

<h1>Manage Medicines</h1>
<?php show_messages(); ?>

<?php if (empty($categories) || empty($brands)): ?>
    <p class="error-message">A medicine needs a category and a brand. Add at least one of each first:
        <a href="category.php">Categories</a> &middot; <a href="brand.php">Brands</a></p>
<?php else: ?>
    <h2><?= $editProduct ? 'Edit Medicine' : 'Add a Medicine' ?></h2>
    <?php if ($editProduct): ?><p><a href="product.php">&larr; Cancel editing</a></p><?php endif; ?>

    <form id="product-form" class="admin-form" action="../../actions/<?= $editProduct ? 'update_product_action.php' : 'add_product_action.php' ?>" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <?php if ($editProduct): ?>
            <input type="hidden" name="product_id" value="<?= (int)$editProduct['product_id'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="product_title">Medicine name (include strength and pack size)</label>
            <input type="text" id="product_title" name="product_title" maxlength="200" required placeholder="e.g. Paracetamol 500mg Tablets (Pack of 24)" value="<?= field($editProduct, 'product_title') ?>">
        </div>

        <div class="form-row-pair">
            <div class="form-group">
                <label for="product_type">Type</label>
                <select id="product_type" name="product_type" required>
                    <?php foreach (['vitamin', 'otc', 'prescription'] as $t): ?>
                        <option value="<?= $t ?>" <?= ($editProduct['product_type'] ?? 'otc') === $t ? 'selected' : '' ?>><?= e(type_label($t)) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="meta">"Prescription only" makes customers upload a signed prescription.</small>
            </div>
            <div class="form-group">
                <label for="product_max_qty">Maximum per customer (every <?= QTY_LIMIT_WINDOW_DAYS ?> days)</label>
                <select id="product_max_qty" name="product_max_qty" required>
                    <?php for ($q = 1; $q <= MAX_QTY_PER_MEDICINE; $q++): ?>
                        <option value="<?= $q ?>" <?= (int)($editProduct['product_max_qty'] ?? MAX_QTY_PER_MEDICINE) === $q ? 'selected' : '' ?>><?= $q ?></option>
                    <?php endfor; ?>
                </select>
                <small class="meta">Never more than <?= MAX_QTY_PER_MEDICINE ?>. Use a lower number for riskier medicines.</small>
            </div>
        </div>

        <div class="form-row-pair">
            <div class="form-group">
                <label for="product_price">Price (GH&#8373;)</label>
                <input type="number" id="product_price" name="product_price" step="0.01" min="0.01" required value="<?= field($editProduct, 'product_price') ?>">
            </div>
            <div class="form-group">
                <label for="product_keywords">Keywords (used by search)</label>
                <input type="text" id="product_keywords" name="product_keywords" maxlength="100" placeholder="e.g. pain, fever, headache" value="<?= field($editProduct, 'product_keywords') ?>">
            </div>
        </div>

        <div class="form-row-pair">
            <div class="form-group">
                <label for="product_cat">Category</label>
                <select id="product_cat" name="product_cat" required>
                    <option value="">Select a category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int)$category['cat_id'] ?>" <?= ($editProduct && (int)$editProduct['product_cat'] === (int)$category['cat_id']) ? 'selected' : '' ?>><?= e($category['cat_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="product_brand">Brand / manufacturer</label>
                <select id="product_brand" name="product_brand" required>
                    <option value="">Select a brand</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?= (int)$brand['brand_id'] ?>" <?= ($editProduct && (int)$editProduct['product_brand'] === (int)$brand['brand_id']) ? 'selected' : '' ?>><?= e($brand['brand_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="product_desc">Description and directions</label>
            <textarea id="product_desc" name="product_desc" maxlength="500" rows="4"><?= field($editProduct, 'product_desc') ?></textarea>
        </div>

        <div class="form-group">
            <label for="product_image">Picture (optional: JPG, PNG, GIF or WEBP, max 4 MB)<?= $editProduct ? ' — leave empty to keep the current picture' : '' ?></label>
            <?php if ($editProduct && $editProduct['has_image']): ?>
                <img class="thumb" src="<?= product_image_url($editProduct['product_id']) ?>" alt="Current picture">
            <?php endif; ?>
            <input type="file" id="product_image" name="product_image" accept="image/jpeg,image/png,image/gif,image/webp">
        </div>

        <button type="submit"><?= $editProduct ? 'Update Medicine' : 'Add Medicine' ?></button>
    </form>
<?php endif; ?>

<h2>All Medicines</h2>
<table>
    <thead><tr><th>Picture</th><th>Name</th><th>Type</th><th>Max</th><th>Category</th><th>Brand</th><th>Price</th><th></th></tr></thead>
    <tbody>
        <?php if (empty($products)): ?>
            <tr><td colspan="8">No medicines yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><?php if ($product['has_image']): ?><img class="thumb" src="<?= product_image_url($product['product_id']) ?>" alt=""><?php else: ?>💊<?php endif; ?></td>
                <td><?= e($product['product_title']) ?></td>
                <td><span class="type-badge type-<?= e($product['product_type']) ?>"><?= e(type_label($product['product_type'])) ?></span></td>
                <td><?= (int)$product['product_max_qty'] ?></td>
                <td><?= e($product['cat_name']) ?></td>
                <td><?= e($product['brand_name']) ?></td>
                <td><?= money($product['product_price']) ?></td>
                <td><a href="product.php?edit_id=<?= (int)$product['product_id'] ?>">Edit</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>

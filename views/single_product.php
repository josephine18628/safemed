<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/layout/product_card.php';

// A missing or unknown id sends the visitor back home
$proId = filter_input(INPUT_GET, 'pro_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$proId) {
    redirect('../index.php');
}
$controller = new ProductController();
$product = $controller->productById($proId);
if (!$product) {
    redirect('../index.php');
}

$limit = min((int)$product['product_max_qty'], MAX_QTY_PER_MEDICINE);

// How many more this customer may add right now (limit − recent orders − what is already in the cart)
$canAdd = $limit;
$inCart = 0;
if (is_logged_in()) {
    $cart = new CartController();
    $inCart = $cart->cartQty($proId, (int)$_SESSION['customer_id']);
    $canAdd = max(0, $cart->allowedQty($product, (int)$_SESSION['customer_id']) - $inCart);
}

// Recommendation: up to 4 other medicines from the same category
$similar = [];
foreach ($controller->productsByCategory((int)$product['product_cat']) as $other) {
    if ((int)$other['product_id'] !== $proId) {
        $similar[] = $other;
    }
}
$similar = array_slice($similar, 0, 4);

require_once __DIR__ . '/layout/header.php';
?>

<?php show_messages(); ?>
<p><a href="../index.php">&larr; Back to all medicines</a></p>

<section class="product-detail">
    <div class="product-detail-image">
        <?php if ($product['has_image']): ?>
            <img src="<?= product_image_url($proId) ?>" alt="<?= e($product['product_title']) ?>">
        <?php else: ?>
            <div class="no-image big" aria-hidden="true">💊</div>
        <?php endif; ?>
    </div>

    <div class="product-detail-info">
        <span class="type-badge type-<?= e($product['product_type']) ?>"><?= e(type_label($product['product_type'])) ?></span>
        <h1><?= e($product['product_title']) ?></h1>
        <p class="price"><?= money($product['product_price']) ?></p>
        <p class="meta">
            Category: <a href="../index.php?cat=<?= (int)$product['product_cat'] ?>"><?= e($product['cat_name']) ?></a>
            &middot;
            Brand: <a href="../index.php?brand=<?= (int)$product['product_brand'] ?>"><?= e($product['brand_name']) ?></a>
        </p>
        <?php if (!empty($product['product_desc'])): ?>
            <p><?= nl2br(e($product['product_desc'])) ?></p>
        <?php endif; ?>

        <?php if ($product['product_type'] === 'prescription'): ?>
            <p class="notice">📄 <strong>Prescription required.</strong> At checkout you must upload a photo of a valid prescription signed by your doctor.
               It is checked automatically; an unsigned prescription is not accepted.</p>
        <?php endif; ?>
        <p class="notice notice-soft">Safety limit: at most <strong><?= $limit ?></strong> per customer in <?= QTY_LIMIT_WINDOW_DAYS ?> days.
            <?php if ($inCart): ?>You already have <?= $inCart ?> in your cart.<?php endif; ?></p>

        <?php if (!is_logged_in()): ?>
            <a class="btn" href="login.php">Log in to buy</a>
        <?php elseif ($canAdd <= 0): ?>
            <p class="error-message">You have reached the safety limit for this medicine.</p>
        <?php else: ?>
            <form class="add-form" action="../actions/add_to_cart_action.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= $proId ?>">
                <label for="qty-select">Quantity</label>
                <select id="qty-select" name="qty">
                    <?php for ($q = 1; $q <= $canAdd; $q++): ?>
                        <option value="<?= $q ?>"><?= $q ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit">Add to Cart</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($similar)): ?>
    <h2>Related medicines</h2>
    <div class="product-grid">
        <?php foreach ($similar as $other) { product_card($other); } ?>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/layout/footer.php'; ?>

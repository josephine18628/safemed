<?php
// views/home.php — loaded by index.php. Shows featured medicines, or medicines filtered
// by type (?type=), category (?cat=) or brand (?brand=).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/layout/product_card.php';

$controller = new ProductController();
$catId   = filter_input(INPUT_GET, 'cat', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$brandId = filter_input(INPUT_GET, 'brand', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$type    = $_GET['type'] ?? '';
$type    = in_array($type, ['vitamin', 'otc', 'prescription'], true) ? $type : '';

$heading = 'Featured Medicines';
$filtered = true;
if ($type !== '') {
    $products = $controller->productsByType($type);
    $heading  = type_label($type);
} elseif ($catId) {
    $products = $controller->productsByCategory($catId);
    $category = $controller->categoryById($catId);
    $heading  = $category ? 'Category: ' . $category['cat_name'] : 'Medicines';
} elseif ($brandId) {
    $products = $controller->productsByBrand($brandId);
    $brand    = $controller->brandById($brandId);
    $heading  = $brand ? 'Brand: ' . $brand['brand_name'] : 'Medicines';
} else {
    $products = $controller->getFeaturedProducts(8);
    $filtered = false;
}

// Recommendation: medicines this customer bought before
$recent = [];
if (is_logged_in() && !$filtered) {
    $recent = (new OrderController())->getRecentlyPurchased((int)$_SESSION['customer_id'], 4);
}

require_once __DIR__ . '/layout/header.php';
?>

<button id="sidebar-toggle" class="sidebar-toggle" aria-label="Show categories and brands">☰</button>
<div id="sidebar-overlay" class="sidebar-overlay"></div>

<?php if (!$filtered): ?>
<section class="hero">
    <div>
        <h1>Your trusted pharmacy, online.</h1>
        <p>Multivitamins, over-the-counter and prescription medicines from our licensed pharmacy in Accra —
           delivered to your door or ready for pickup.</p>
        <ol class="steps">
            <li><strong>Order</strong> — add medicines to your cart. Prescription medicines need a photo of your signed prescription.</li>
            <li><strong>Instant check</strong> — vitamins and OTC medicines are approved at once; prescriptions are checked automatically in seconds: the doctor's signature, the directions for each medicine, and whether it suits your symptoms.</li>
            <li><strong>Pay &amp; receive</strong> — choose delivery or pickup and pay securely with Paystack.</li>
        </ol>
    </div>
    <div class="hero-note">
        <h3>Safe by design</h3>
        <p>To protect your health, you can buy at most <?= MAX_QTY_PER_MEDICINE ?> units of any medicine in <?= QTY_LIMIT_WINDOW_DAYS ?> days
           (some medicines have a lower limit). Orders that raise concerns about misuse may be rejected.</p>
    </div>
</section>
<?php endif; ?>

<?php show_messages(); ?>

<div class="home-layout">
    <?php require_once __DIR__ . '/layout/sidebar.php'; ?>

    <section class="product-area">
        <?php if (!empty($recent)): ?>
            <h2>Buy Again</h2>
            <div class="product-grid">
                <?php foreach ($recent as $product) { product_card($product, 'Buy Again'); } ?>
            </div>
        <?php endif; ?>

        <h2><?= e($heading) ?></h2>
        <?php if ($filtered): ?>
            <p><a href="<?= ROOT_PREFIX ?>index.php">&larr; Show featured medicines</a></p>
        <?php endif; ?>

        <div class="product-grid">
            <?php if (empty($products)): ?>
                <p>No medicines found.</p>
            <?php else: ?>
                <?php foreach ($products as $product) { product_card($product); } ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<script src="<?= ROOT_PREFIX ?>js/sidebar.js"></script>
<?php require_once __DIR__ . '/layout/footer.php'; ?>

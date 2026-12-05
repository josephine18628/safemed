<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/layout/product_card.php';

$query = trim((string)filter_input(INPUT_GET, 'user_query', FILTER_UNSAFE_RAW));
$results = [];
if ($query !== '' && strlen($query) <= 100) {
    $results = (new ProductController())->searchProducts($query);
}

require_once __DIR__ . '/layout/header.php';
?>
<h1>Search results</h1>
<?php if ($query === ''): ?>
    <p>Type the name of a medicine, or a word like "pain" or "vitamin", in the search box.</p>
<?php else: ?>
    <p><?= count($results) ?> result(s) for "<strong><?= e($query) ?></strong>"</p>
    <div class="product-grid">
        <?php foreach ($results as $product) { product_card($product); } ?>
    </div>
<?php endif; ?>
<p><a href="../index.php">&larr; Back to all medicines</a></p>
<?php require_once __DIR__ . '/layout/footer.php'; ?>

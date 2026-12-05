<?php
// views/layout/product_card.php — one medicine "card", used on the home, search and product pages.
if (!function_exists('product_card')) {
    function product_card($product, $buttonText = 'Add to Cart') {
        $id = (int)$product['product_id'];
        $type = $product['product_type'];
        ?>
        <div class="product-card">
            <a href="<?= ROOT_PREFIX ?>views/single_product.php?pro_id=<?= $id ?>" class="card-image">
                <?php if (!empty($product['has_image'])): ?>
                    <img src="<?= product_image_url($id) ?>" alt="<?= e($product['product_title']) ?>" loading="lazy">
                <?php else: ?>
                    <div class="no-image" aria-hidden="true">💊</div>
                <?php endif; ?>
            </a>
            <span class="type-badge type-<?= e($type) ?>"><?= e(type_label($type)) ?></span>
            <h3><?= e($product['product_title']) ?></h3>
            <p class="price"><?= money($product['product_price']) ?></p>
            <div class="card-actions">
                <a class="btn btn-small btn-secondary" href="<?= ROOT_PREFIX ?>views/single_product.php?pro_id=<?= $id ?>">Details</a>
                <a class="btn btn-small" href="<?= ROOT_PREFIX ?>actions/add_to_cart_action.php?add_cart=<?= $id ?>"><?= e($buttonText) ?></a>
            </div>
        </div>
        <?php
    }
}

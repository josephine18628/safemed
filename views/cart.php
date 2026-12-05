<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_login(); // only logged-in customers can see the cart

$customer_id = (int)$_SESSION['customer_id'];
$controller = new CartController();
$items = $controller->getCartItems($customer_id);
$total = $controller->cartTotal($customer_id);
$needsPrescription = false;
foreach ($items as $item) {
    if ($item['product_type'] === 'prescription') {
        $needsPrescription = true;
    }
}
require_once __DIR__ . '/layout/header.php';
?>

<h1>Your Cart</h1>
<?php show_messages(); ?>

<?php if (empty($items)): ?>
    <div class="cart-empty">
        <p>Your cart is empty.</p>
        <a class="btn" href="../index.php">Continue Shopping</a>
    </div>
<?php else: ?>
    <?php if ($needsPrescription): ?>
        <p class="notice">📄 Your cart has a prescription-only medicine. You will upload your signed prescription at checkout.</p>
    <?php endif; ?>

    <form id="remove-form" action="../actions/remove_from_cart_action.php" method="POST"><?= csrf_field() ?></form>
    <form id="update-form" action="../actions/update_qty_action.php" method="POST"><?= csrf_field() ?></form>

    <table class="cart-table">
        <thead>
            <tr><th>Remove</th><th>Medicine</th><th>Unit Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <?php
                $pid   = (int)$item['p_id'];
                $qty   = (int)$item['qty'];
                $max   = min((int)$item['product_max_qty'], MAX_QTY_PER_MEDICINE);
                $title = e($item['product_title']);
                ?>
                <tr>
                    <td data-label="Remove">
                        <input type="checkbox" name="remove[]" value="<?= $pid ?>" form="remove-form" aria-label="Select <?= $title ?>">
                    </td>
                    <td data-label="Medicine">
                        <div class="cart-product">
                            <?php if ($item['has_image']): ?>
                                <img src="<?= product_image_url($pid) ?>" alt="<?= $title ?>">
                            <?php else: ?>
                                <div class="no-image" aria-hidden="true">💊</div>
                            <?php endif; ?>
                            <div>
                                <a href="single_product.php?pro_id=<?= $pid ?>"><?= $title ?></a><br>
                                <span class="type-badge type-<?= e($item['product_type']) ?>"><?= e(type_label($item['product_type'])) ?></span>
                            </div>
                        </div>
                    </td>
                    <td data-label="Unit Price"><?= money($item['product_price']) ?></td>
                    <td data-label="Quantity">
                        <div class="qty-control">
                            <button type="button" class="qty-btn" data-step="-1" aria-label="Decrease quantity" <?= $qty <= 1 ? 'disabled' : '' ?>>&minus;</button>
                            <input type="hidden" name="update[]" value="<?= $pid ?>" form="update-form">
                            <input type="number" class="qty-input" name="qty[]" value="<?= $qty ?>" min="1" max="<?= $max ?>" data-max="<?= $max ?>" step="1" form="update-form" aria-label="Quantity of <?= $title ?>">
                            <button type="button" class="qty-btn" data-step="1" aria-label="Increase quantity" <?= $qty >= $max ? 'disabled' : '' ?>>+</button>
                        </div>
                        <small class="meta">max <?= $max ?></small>
                    </td>
                    <td data-label="Subtotal"><?= money($qty * (float)$item['product_price']) ?></td>
                    <td>
                        <button type="submit" class="btn-link" name="remove[]" value="<?= $pid ?>" form="remove-form">Remove</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="cart-total-label">Total (before delivery)</td>
                <td colspan="2" class="cart-total"><?= money($total) ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="cart-actions">
        <button type="submit" form="remove-form" class="btn-secondary">Remove Selected</button>
        <button type="submit" form="update-form" class="btn-secondary">Update Quantity</button>
        <a class="btn btn-secondary" href="../index.php">Continue Shopping</a>
        <a class="btn" href="checkout.php">Checkout</a>
    </div>
    <script src="../js/cart.js"></script>
<?php endif; ?>

<?php require_once __DIR__ . '/layout/footer.php'; ?>

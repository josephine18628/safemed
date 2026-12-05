<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_login();

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$order = $orderId ? (new OrderController())->getCustomerOrder($orderId, (int)$_SESSION['customer_id']) : false;
if (!$order || $order['amt'] === null) {
    redirect('account/my_account.php');
}
require_once __DIR__ . '/layout/header.php';
?>
<section class="checkout-box receipt">
    <h1>✅ Payment successful</h1>
    <p>Thank you, <?= e($order['customer_name']) ?>. Your payment was confirmed by Paystack.</p>
    <p>
        <strong>Invoice #<?= (int)$order['invoice_no'] ?></strong> &middot; Reference <?= e($order['reference']) ?><br>
        Paid on <?= e(date('j M Y, g:i a', strtotime($order['payment_date']))) ?>
    </p>
    <table>
        <thead><tr><th>Medicine</th><th>Qty</th><th>Subtotal</th></tr></thead>
        <tbody>
            <?php foreach ($order['items'] as $item): ?>
                <tr><td><?= e($item['product_title']) ?></td><td><?= (int)$item['qty'] ?></td><td><?= money($item['qty'] * $item['unit_price']) ?></td></tr>
            <?php endforeach; ?>
            <?php if ((float)$order['delivery_fee'] > 0): ?>
                <tr><td colspan="2">Delivery</td><td><?= money($order['delivery_fee']) ?></td></tr>
            <?php endif; ?>
        </tbody>
        <tfoot><tr><td colspan="2" class="cart-total-label">Total paid</td><td class="cart-total"><?= money($order['amt']) ?></td></tr></tfoot>
    </table>
    <p>
        <?php if ($order['fulfilment'] === 'delivery'): ?>
            🚚 Your medicines will be delivered to <strong><?= e($order['delivery_address']) ?></strong>. The rider will call <?= e($order['delivery_phone']) ?>.
        <?php else: ?>
            🏥 Collect your medicines at the SafeMed pharmacy counter. Bring invoice #<?= (int)$order['invoice_no'] ?>.
        <?php endif; ?>
    </p>
    <div class="cart-actions">
        <a class="btn btn-secondary" href="account/order_details.php?order_id=<?= (int)$order['order_id'] ?>">Track this order</a>
        <a class="btn" href="../index.php">Back to shop</a>
    </div>
</section>
<?php require_once __DIR__ . '/layout/footer.php'; ?>

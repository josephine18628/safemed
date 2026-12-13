<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_login();

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$order = $orderId ? (new OrderController())->getCustomerOrder($orderId, (int)$_SESSION['customer_id']) : false;
if (!$order) {
    $_SESSION['error'] = 'Order not found.';
    redirect('my_account.php');
}
// A rejection whose email could not be sent earlier is emailed now
if (($order['order_status'] === 'rejected' || !empty($order['refused_items'])) && empty($order['email_sent'])) {
    resend_rejection_emails((int)$_SESSION['customer_id']);
    $order = (new OrderController())->getCustomerOrder($orderId, (int)$_SESSION['customer_id']);
}
$status = $order['order_status'];
$steps = ['approved' => 'Approved', 'paid' => 'Paid', 'ready' => 'Ready / on the way', 'completed' => 'Completed'];
$stepKeys = array_keys($steps);
$position = array_search($status, $stepKeys, true);

require_once __DIR__ . '/../layout/header.php';
?>
<p><a href="my_account.php">&larr; My orders</a></p>
<h1>Order #<?= (int)$order['invoice_no'] ?></h1>
<?php show_messages(); ?>

<?php if ($position !== false): ?>
    <ol class="progress">
        <?php foreach ($stepKeys as $i => $key): ?>
            <li class="<?= $i < $position ? 'done' : ($i === $position ? 'current' : '') ?>"><?= e($steps[$key]) ?></li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<p><span class="status status-<?= e($status) ?>"><?= e(status_label($status)) ?></span>
   &middot; placed <?= e(date('j M Y, g:i a', strtotime($order['order_date']))) ?></p>

<?php if ($status === 'rejected'): ?>
    <p class="error-message"><strong>SafeMed cannot give you the medicines in this order.</strong>
        <?= $order['review_note'] ? 'Reason: ' . e($order['review_note']) : '' ?>
        <?= !empty($order['email_sent']) ? '<br>This explanation was also emailed to ' . e($order['customer_email']) . '.' : '' ?>
        <br>You were not charged. The items are in your cart, so you can <a href="../cart.php">check out again</a> with a clear photo of a signed prescription.</p>
<?php elseif ($refusedItems = order_refused_items($order)): ?>
    <div class="error-message"><strong>We cannot sell you these medicine(s), so they were left out of this order:</strong>
        <ul>
            <?php foreach ($refusedItems as $r): ?>
                <li><strong><?= e($r['title']) ?></strong> × <?= (int)$r['qty'] ?> — <?= e($r['reason']) ?></li>
            <?php endforeach; ?>
        </ul>
        You will not be charged for them, and they are still in <a href="../cart.php">your cart</a>.
        <?= !empty($order['email_sent']) ? 'This explanation was also emailed to ' . e($order['customer_email']) . '.' : '' ?>
        <br>The medicines below are approved: choose delivery or pickup and pay for them.
    </div>
<?php elseif ($order['review_note'] && $order['review_source'] === 'pharmacist'): ?>
    <p class="notice">Pharmacist note: <?= e($order['review_note']) ?></p>
<?php elseif ($order['review_note']): ?>
    <p class="notice notice-soft">✔ <?= e($order['review_note']) ?></p>
<?php endif; ?>

<section class="checkout-box">
    <h2>Medicines</h2>
    <table>
        <thead><tr><th>Medicine</th><th>Type</th><th>Qty</th><th>Unit price</th><th>Subtotal</th></tr></thead>
        <tbody>
            <?php foreach ($order['items'] as $item): ?>
                <tr>
                    <td><?= e($item['product_title']) ?></td>
                    <td><span class="type-badge type-<?= e($item['product_type']) ?>"><?= e(type_label($item['product_type'])) ?></span></td>
                    <td><?= (int)$item['qty'] ?></td>
                    <td><?= money($item['unit_price']) ?></td>
                    <td><?= money($item['qty'] * $item['unit_price']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ((float)$order['delivery_fee'] > 0): ?>
                <tr><td colspan="4">Delivery</td><td><?= money($order['delivery_fee']) ?></td></tr>
            <?php endif; ?>
        </tbody>
        <tfoot><tr><td colspan="4" class="cart-total-label">Total</td><td class="cart-total"><?= money(order_total($order)) ?></td></tr></tfoot>
    </table>
    <?php if ($order['presc_id']): ?>
        <p>📄 Prescription from <?= e($order['doctor_name']) ?><?= $order['facility'] ? ' (' . e($order['facility']) . ')' : '' ?> —
           <a href="../../actions/show_prescription_action.php?order_id=<?= (int)$order['order_id'] ?>" target="_blank" rel="noopener">view the photo you uploaded</a></p>
    <?php endif; ?>
    <?php if ($order['symptoms']): ?>
        <p class="meta">Your health note: <?= nl2br(e($order['symptoms'])) ?></p>
    <?php endif; ?>
    <?php if (in_array($status, ['paid', 'ready', 'completed'], true)): ?>
        <p><?= $order['fulfilment'] === 'delivery'
                ? '🚚 Delivery to ' . e($order['delivery_address']) . ' (' . e($order['delivery_phone']) . ')'
                : '🏥 Pickup at the SafeMed pharmacy counter' ?></p>
    <?php endif; ?>
</section>

<?php foreach ((new OrderController())->getSameCheckoutOrders((int)$order['order_id']) as $sibling): ?>
    <p class="notice">From the same checkout: <a href="order_details.php?order_id=<?= (int)$sibling['order_id'] ?>">order #<?= (int)$sibling['invoice_no'] ?></a>
        — <?= e(status_label($sibling['order_status'])) ?><?= $sibling['order_status'] === 'approved' ? ' (open it to pay)' : '' ?>.</p>
<?php endforeach; ?>
<?php if ($status === 'pending_review'): ?>
    <div class="checking" data-check-order="<?= (int)$order['order_id'] ?>">
        <span class="spinner" aria-hidden="true"></span>
        <div>
            <strong>Checking your prescription…</strong><br>
            We are reading your prescription and checking the doctor's signature, the directions for each medicine and your symptoms.
            This usually takes under a minute, and this page updates by itself. You only pay once it is approved.
            <p class="meta" data-slow-note hidden><strong>This is taking longer than usual</strong> because the checking service is busy. We keep trying while this page is open.
                You can also leave and come back to <a href="my_account.php">My orders</a> later: the check continues then<?= email_is_configured() ? ', and the result is emailed to you' : '' ?>.</p>
        </div>
    </div>
    <p class="notice" hidden>⏳ Your prescription has been received and is being checked automatically (signature, doctor's directions and your symptoms). This usually takes a few minutes. <a href="order_details.php?order_id=<?= (int)$order['order_id'] ?>">Refresh this page</a> to see the result<?= email_is_configured() ? ', or wait for our email' : '' ?>. You will only pay once it is approved.</p>
<?php endif; ?>

<?php if ($status === 'approved'): ?>
    <form class="checkout-box admin-form" action="../../actions/pay_order_action.php" method="POST" id="pay-form">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
        <h2>How would you like to get your medicines?</h2>
        <label class="choice">
            <input type="radio" name="fulfilment" value="pickup" data-fee="0" checked>
            <span><strong>Pharmacy pickup</strong> — free. Collect at the SafeMed counter.</span>
        </label>
        <label class="choice">
            <input type="radio" name="fulfilment" value="delivery" data-fee="<?= DELIVERY_FEE ?>">
            <span><strong>Home delivery</strong> — <?= money(DELIVERY_FEE) ?> within Accra.</span>
        </label>
        <div id="delivery-fields" hidden>
            <div class="form-group">
                <label for="delivery_address">Delivery address (house number, street, area, landmark / GhanaPost GPS)</label>
                <input type="text" id="delivery_address" name="delivery_address" maxlength="255" value="<?= e($order['delivery_address'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="delivery_phone">Phone number for the rider</label>
                <input type="tel" id="delivery_phone" name="delivery_phone" maxlength="15" value="<?= e($order['delivery_phone'] ?? $order['customer_contact']) ?>">
            </div>
        </div>
        <p class="pay-total">Total to pay: <strong id="pay-total" data-subtotal="<?= (float)$order['subtotal'] ?>"><?= money($order['subtotal']) ?></strong></p>
        <button type="submit">Pay securely with Paystack</button>
        <p class="meta">Test mode — use card 4084 0840 8408 4081, any future expiry date, CVV 408 (or the test mobile money option on the Paystack page).</p>
    </form>
<?php endif; ?>

<?php if (in_array($status, ['pending_review', 'approved'], true)): ?>
    <form action="../../actions/cancel_order_action.php" method="POST" onsubmit="return confirm('Cancel this order?');">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
        <button type="submit" class="btn-link">Cancel this order</button>
    </form>
<?php endif; ?>

<script src="../../js/pay.js"></script>
<script>document.body.setAttribute('data-watching-order', '1');</script>
<script src="../../js/prescription_check.js"></script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>

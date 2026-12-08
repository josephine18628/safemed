<?php
// Pharmacy admin: look at one order — prescription, symptoms, recent buying history — and decide.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_admin();

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$controller = new OrderController();
$order = $orderId ? $controller->getOrderById($orderId) : false;
if (!$order) {
    $_SESSION['error'] = 'Order not found.';
    redirect('orders.php');
}
$status = $order['order_status'];
$needsPrescription = false;
foreach ($order['items'] as $i => $item) {
    if ($item['product_type'] === 'prescription') {
        $needsPrescription = true;
    }
    // Other orders of the same medicine by this customer in the limit window (warning signs of misuse)
    $order['items'][$i]['recent'] = $controller->recentQtyForReview((int)$order['customer_id'], (int)$item['product_id'], $orderId);
}
require_once __DIR__ . '/../layout/header.php';
?>
<p><a href="orders.php">&larr; All orders</a></p>
<h1>Order #<?= (int)$order['invoice_no'] ?></h1>
<?php show_messages(); ?>
<p><span class="status status-<?= e($status) ?>"><?= e(status_label($status)) ?></span>
   &middot; placed <?= e(date('j M Y, g:i a', strtotime($order['order_date']))) ?>
   <?php if ($order['reviewed_at']): ?> &middot; reviewed <?= e(date('j M Y, g:i a', strtotime($order['reviewed_at']))) ?><?php endif; ?></p>

<div class="review-layout">
    <section class="checkout-box">
        <h2>Customer</h2>
        <p><?= e($order['customer_name']) ?><br><?= e($order['customer_email']) ?><br><?= e($order['customer_contact']) ?> &middot; <?= e($order['customer_city']) ?></p>

        <h2>Medicines</h2>
        <table>
            <thead><tr><th>Medicine</th><th>Type</th><th>Qty</th><th>Other orders in last <?= QTY_LIMIT_WINDOW_DAYS ?> days</th><th>Subtotal</th></tr></thead>
            <tbody>
                <?php foreach ($order['items'] as $item): ?>
                    <tr class="<?= $item['recent'] > 0 ? 'row-warning' : '' ?>">
                        <td><?= e($item['product_title']) ?></td>
                        <td><span class="type-badge type-<?= e($item['product_type']) ?>"><?= e(type_label($item['product_type'])) ?></span></td>
                        <td><?= (int)$item['qty'] ?></td>
                        <td><?= $item['recent'] > 0 ? '⚠️ ' . (int)$item['recent'] . ' more' : 'none' ?></td>
                        <td><?= money($item['qty'] * $item['unit_price']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="4" class="cart-total-label">Medicines total</td><td class="cart-total"><?= money($order['subtotal']) ?></td></tr></tfoot>
        </table>

        <h2>Customer's health note</h2>
        <p><?= $order['symptoms'] ? nl2br(e($order['symptoms'])) : '<span class="meta">None given.</span>' ?></p>

        <?php if (in_array($status, ['paid', 'ready', 'completed'], true)): ?>
            <h2>Payment &amp; fulfilment</h2>
            <p>Paid <?= money($order['amt']) ?> on <?= e(date('j M Y, g:i a', strtotime($order['payment_date']))) ?> (ref <?= e($order['reference']) ?>)<br>
               <?= $order['fulfilment'] === 'delivery'
                    ? '🚚 Deliver to: ' . e($order['delivery_address']) . ' — call ' . e($order['delivery_phone'])
                    : '🏥 Customer will pick up at the counter' ?></p>
        <?php endif; ?>
    </section>

    <section class="checkout-box">
        <?php $scan = $order['ai_report'] ? json_decode($order['ai_report'], true) : null; ?>
        <h2>How it was decided</h2>
        <p><?= $order['review_source'] === 'system' ? '🤖 Decided automatically' : ($order['review_source'] === 'pharmacist' ? '👩‍⚕️ Decided by a pharmacist' : '⏳ Waiting for a pharmacist') ?>
           <?= $order['review_note'] ? '<br>' . e($order['review_note']) : '' ?>
           <?= $order['order_status'] === 'rejected' ? '<br>' . (!empty($order['email_sent']) ? '📧 Rejection email sent to the customer.' : '⚠️ Rejection email was not sent yet.') : '' ?></p>
        <?php if ($refusedItems = order_refused_items($order)): ?>
            <p><strong>Left out of this order (not sold):</strong></p>
            <ul>
                <?php foreach ($refusedItems as $r): ?>
                    <li><?= e($r['title']) ?> × <?= (int)$r['qty'] ?> — <?= e($r['reason']) ?></li>
                <?php endforeach; ?>
            </ul>
            <p><?= !empty($order['email_sent']) ? '📧 Explanation emailed to the customer.' : '⚠️ Explanation email not sent yet (it is retried automatically).' ?></p>
        <?php endif; ?>
        <?php if (is_array($scan)): ?>
            <table>
                <tbody>
                    <tr><td>Is a prescription</td><td><?= !empty($scan['is_prescription']) ? 'Yes' : 'No' ?></td></tr>
                    <tr><td>Readable</td><td><?= !empty($scan['readable']) ? 'Yes' : 'No' ?></td></tr>
                    <tr><td>Signed by prescriber</td><td><?= !empty($scan['is_signed']) ? 'Yes' : 'No' ?></td></tr>
                    <tr><td>Prescriber</td><td><?= e($scan['prescriber_name'] ?? '—') ?></td></tr>
                    <tr><td>Date</td><td><?= e($scan['date'] ?? '—') ?></td></tr>
                    <tr><td>Medicines on it</td><td><?= e(implode(', ', array_filter((array)($scan['medicines_on_prescription'] ?? []), 'is_string')) ?: '—') ?></td></tr>
                    <tr><td>Confidence</td><td><?= e($scan['confidence'] ?? '—') ?></td></tr>
                    <tr><td>Notes</td><td><?= e($scan['notes'] ?? '—') ?></td></tr>
                </tbody>
            </table>
        <?php endif; ?>

        <h2>Prescription</h2>
        <?php if ($order['presc_id']): ?>
            <p>Doctor: <strong><?= e($order['doctor_name']) ?></strong><?= $order['facility'] ? '<br>Facility: ' . e($order['facility']) : '' ?></p>
            <a href="../../actions/show_prescription_action.php?order_id=<?= (int)$order['order_id'] ?>" target="_blank" rel="noopener">
                <img class="prescription-image" src="../../actions/show_prescription_action.php?order_id=<?= (int)$order['order_id'] ?>" alt="Uploaded prescription">
            </a>
            <p class="meta">Click the picture to open it full size. Check the signature, date, patient name, medicine and dose.</p>
        <?php elseif ($needsPrescription): ?>
            <p class="error-message">This order has a prescription-only medicine but no prescription. Reject it.</p>
        <?php else: ?>
            <p class="meta">Not needed — no prescription-only medicine in this order.</p>
        <?php endif; ?>

        <?php if ($status === 'pending_review'): ?>
            <h2>Decision</h2>
            <form action="../../actions/review_order_action.php" method="POST" class="admin-form" id="review-form">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                <div class="form-group">
                    <label for="review_note">Note to the customer (required when rejecting)</label>
                    <textarea id="review_note" name="review_note" rows="3" maxlength="500" placeholder="e.g. Prescription is unreadable — please upload a clearer photo."></textarea>
                </div>
                <div class="cart-actions">
                    <button type="submit" name="decision" value="approve">✔ Approve</button>
                    <button type="submit" name="decision" value="reject" class="btn-danger">✖ Reject</button>
                </div>
            </form>
        <?php elseif ($order['review_note']): ?>
            <p>Review note: <?= e($order['review_note']) ?></p>
        <?php endif; ?>

        <?php if (in_array($status, ['paid', 'ready'], true)): ?>
            <h2>Dispensing</h2>
            <form action="../../actions/update_order_status_action.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                <input type="hidden" name="from" value="<?= e($status) ?>">
                <button type="submit"><?= $status === 'paid'
                    ? ($order['fulfilment'] === 'delivery' ? 'Dispensed — mark out for delivery' : 'Dispensed — mark ready for pickup')
                    : 'Mark completed (customer received it)' ?></button>
            </form>
        <?php endif; ?>
    </section>
</div>
<script src="../../js/review.js"></script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>

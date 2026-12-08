<?php
// Pharmacy admin: every order, grouped by status. "Paid — to dispense" is the main work queue;
// "Needs pharmacist check" only holds prescriptions the automatic check was unsure about.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_admin();
resend_rejection_emails();   // catch up on any rejection email that failed earlier

$tabs = ['paid' => 'Paid — to dispense', 'pending_review' => 'Older orders awaiting check', 'approved' => 'Approved (unpaid)',
         'ready' => 'Ready / out for delivery', 'completed' => 'Completed', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', '' => 'All'];
$status = $_GET['status'] ?? 'paid';
if (!array_key_exists($status, $tabs)) {
    $status = 'paid';
}
$controller = new OrderController();
$orders = $controller->getOrdersByStatus($status);
$counts = $controller->countByStatus();
require_once __DIR__ . '/../layout/header.php';
?>
<h1>Orders</h1>
<?php show_messages(); ?>
<?php $aiStatus = ai_status_read(); ?>
<section class="checkout-box">
    <h2>Automatic prescription check</h2>
    <?php if (ANTHROPIC_API_KEY === ''): ?>
        <p class="error-message"><strong>Switched off:</strong> add ANTHROPIC_API_KEY in Render → Environment, then redeploy. Until then, customers cannot order prescription-only medicines.</p>
    <?php elseif ($aiStatus === null): ?>
        <p>Not used yet. Press the button to test it.</p>
    <?php elseif ($aiStatus['ok']): ?>
        <p class="success-message">✅ <?= e($aiStatus['message']) ?> Last checked <?= e(date('j M, g:i a', strtotime($aiStatus['time']))) ?>.</p>
    <?php else: ?>
        <p class="error-message">❌ Last attempt failed (<?= e(date('j M, g:i a', strtotime($aiStatus['time']))) ?>): <?= e($aiStatus['message']) ?></p>
    <?php endif; ?>
    <form action="../../actions/test_ai_action.php" method="POST" style="display:inline-block">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-small">Test the prescription check</button>
    </form>
    <form action="../../actions/test_email_action.php" method="POST" style="display:inline-block">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-small btn-outline">Send a test email</button>
    </form>
</section>
<?php if (BREVO_API_KEY === '' || MAIL_FROM_EMAIL === ''): ?>
    <p class="error-message"><strong>Rejection emails are switched off.</strong> Add BREVO_API_KEY and MAIL_FROM_EMAIL (a sender verified in Brevo) in Render → Environment, then redeploy. Rejections are emailed automatically as soon as this is set.</p>
<?php endif; ?>

<nav class="tabs">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="<?= $key === $status ? 'active' : '' ?>" href="orders.php?status=<?= e($key) ?>">
            <?= e($label) ?><?= $key !== '' && !empty($counts[$key]) ? ' (' . (int)$counts[$key] . ')' : '' ?>
        </a>
    <?php endforeach; ?>
</nav>

<table>
    <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Prescription</th><th>Decided by</th><th>Total</th><th>Status</th><th></th></tr></thead>
    <tbody>
        <?php if (empty($orders)): ?>
            <tr><td colspan="8">No orders here.</td></tr>
        <?php endif; ?>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td>#<?= (int)$order['invoice_no'] ?></td>
                <td><?= e(date('j M Y, g:i a', strtotime($order['order_date']))) ?></td>
                <td><?= e($order['customer_name']) ?></td>
                <td><?= $order['has_prescription'] ? '📄 Yes' : '—' ?></td>
                <td><?= $order['review_source'] === 'system' ? 'Automatic' : ($order['review_source'] === 'pharmacist' ? 'Pharmacist' : '—') ?></td>
                <td><?= money((float)$order['subtotal'] + (float)$order['delivery_fee']) ?></td>
                <td><span class="status status-<?= e($order['order_status']) ?>"><?= e(status_label($order['order_status'])) ?></span></td>
                <td><a class="btn btn-small" href="order_review.php?order_id=<?= (int)$order['order_id'] ?>"><?= $order['order_status'] === 'pending_review' ? 'Review' : 'Open' ?></a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>

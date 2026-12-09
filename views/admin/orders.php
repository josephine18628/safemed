<?php
// Pharmacy admin: every order, grouped by status. "Paid — to dispense" is the main work queue;
// "Needs pharmacist check" only holds prescriptions the automatic check was unsure about.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_admin();
resend_rejection_emails();   // catch up on any rejection email that failed earlier

$tabs = ['paid' => 'Paid — to dispense', 'pending_review' => 'Checking prescription', 'approved' => 'Approved (unpaid)',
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
    <?php $waiting = count((new OrderController())->getPendingOrderIds(500)); ?>
    <?php if ($waiting > 0): ?>
        <p class="notice">⏳ <?= $waiting ?> order(s) are waiting for the automatic check. They are checked automatically while this page is open; if this number does not go down, the message below says why.</p>
    <?php endif; ?>
    <?php if (!ai_is_configured()): ?>
        <p class="error-message"><strong>Switched off:</strong> add GEMINI_API_KEY (Google AI Studio) or ANTHROPIC_API_KEY in Render → Environment, then redeploy. Until then, prescription orders wait in "Checking your prescription".</p>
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
<?php $emailStatus = email_status_read(); ?>
<?php if (!email_is_configured()): ?>
    <p class="error-message"><strong>Customer emails are switched off.</strong> Set up the free Gmail relay (tools/gmail_relay.gs, see README) and add GOOGLE_SCRIPT_URL and GOOGLE_SCRIPT_SECRET in Render → Environment, then redeploy. Emails that could not be sent are sent automatically once this is set.</p>
<?php elseif ($emailStatus !== null && !$emailStatus['ok']): ?>
    <p class="error-message">❌ Last email failed (<?= e(date('j M, g:i a', strtotime($emailStatus['time']))) ?>): <?= e($emailStatus['message']) ?></p>
<?php elseif ($emailStatus !== null): ?>
    <p class="success-message">✅ Emails: <?= e($emailStatus['message']) ?>
        <?php $delivery = mailjet_delivery_status($emailStatus['message_id'] ?? null); ?>
        <?= $delivery ? '<br>' . e($delivery) : '' ?></p>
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
<?php require_once __DIR__ . '/../../classes/EmailLogClass.php'; $recentEmails = (new EmailLogClass())->latest(10); ?>
<section class="checkout-box">
    <h2>Recent emails</h2>
    <?php if (empty($recentEmails)): ?>
        <p>No emails have been sent yet.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>When</th><th>To</th><th>Subject</th><th>Result</th></tr></thead>
            <tbody>
            <?php foreach ($recentEmails as $m): ?>
                <tr>
                    <td><?= e(date('j M, g:i a', strtotime($m['sent_at']))) ?></td>
                    <td><?= e($m['to_email']) ?></td>
                    <td><?= e($m['subject']) ?></td>
                    <td><?= $m['ok'] ? '✅ sent' : '❌ ' . e($m['detail']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="meta">"Sent" means it left the site. With the Gmail relay, every sent email also appears in the <strong>Sent</strong> folder of the Gmail account that owns the script.</p>
    <?php endif; ?>
</section>
<?php foreach ((new OrderController())->getPendingOrderIds(20) as $waitingId): ?>
    <span hidden data-check-order="<?= (int)$waitingId ?>"></span>
<?php endforeach; ?>
<script src="../../js/prescription_check.js"></script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>

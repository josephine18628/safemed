<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../core/helpers.php';
require_login();

// Finish any order still waiting from the old pharmacist step
foreach ((new OrderController())->getOrdersByCustomer((int)$_SESSION['customer_id']) as $o) {
    if ($o['order_status'] === 'pending_review') {
        recheck_pending_order((int)$o['order_id']);
    }
}
// Send any rejection email that could not be sent earlier
resend_rejection_emails((int)$_SESSION['customer_id']);
$customer = (new CustomerController())->getCustomerById((int)$_SESSION['customer_id']);
$orders = (new OrderController())->getOrdersByCustomer((int)$_SESSION['customer_id']);
require_once __DIR__ . '/../layout/header.php';
?>
<h1>My account</h1>
<?php show_messages(); ?>

<section class="checkout-box">
    <h2>My details</h2>
    <p><?= e($customer['customer_name']) ?> &middot; <?= e($customer['customer_email']) ?> &middot; <?= e($customer['customer_contact']) ?><br>
       <?= e($customer['customer_city']) ?>, <?= e($customer['customer_country']) ?></p>
    <a class="btn btn-small btn-secondary" href="edit_account.php">Edit details</a>
    <a class="btn btn-small btn-secondary" href="change_pass.php">Change password</a>
</section>

<section class="checkout-box">
    <h2>My orders</h2>
    <?php if (empty($orders)): ?>
        <p>No orders yet. <a href="../../index.php">Start shopping</a></p>
    <?php else: ?>
        <table>
            <thead><tr><th>Invoice</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?= (int)$order['invoice_no'] ?></td>
                        <td><?= e(date('j M Y', strtotime($order['order_date']))) ?></td>
                        <td><?= (int)$order['item_count'] ?></td>
                        <td><?= money((float)$order['subtotal'] + (float)$order['delivery_fee']) ?></td>
                        <td><span class="status status-<?= e($order['order_status']) ?>"><?= e(status_label($order['order_status'])) ?></span></td>
                        <td>
                            <a href="order_details.php?order_id=<?= (int)$order['order_id'] ?>">
                                <?= $order['order_status'] === 'approved' ? '<strong>Pay now</strong>' : 'View' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>

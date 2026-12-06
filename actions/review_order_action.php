<?php
// Pharmacist decision on an order: approve or reject (with a reason).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_admin();

$order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$back = '../views/admin/order_review.php?order_id=' . (int)$order_id;
check_csrf($back);

$decision = $_POST['decision'] ?? '';
$note = trim(strip_tags($_POST['review_note'] ?? ''));

if (!$order_id || !in_array($decision, ['approve', 'reject'], true)) {
    $_SESSION['error'] = 'Choose approve or reject.';
    redirect($back);
}
if (strlen($note) > 500) {
    $_SESSION['error'] = 'The note must be 500 characters or less.';
    redirect($back);
}
// A rejection must say why, so the customer understands (e.g. "prescription unreadable")
if ($decision === 'reject' && strlen($note) < 5) {
    $_SESSION['error'] = 'Give the customer a reason when rejecting an order.';
    redirect($back);
}

$controller = new OrderController();
$ok = $controller->reviewOrder($order_id, (int)$_SESSION['customer_id'], $decision, $note === '' ? null : $note);
if ($ok && $decision === 'reject') {
    // Email the customer the pharmacist's reason
    $emailed = send_rejection_email($controller->getOrderById($order_id), [$note]);
    if ($emailed) {
        $controller->markEmailSent($order_id);
    }
    $_SESSION['success'] = 'Order rejected.' . ($emailed ? ' The customer was emailed the reason.' : ' (Email could not be sent — check the Brevo settings.)');
} elseif ($ok) {
    $_SESSION['success'] = 'Order approved. The customer can now choose delivery or pickup and pay.';
} else {
    $_SESSION['error'] = 'This order was already reviewed.';
}
redirect($back);

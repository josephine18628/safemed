<?php
// Pharmacy admin moves a PAID order forward: paid -> ready -> completed.
// Medicines are only dispensed after approval AND payment, so nothing earlier can be moved here.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_admin();

$order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$back = '../views/admin/order_review.php?order_id=' . (int)$order_id;
check_csrf($back);

$steps = ['paid' => 'ready', 'ready' => 'completed'];
$from = $_POST['from'] ?? '';
if (!$order_id || !isset($steps[$from])) {
    $_SESSION['error'] = 'Invalid status change.';
    redirect($back);
}

$ok = (new OrderController())->changeStatus($order_id, $from, $steps[$from]);
$_SESSION[$ok ? 'success' : 'error'] = $ok ? 'Order marked as ' . $steps[$from] . '.' : 'The order status had already changed.';
redirect($back);

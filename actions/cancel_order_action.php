<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_login();
check_csrf('../views/account/my_account.php');

$order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
// Only the owner can cancel, and only before paying (pending_review or approved)
$ok = $order_id && (new OrderController())->cancelOrder($order_id, (int)$_SESSION['customer_id']);

$_SESSION[$ok ? 'success' : 'error'] = $ok ? 'Order cancelled.' : 'This order can no longer be cancelled.';
redirect('../views/account/order_details.php?order_id=' . (int)$order_id);

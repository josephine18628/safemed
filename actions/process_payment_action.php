<?php
/*
 * AI Contribution: 21%
 * Independent Contribution: 79%
 *
 * I, Josephine Allan, did 79% of the work and I used Claude for 21% of the work.
 *
 * AI-assisted sections:
 * - Mostly helping to ensure that users could receive emails when an order was not approved.
 * - Suggestions on the right tools to help my web application.
 *
 * Independently developed:
 * - Code and the structure of the code files taken from my previous labs.
 * - Building and integrating the rest of the web application.
 */
// Paystack sends the customer back here after paying: ?reference=...
// We NEVER trust the browser: we ask Paystack directly (with the secret key) whether
// the payment really succeeded, for the right amount, in cedis, before marking the order paid.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_login();

function payment_failed($message) {
    $_SESSION['error'] = $message;
    redirect('../views/payment_failed.php');
}

$reference = $_GET['reference'] ?? ($_GET['trxref'] ?? '');
if (!is_string($reference) || !preg_match('/^[A-Za-z0-9._=-]{1,100}$/', $reference)) {
    payment_failed('Invalid payment reference.');
}

$customer_id = (int)$_SESSION['customer_id'];
$controller = new OrderController();
$order = $controller->getOrderByRef($reference);
if (!$order || (int)$order['customer_id'] !== $customer_id) {
    payment_failed('We could not find the order for this payment. Reference: ' . $reference);
}

// Refreshing this page after success should not fail
if (in_array($order['order_status'], ['paid', 'ready', 'completed'], true)) {
    redirect('../views/payment_success.php?order_id=' . (int)$order['order_id']);
}
if ($order['order_status'] !== 'approved') {
    payment_failed('This order is not waiting for payment. Reference: ' . $reference);
}

// Ask Paystack about the transaction
$result = paystack_request('GET', '/transaction/verify/' . rawurlencode($reference));
if ($result === null) {
    payment_failed('Could not reach Paystack to confirm your payment. Reference: ' . $reference . '. Contact the pharmacy if you were charged.');
}

$total = order_total($order);
$data  = $result['data'] ?? [];
$checks = [
    'api ok'    => ($result['status'] ?? false) === true,
    'paid'      => ($data['status'] ?? '') === 'success',
    'reference' => ($data['reference'] ?? '') === $reference,
    'amount'    => (int)($data['amount'] ?? 0) === (int)round($total * 100),
    'currency'  => ($data['currency'] ?? '') === CURRENCY,
];
if (in_array(false, $checks, true)) {
    error_log('Payment verification failed for ' . $reference . ': ' . json_encode($checks) . ' ' . json_encode($result));
    payment_failed('Your payment was not completed or could not be verified. Reference: ' . $reference);
}

if (!$controller->markPaid((int)$order['order_id'], $customer_id, $total, $reference)) {
    payment_failed('Payment received, but saving it failed. Please contact the pharmacy with reference ' . $reference . '.');
}

redirect('../views/payment_success.php?order_id=' . (int)$order['order_id']);

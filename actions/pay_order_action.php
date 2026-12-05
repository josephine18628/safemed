<?php
// After approval: the customer picks DELIVERY or PICKUP, then is sent to Paystack to pay.
// The amount is worked out here on the server (never taken from the browser).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_login();

$order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$back = '../views/account/order_details.php?order_id=' . (int)$order_id;
check_csrf($back);

function pay_error($message, $back) {
    $_SESSION['error'] = $message;
    redirect($back);
}

$customer_id = (int)$_SESSION['customer_id'];
$controller = new OrderController();
$order = $order_id ? $controller->getCustomerOrder($order_id, $customer_id) : false;
if (!$order) {
    pay_error('Order not found.', '../views/account/my_account.php');
}
if ($order['order_status'] !== 'approved') {
    pay_error('Only orders approved by the pharmacist can be paid for.', $back);
}

// 1. Delivery or pickup?
$method  = $_POST['fulfilment'] ?? '';
$address = trim(strip_tags($_POST['delivery_address'] ?? ''));
$phone   = preg_replace('/[\s\-]/', '', trim(strip_tags($_POST['delivery_phone'] ?? '')));
if (!in_array($method, ['delivery', 'pickup'], true)) {
    pay_error('Choose home delivery or pharmacy pickup.', $back);
}
if ($method === 'delivery') {
    if (strlen($address) < 5 || strlen($address) > 255) {
        pay_error('Enter your delivery address (5 to 255 characters).', $back);
    }
    if (!preg_match('/^\+?[0-9]{9,15}$/', $phone)) {
        pay_error('Enter a phone number the rider can call.', $back);
    }
    $fee = DELIVERY_FEE;
} else {
    $address = null;
    $phone = null;
    $fee = 0.0;
}

// 2. A new unique reference for this payment attempt
$reference = 'SM' . $order_id . '-' . bin2hex(random_bytes(6));
if (!$controller->setFulfilment($order_id, $customer_id, $method, $address, $phone, $fee, $reference)) {
    pay_error('Could not save your choice. Try again.', $back);
}
$order = $controller->getOrderById($order_id);
$total = order_total($order);

// 3. Ask Paystack for a checkout page (amount in pesewas: GH₵ 1.00 = 100 pesewas)
$response = paystack_request('POST', '/transaction/initialize', [
    'email'        => $order['customer_email'],
    'amount'       => (int)round($total * 100),
    'currency'     => CURRENCY,
    'reference'    => $reference,
    'callback_url' => base_url() . 'actions/process_payment_action.php',
    'metadata'     => ['order_id' => $order_id, 'invoice_no' => $order['invoice_no'], 'fulfilment' => $method],
]);

if (!$response || ($response['status'] ?? false) !== true || empty($response['data']['authorization_url'])) {
    error_log('Paystack initialize failed for order ' . $order_id . ': ' . json_encode($response));
    pay_error('Could not start the payment with Paystack. ' . ($response['message'] ?? 'Please try again.'), $back);
}

// 4. Send the customer to Paystack's secure page. Paystack sends them back to process_payment_action.php
redirect($response['data']['authorization_url']);

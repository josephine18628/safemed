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
// Checkout step: turns the cart into an order and decides on it AUTOMATICALLY.
//   Only multivitamins / OTC medicines -> approved at once, the customer goes straight to payment.
//   Prescription medicine -> the uploaded prescription photo is scanned, medicine by medicine.
//       Medicines that pass are sold. Medicines that fail (not signed, not on the prescription,
//       unreadable, or the check is down) are left out and stay in the cart; the customer still pays
//       for everything else and is emailed the reason for each medicine left out.
//       Nothing at all is sold only when no medicine passes, or the prescription looks forged.
//   No order ever waits for a pharmacist.
// No money is taken here — payment always comes after approval.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_login();
check_csrf('../views/checkout.php');

function checkout_error($message) {
    $_SESSION['error'] = $message;
    redirect('../views/checkout.php');
}

$customer_id = (int)$_SESSION['customer_id'];
$cart = new CartController();

if (empty($cart->getCartItems($customer_id))) {
    $_SESSION['error'] = 'Your cart is empty.';
    redirect('../views/cart.php');
}

// 1. Safety rule again, right before ordering (quantities may have changed since the cart page)
$problems = $cart->cartProblems($customer_id);
if (!empty($problems)) {
    $_SESSION['error'] = implode(' ', $problems);
    redirect('../views/cart.php');
}

// 2. Symptoms / health information (optional, helps the pharmacist review OTC medicines)
$symptoms = trim(strip_tags($_POST['symptoms'] ?? ''));
if (strlen($symptoms) > 1000) {
    checkout_error('Please keep the symptoms note under 1000 characters.');
}
$_SESSION['old_checkout'] = ['symptoms' => $symptoms];

// Symptoms are required with prescription medicine: the prescription is checked against them
if ($cart->cartHasPrescription($customer_id) && strlen($symptoms) < 10) {
    checkout_error('Please describe your symptoms (at least a few words). We check your prescription against them.');
}

// 3. The customer must confirm that what they told us is true
if (($_POST['confirm_truth'] ?? '') !== '1') {
    checkout_error('Please tick the box to confirm your information is true.');
}

// 4. Prescription-only medicine in the cart? Then a signed prescription image is REQUIRED.
$prescription = null;
if ($cart->cartHasPrescription($customer_id)) {
    $doctor   = trim(strip_tags($_POST['doctor_name'] ?? ''));
    $facility = trim(strip_tags($_POST['facility'] ?? ''));
    if (strlen($doctor) < 3 || strlen($doctor) > 100) {
        checkout_error('Enter the name of the doctor who signed your prescription.');
    }
    if (strlen($facility) > 150) {
        checkout_error('Hospital / clinic name must be 150 characters or less.');
    }
    $image = read_uploaded_image('prescription_image');
    if ($image === null) {
        checkout_error('Your cart has a prescription-only medicine. Upload a photo of your signed prescription.');
    }
    if (isset($image['error'])) {
        checkout_error($image['error']);
    }
    $prescription = ['doctor' => $doctor, 'facility' => $facility, 'data' => $image['data'], 'mime' => $image['mime']];
}

// 5. Split the cart
//    No prescription medicine -> approved at once.
//    Prescription medicine -> it goes into its own order, "Checking your prescription". The
//    customer lands on that order's page straight away and the page runs the automatic check
//    in the background (actions/check_prescription_action.php), so nobody waits on a frozen
//    form. Multivitamins / OTC medicines in the same cart are approved at once in a second order.
$cartItems = $cart->getCartItems($customer_id);
$refused = [];
if ($prescription === null) {
    $decision = ['status' => 'approved', 'note' => 'Approved automatically: multivitamins / over-the-counter medicines within the safety limit.', 'source' => 'system', 'report' => null];
} else {
    $rxIds = [];
    $otherIds = [];
    foreach ($cartItems as $item) {
        if ($item['product_type'] === 'prescription') {
            $rxIds[] = (int)$item['p_id'];
        } else {
            $otherIds[] = (int)$item['p_id'];
        }
    }
    $controller = new OrderController();
    $otcOrderId = null;
    if (!empty($otherIds)) {
        $otcOrderId = $controller->placeOrder($customer_id, $symptoms, null, [
            'status' => 'approved', 'note' => 'Approved automatically: multivitamins / over-the-counter medicines within the safety limit.',
            'source' => 'system', 'report' => null, 'product_ids' => $otherIds]);
    }
    $pendingId = $controller->placeOrder($customer_id, $symptoms, $prescription, [
        'status' => 'pending_review', 'note' => null, 'source' => null, 'report' => null, 'product_ids' => $rxIds]);
    if (!$pendingId) {
        checkout_error('Your order could not be placed. Please try again.');
    }
    unset($_SESSION['old_checkout']);
    if ($otcOrderId) {
        send_approval_email($controller->getOrderById($otcOrderId));
        $_SESSION['success'] = 'Your multivitamins / over-the-counter medicines are in a separate order, #'
            . (int)$controller->getOrderById($otcOrderId)['invoice_no'] . ', which is approved and ready to pay (see My orders).';
    }
    redirect('../views/account/order_details.php?order_id=' . (int)$pendingId);
}

// 6. Save the order
$controller = new OrderController();
$order_id = $controller->placeOrder($customer_id, $symptoms, $prescription, $decision);
if (!$order_id) {
    checkout_error('Your order could not be placed. Please try again.');
}
unset($_SESSION['old_checkout']);

// 7. Tell the customer (on screen and by email)
$emailed = send_approval_email($controller->getOrderById($order_id));
$_SESSION['success'] = 'Order approved. Choose delivery or pickup below and pay.'
    . ($emailed ? ' A confirmation has been emailed to ' . $_SESSION['customer_email'] . '.' : '');
redirect('../views/account/order_details.php?order_id=' . (int)$order_id);

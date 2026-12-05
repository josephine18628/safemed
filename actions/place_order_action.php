<?php
// Checkout step: turns the cart into an order that WAITS FOR THE PHARMACIST.
// No money is taken yet — the customer pays only after the order is approved.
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

// 5. Create the order (status: pending_review) and empty the cart
$order_id = (new OrderController())->placeOrder($customer_id, $symptoms, $prescription);
if (!$order_id) {
    checkout_error('Your order could not be placed. Please try again.');
}

unset($_SESSION['old_checkout']);
$_SESSION['success'] = 'Order sent to the pharmacist for review. You will be able to choose delivery or pickup and pay once it is approved.';
redirect('../views/account/order_details.php?order_id=' . (int)$order_id);

<?php
// Checkout step: turns the cart into an order and decides on it AUTOMATICALLY.
//   Only multivitamins / OTC medicines -> approved at once, the customer goes straight to payment.
//   Prescription medicine -> the uploaded prescription photo is scanned:
//       signed + lists the medicines -> approved;  not signed / wrong / unreadable -> rejected + email;
//       blurry / unsure scan -> rejected with a request for a clearer photo;
//       AI service unreachable -> no order is made, the cart is kept and the customer tries again.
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

// 5. Decide automatically
if ($prescription === null) {
    $decision = ['status' => 'approved', 'note' => 'Approved automatically: multivitamins / over-the-counter medicines within the safety limit.', 'source' => 'system', 'report' => null];
    $scan = null;
} else {
    $rxNames = [];
    foreach ($cart->getCartItems($customer_id) as $item) {
        if ($item['product_type'] === 'prescription') {
            $rxNames[] = $item['product_title'];
        }
    }
    $scan = scan_prescription($prescription['data'], $prescription['mime'], $rxNames, $prescription['doctor']);
    if ($scan['decision'] === 'approve') {
        $decision = ['status' => 'approved', 'note' => 'Prescription checked automatically: signed and lists the prescribed medicines.', 'source' => 'system', 'report' => $scan['report']];
    } elseif ($scan['decision'] === 'reject') {
        $decision = ['status' => 'rejected', 'note' => implode(' ', $scan['reasons']), 'source' => 'system', 'report' => $scan['report']];
    } else {
        // The check itself could not run. Nothing is saved and nothing is charged.
        error_log('Prescription check unavailable: ' . implode(' ', $scan['reasons']));
        checkout_error('We could not check your prescription just now. Nothing has been charged and your cart is saved. Please press "Place order" again in a minute.');
    }
}

// 6. Save the order
$controller = new OrderController();
$order_id = $controller->placeOrder($customer_id, $symptoms, $prescription, $decision);
if (!$order_id) {
    checkout_error('Your order could not be placed. Please try again.');
}
unset($_SESSION['old_checkout']);

// 7. Tell the customer
if ($decision['status'] === 'approved') {
    $_SESSION['success'] = $prescription === null
        ? 'Order approved. Choose delivery or pickup below and pay.'
        : 'Your prescription was verified and your order is approved. Choose delivery or pickup below and pay.';
} elseif ($decision['status'] === 'rejected') {
    $emailed = send_rejection_email($controller->getOrderById($order_id), $scan['reasons']);
    if ($emailed) {
        $controller->markEmailSent($order_id);
    }
    $_SESSION['error'] = 'We cannot give you this medicine: ' . implode(' ', $scan['reasons'])
        . ($emailed ? ' We have also sent this explanation to ' . $_SESSION['customer_email'] . '.' : '')
        . ' Your cart has been kept so you can try again.';
}
redirect('../views/account/order_details.php?order_id=' . (int)$order_id);

<?php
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

// 5. Decide automatically
$cartItems = $cart->getCartItems($customer_id);
$scan = null;
$refused = [];          // medicines left out: [['product_id','title','qty','reason'], ...]
if ($prescription === null) {
    $decision = ['status' => 'approved', 'note' => 'Approved automatically: multivitamins / over-the-counter medicines within the safety limit.', 'source' => 'system', 'report' => null];
} else {
    $rxItems = [];
    $otherIds = [];
    foreach ($cartItems as $item) {
        if ($item['product_type'] === 'prescription') {
            $rxItems[] = $item;
        } else {
            $otherIds[] = (int)$item['p_id'];
        }
    }
    $scan = scan_prescription($prescription['data'], $prescription['mime'], array_column($rxItems, 'product_title'), $prescription['doctor'], $symptoms);

    if ($scan['decision'] === 'unavailable') {
        // The check could not finish right now (AI service busy or not reachable). It is NOT
        // a refusal: the prescription medicines go into their own order, "Checking your
        // prescription", which the site keeps re-checking automatically (see
        // recheck_due_pending_orders). The customer is emailed the result when it is done.
        // Everything else in the cart is approved now, in a separate order, and can be paid for.
        error_log('Prescription check could not finish yet (will retry): ' . implode(' ', $scan['reasons']));
        $controller = new OrderController();
        $paidNowId = null;
        if (!empty($otherIds)) {
            $paidNowId = $controller->placeOrder($customer_id, $symptoms, null, [
                'status' => 'approved', 'note' => 'Approved automatically: multivitamins / over-the-counter medicines within the safety limit.',
                'source' => 'system', 'report' => null, 'product_ids' => $otherIds]);
        }
        $pendingId = $controller->placeOrder($customer_id, $symptoms, $prescription, [
            'status' => 'pending_review', 'note' => null, 'source' => null, 'report' => null,
            'product_ids' => array_map('intval', array_column($rxItems, 'p_id'))]);
        if (!$pendingId) {
            checkout_error('Your order could not be placed. Please try again.');
        }
        unset($_SESSION['old_checkout']);
        $emailNote = email_is_configured() ? ' We will email the result to ' . $_SESSION['customer_email'] . '.' : '';
        $names = implode(', ', array_column($rxItems, 'product_title'));
        if ($paidNowId) {
            $_SESSION['success'] = 'Your multivitamins / over-the-counter medicines are approved: choose delivery or pickup below and pay. '
                . 'Your prescription for ' . $names . ' is being checked automatically in order #' . (int)$controller->getOrderById($pendingId)['invoice_no']
                . ' (see My account).' . $emailNote;
            redirect('../views/account/order_details.php?order_id=' . (int)$paidNowId);
        }
        $_SESSION['success'] = 'Thank you. Your prescription has been received and is being checked automatically. '
            . 'This usually takes a few minutes; this page shows the result as soon as it is ready.' . $emailNote;
        redirect('../views/account/order_details.php?order_id=' . (int)$pendingId);
    }
    foreach ($scan['refused'] as $i => $reason) {
        $refused[] = ['product_id' => (int)$rxItems[$i]['p_id'], 'title' => $rxItems[$i]['product_title'], 'qty' => (int)$rxItems[$i]['qty'], 'reason' => $reason];
    }
    $sellIds = $otherIds;
    foreach ($scan['approved'] as $i) {
        $sellIds[] = (int)$rxItems[$i]['p_id'];
    }

    if ($scan['decision'] === 'approve') {
        $decision = ['status' => 'approved', 'note' => 'Prescription checked automatically: signed and lists the prescribed medicines.', 'source' => 'system', 'report' => $scan['report']];
    } elseif ($scan['decision'] === 'suspicious' || empty($sellIds)) {
        // Forged-looking prescription, or nothing passed: the whole order is refused
        $decision = ['status' => 'rejected', 'note' => implode(' ', $scan['reasons']), 'source' => 'system', 'report' => $scan['report']];
        $refused = [];
    } else {
        // Sell what passed; leave the rest out (it stays in the cart)
        $decision = ['status' => 'approved', 'note' => 'Partly approved: some prescription medicines were left out.', 'source' => 'system', 'report' => $scan['report'],
                     'product_ids' => $sellIds, 'refused' => $refused];
    }
}

// 6. Save the order
$controller = new OrderController();
$order_id = $controller->placeOrder($customer_id, $symptoms, $prescription, $decision);
if (!$order_id) {
    checkout_error('Your order could not be placed. Please try again.');
}
unset($_SESSION['old_checkout']);

// 7. Tell the customer (on screen and by email)
$order = $controller->getOrderById($order_id);
if ($decision['status'] === 'rejected') {
    $emailed = send_rejection_email($order, $scan['reasons']);
    if ($emailed) {
        $controller->markEmailSent($order_id);
    }
    $_SESSION['error'] = 'We cannot sell you this medicine. ' . implode(' ', $scan['reasons'])
        . ($emailed ? ' We have emailed this explanation to ' . $_SESSION['customer_email'] . '.' : '')
        . ' You have not been charged, and your cart has been kept.';
} elseif (!empty($refused)) {
    $emailed = send_partial_refusal_email($order);
    if ($emailed) {
        $controller->markEmailSent($order_id);
    }
    $names = implode(', ', array_column($refused, 'title'));
    $_SESSION['error'] = 'We cannot sell you ' . $names . '. The reason is shown below'
        . ($emailed ? ' and has been emailed to ' . $_SESSION['customer_email'] : '') . '. '
        . 'It has been left out of this order and kept in your cart. The rest of your order is approved: choose delivery or pickup below and pay.';
} else {
    $_SESSION['success'] = $prescription === null
        ? 'Order approved. Choose delivery or pickup below and pay.'
        : 'Your prescription was verified and your order is approved. Choose delivery or pickup below and pay.';
}
redirect('../views/account/order_details.php?order_id=' . (int)$order_id);

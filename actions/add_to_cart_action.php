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
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_login(); // only logged-in customers can use the cart

// Go back to the page the customer came from, but only if it is on this same site
$back = '../index.php';
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$referHost = parse_url($referer, PHP_URL_HOST);
$referPort = parse_url($referer, PHP_URL_PORT);
if ($referPort) {
    $referHost .= ':' . $referPort;
}
if ($referer !== '' && $referHost === ($_SERVER['HTTP_HOST'] ?? '')) {
    $back = $referer;
}

// Two ways in: the "Add to Cart" link (GET ?add_cart=ID, quantity 1)
// or the form on the medicine page (POST product_id + qty).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf($back);
    $id  = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => MAX_QTY_PER_MEDICINE]]);
} else {
    $id  = filter_input(INPUT_GET, 'add_cart', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $qty = 1;
}

if (!$id) {
    $_SESSION['error'] = 'Invalid medicine';
    redirect($back);
}
if (!$qty) {
    $_SESSION['error'] = 'For your safety you can only buy 1 to ' . MAX_QTY_PER_MEDICINE . ' units of a medicine.';
    redirect($back);
}

$product = (new ProductController())->productById($id);
if (!$product) {
    $_SESSION['error'] = 'That medicine does not exist.';
    redirect($back);
}

$customer_id = (int)$_SESSION['customer_id'];
$controller = new CartController();

// What the cart would hold after this click (already in cart + new units)
$current = $controller->cartQty($id, $customer_id);
$newQty  = $current + $qty;

// The safety rule: fewer than 5 units, counting recent orders too
$problem = $controller->qtyProblem($product, $newQty, $customer_id);
if ($problem !== null) {
    $_SESSION['error'] = $problem;
    redirect($back);
}

$ok = $current > 0
    ? $controller->updateQty($id, $newQty, $customer_id)
    : $controller->cartAddition($id, $qty, get_ip(), $customer_id);

if ($ok) {
    $_SESSION['success'] = $product['product_type'] === 'prescription'
        ? 'Added to cart. You will need to upload your prescription at checkout.'
        : 'Added to cart';
} else {
    $_SESSION['error'] = 'The medicine could not be added to your cart.';
}
redirect($back);

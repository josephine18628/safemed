<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_login();
check_csrf('../views/cart.php');

function qty_error($message) {
    $_SESSION['error'] = $message;
    redirect('../views/cart.php');
}

$update = $_POST['update'] ?? [];
$qty    = $_POST['qty'] ?? [];
if (!is_array($update) || !is_array($qty) || count($update) !== count($qty)) {
    qty_error('Invalid cart update');
}
$update = array_values($update);
$qty    = array_values($qty);

$cart = new CartController();
$products = new ProductController();
$customer_id = (int)$_SESSION['customer_id'];

// First check EVERY line, then save — so a bad line never leaves the cart half-updated
$changes = [];
foreach ($update as $i => $id) {
    if (!ctype_digit((string)$id) || (int)$id <= 0) {
        qty_error('Invalid medicine');
    }
    $quantity = $qty[$i];
    if (!ctype_digit((string)$quantity) || (int)$quantity < 1) {
        qty_error('Quantity must be a whole number from 1 to ' . MAX_QTY_PER_MEDICINE . '.');
    }
    $product = $products->productById((int)$id);
    if (!$product) {
        qty_error('A medicine in your cart no longer exists.');
    }
    $problem = $cart->qtyProblem($product, (int)$quantity, $customer_id);
    if ($problem !== null) {
        qty_error($problem);
    }
    $changes[(int)$id] = (int)$quantity;
}

foreach ($changes as $id => $quantity) {
    $cart->updateQty($id, $quantity, $customer_id);
}
$_SESSION['success'] = 'Cart updated';
redirect('../views/cart.php');

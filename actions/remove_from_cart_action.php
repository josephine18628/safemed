<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_login();
check_csrf('../views/cart.php');

// remove[] holds one or more product ids (ticked boxes, or the single "Remove" button)
$ids = $_POST['remove'] ?? [];
if (!is_array($ids) || empty($ids)) {
    $_SESSION['error'] = 'Choose at least one item to remove.';
    redirect('../views/cart.php');
}

$controller = new CartController();
$customer_id = (int)$_SESSION['customer_id'];
$removed = 0;
foreach (array_unique($ids) as $id) {
    if (ctype_digit((string)$id) && (int)$id > 0 && $controller->removeFromCart((int)$id, $customer_id)) {
        $removed++;
    }
}

$_SESSION[$removed ? 'success' : 'error'] = $removed ? "Removed $removed item(s) from your cart" : 'Nothing was removed.';
redirect('../views/cart.php');

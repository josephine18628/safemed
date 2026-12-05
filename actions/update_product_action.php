<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_admin();
check_csrf('../views/admin/product.php');

$controller = new ProductController();
$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id || !$controller->productById($id)) {
    $_SESSION['error'] = 'That medicine does not exist.';
    redirect('../views/admin/product.php');
}
$back = '../views/admin/product.php?edit_id=' . $id;

$check = $controller->validateProductForm($_POST);
if (isset($check['error'])) {
    $_SESSION['error'] = $check['error'];
    redirect($back);
}
$d = $check['data'];

// Leaving the picture empty keeps the current one
$image = read_uploaded_image('product_image');
if (isset($image['error'])) {
    $_SESSION['error'] = $image['error'];
    redirect($back);
}

try {
    $saved = $controller->updateProduct($id, $d['cat'], $d['brand'], $d['title'], $d['price'], $d['desc'], $d['keywords'],
                                        $d['type'], $d['maxQty'], $image['data'] ?? null, $image['mime'] ?? null);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $saved = false;
}

$_SESSION[$saved ? 'success' : 'error'] = $saved ? 'Medicine updated' : 'Could not update the medicine. Try again.';
redirect($saved ? '../views/admin/product.php' : $back);

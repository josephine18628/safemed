<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_admin();
check_csrf('../views/admin/brand.php');

$id   = filter_input(INPUT_POST, 'brand_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$name = trim(strip_tags($_POST['brand_name'] ?? ''));

if (!$id || $name === '' || strlen($name) > 100) {
    $_SESSION['error'] = 'Brand name is required and must be 100 characters or less.';
    redirect('../views/admin/brand.php');
}

$controller = new ProductController();
$controller->updateBrand($id, $name);
$_SESSION['success'] = 'Brand updated';
redirect('../views/admin/brand.php');

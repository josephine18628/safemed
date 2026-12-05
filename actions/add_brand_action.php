<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_admin();
check_csrf('../views/admin/brand.php');

// Gets the name from the form, removes any HTML tags and extra spaces
$name = trim(strip_tags($_POST['brand_name'] ?? ''));

if ($name === '' || strlen($name) > 100) {
    $_SESSION['error'] = 'Brand name is required and must be 100 characters or less.';
    redirect('../views/admin/brand.php');
}

$controller = new ProductController();
$controller->addBrand($name);
$_SESSION['success'] = 'Brand added';
redirect('../views/admin/brand.php');

<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_admin();
check_csrf('../views/admin/category.php');

// Gets the name from the form, removes any HTML tags and extra spaces
$name = trim(strip_tags($_POST['cat_name'] ?? ''));

if ($name === '' || strlen($name) > 100) {
    $_SESSION['error'] = 'Category name is required and must be 100 characters or less.';
    redirect('../views/admin/category.php');
}

$controller = new ProductController();
$controller->addCategory($name);
$_SESSION['success'] = 'Category added';
redirect('../views/admin/category.php');

<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_admin();
check_csrf('../views/admin/category.php');

$id   = filter_input(INPUT_POST, 'cat_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$name = trim(strip_tags($_POST['cat_name'] ?? ''));

if (!$id || $name === '' || strlen($name) > 100) {
    $_SESSION['error'] = 'Category name is required and must be 100 characters or less.';
    redirect('../views/admin/category.php');
}

$controller = new ProductController();
$controller->updateCategory($id, $name);
$_SESSION['success'] = 'Category updated';
redirect('../views/admin/category.php');

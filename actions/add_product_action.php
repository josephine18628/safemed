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
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_admin();
check_csrf('../views/admin/product.php');

$controller = new ProductController();

// 1. Check the text fields (name, price, type, limit, category, brand)
$check = $controller->validateProductForm($_POST);
if (isset($check['error'])) {
    $_SESSION['error'] = $check['error'];
    redirect('../views/admin/product.php');
}
$d = $check['data'];

// 2. The picture is optional; when given it must be a real image of 4 MB or less
$image = read_uploaded_image('product_image');
if (isset($image['error'])) {
    $_SESSION['error'] = $image['error'];
    redirect('../views/admin/product.php');
}

// 3. Save (the picture bytes go into the database, so they survive Render restarts)
try {
    $saved = $controller->addProduct($d['cat'], $d['brand'], $d['title'], $d['price'], $d['desc'], $d['keywords'],
                                     $d['type'], $d['maxQty'], $image['data'] ?? null, $image['mime'] ?? null);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $saved = false;
}

$_SESSION[$saved ? 'success' : 'error'] = $saved ? 'Medicine added' : 'Could not save the medicine. Try again.';
redirect('../views/admin/product.php');

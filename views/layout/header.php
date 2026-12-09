<?php
// Clean page addresses in every link of the page (see clean_links_in_html in core.php)
ob_start('clean_links_in_html');
require_once __DIR__ . '/../../controllers/CartController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../core/helpers.php';

// Keeps what the visitor typed in the search box after they search.
$headerQuery = filter_input(INPUT_GET, 'user_query', FILTER_UNSAFE_RAW);
$headerQuery = is_string($headerQuery) ? $headerQuery : '';

// Cart summary is only loaded for logged-in customers
$headerCartCount = 0;
$headerCartTotal = 0;
if (is_logged_in()) {
    $headerController = new CartController();
    $headerCartCount = $headerController->cartCount((int)$_SESSION['customer_id']);
    $headerCartTotal = $headerController->cartTotal((int)$_SESSION['customer_id']);
}
// Admins see how many orders need them: a pharmacist check, or paid and waiting to be dispensed
$headerPending = 0;
if (is_admin()) {
    $headerCounts = (new OrderController())->countByStatus();
    $headerPending = ($headerCounts['pending_review'] ?? 0) + ($headerCounts['paid'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <?php /* Relative links in the pages are written for their real folder; with clean
             addresses the address bar shows a different folder, so tell the browser the real one */ ?>
    <base href="<?= e(rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/')) ?>/">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SafeMed — Pharmacy</title>
    <link rel="icon" href="<?= ROOT_PREFIX ?>images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= ROOT_PREFIX ?>css/style.css">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="check-url" content="<?= ROOT_PREFIX ?>actions/check_prescription_action.php">
</head>
<body>
<header>
    <nav class="navbar">
        <a class="brand" href="<?= ROOT_PREFIX ?>index.php">
            <img src="<?= ROOT_PREFIX ?>images/logo.svg" alt="" width="28" height="28"> SafeMed
        </a>
        <a href="<?= ROOT_PREFIX ?>index.php?type=vitamin">Multivitamins</a>
        <a href="<?= ROOT_PREFIX ?>index.php?type=otc">Over the counter</a>
        <a href="<?= ROOT_PREFIX ?>index.php?type=prescription">Prescription</a>

        <!-- Product search box, visible on every page -->
        <form action="<?= ROOT_PREFIX ?>views/search_results.php" method="GET">
            <input type="text" name="user_query" placeholder="Search medicines..." value="<?= e($headerQuery) ?>" aria-label="Search medicines">
            <button type="submit">Search</button>
        </form>
    </nav>

    <nav class="subnav">
        <?php if (is_admin()): ?>
            <span class="admin-tag">Pharmacy admin</span>
            <a href="<?= ROOT_PREFIX ?>views/admin/orders.php">Orders<?= $headerPending ? ' <span class="badge">' . (int)$headerPending . '</span>' : '' ?></a>
            <a href="<?= ROOT_PREFIX ?>views/admin/product.php">Medicines</a>
            <a href="<?= ROOT_PREFIX ?>views/admin/category.php">Categories</a>
            <a href="<?= ROOT_PREFIX ?>views/admin/brand.php">Brands</a>
        <?php endif; ?>

        <span class="subnav-right">
            <?php if (is_logged_in()): ?>
                <span>Hello, <?= e($_SESSION['customer_name'] ?? '') ?></span>
                <a href="<?= ROOT_PREFIX ?>views/account/my_account.php">My orders</a>
                <a href="<?= ROOT_PREFIX ?>views/cart.php">Cart (<?= $headerCartCount ?>) &middot; <?= money($headerCartTotal) ?></a>
                <a href="<?= ROOT_PREFIX ?>logout.php">Logout</a>
            <?php else: ?>
                <a href="<?= ROOT_PREFIX ?>views/login.php">Log In</a>
                <a href="<?= ROOT_PREFIX ?>views/register.php">Register</a>
            <?php endif; ?>
        </span>
    </nav>
</header>
<main>

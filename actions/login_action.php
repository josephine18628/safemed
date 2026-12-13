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
require_once __DIR__ . '/../controllers/CustomerController.php';
check_csrf('../views/login.php');

// Clean the inputs (the password is not stripped, so special characters still work)
$email = trim(strip_tags($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    $_SESSION['error'] = 'Enter a valid email and password';
    redirect('../views/login.php');
}

$controller = new CustomerController();
$result = $controller->login($email, $password);

if (isset($result['error'])) {
    $_SESSION['error'] = $result['error'];
    redirect('../views/login.php');
}

// Login worked: remember who the customer is (new session id stops session fixation)
session_regenerate_id(true);
$_SESSION['customer_id'] = (int)$result['customer_id'];
$_SESSION['customer_name'] = $result['customer_name'];
$_SESSION['customer_email'] = $result['customer_email'];
$_SESSION['user_role'] = (int)$result['user_role'];

// Admins land on the review queue, customers on the shop
// Admins (accounts created with the Admin ID) go to their orders page; customers to the shop
redirect(is_admin() ? '../views/admin/orders.php' : '../index.php');

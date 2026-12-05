<?php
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

// Admin accounts may only log in through the Admin login page, which also asks for the Admin ID
if ((int)$result['user_role'] === 1) {
    $_SESSION['error'] = 'This is an admin account. Please use the Admin login (it needs your Admin ID).';
    redirect('../views/admin/login.php');
}

// Login worked: remember who the customer is (new session id stops session fixation)
session_regenerate_id(true);
$_SESSION['customer_id'] = (int)$result['customer_id'];
$_SESSION['customer_name'] = $result['customer_name'];
$_SESSION['customer_email'] = $result['customer_email'];
$_SESSION['user_role'] = (int)$result['user_role'];

// Admins land on the review queue, customers on the shop
redirect('../index.php');

<?php
// Admin login: email + password + the secret Admin ID.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
check_csrf('../views/admin/login.php');

function admin_login_error($message) {
    $_SESSION['error'] = $message;
    redirect('../views/admin/login.php');
}

$email    = trim(strip_tags($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

// 1. The Admin ID must be right before anything else is checked
$problem = check_admin_id($_POST['admin_id'] ?? '');
if ($problem !== null) {
    admin_login_error($problem);
}

// 2. Email and password
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    admin_login_error('Enter a valid email and password.');
}
$result = (new CustomerController())->login($email, $password);
if (isset($result['error'])) {
    admin_login_error($result['error']);
}

// 3. The account itself must be an admin account
if ((int)$result['user_role'] !== 1) {
    admin_login_error('This account is not a pharmacy admin account. Customers log in on the normal Log In page.');
}

session_regenerate_id(true);
$_SESSION['customer_id'] = (int)$result['customer_id'];
$_SESSION['customer_name'] = $result['customer_name'];
$_SESSION['customer_email'] = $result['customer_email'];
$_SESSION['user_role'] = 1;
redirect('../views/admin/orders.php');

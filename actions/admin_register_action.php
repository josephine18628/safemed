<?php
// Create a pharmacy ADMIN account. Only possible with the secret Admin ID.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
check_csrf('../views/admin/register.php');

function admin_register_error($message, $old) {
    $_SESSION['error'] = $message;
    $_SESSION['old_admin_register'] = $old;
    redirect('../views/admin/register.php');
}

$name     = trim(strip_tags($_POST['name'] ?? ''));
$email    = trim(strip_tags($_POST['email'] ?? ''));
$contact  = preg_replace('/[\s\-]/', '', trim(strip_tags($_POST['contact'] ?? '')));
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';
$old = ['name' => $name, 'email' => $email, 'contact' => $contact];

// 1. Admin ID first: without it nobody can make an admin account
$problem = check_admin_id($_POST['admin_id'] ?? '');
if ($problem !== null) {
    admin_register_error($problem, $old);
}

// 2. The usual account checks
if (strlen($name) < 2 || strlen($name) > 100) {
    admin_register_error('Full name must be 2 to 100 characters.', $old);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 50) {
    admin_register_error('Enter a valid email address (50 characters max).', $old);
}
if (!preg_match('/^\+?[0-9]{9,15}$/', $contact)) {
    admin_register_error('Enter a valid phone number, e.g. +233241234567.', $old);
}
if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $password)) {
    admin_register_error('Password needs 8+ characters, including a letter, a number and a symbol.', $old);
}
if ($password !== $confirm) {
    admin_register_error('Passwords are not the same.', $old);
}

// 3. Create the account with role 1 (admin)
$result = (new CustomerController())->register([
    'name' => $name, 'email' => $email, 'pass' => $password,
    'country' => 'Ghana', 'city' => 'Accra', 'contact' => $contact,
], 1);
if (!$result['success']) {
    admin_register_error($result['error'], $old);
}

unset($_SESSION['old_admin_register']);
session_regenerate_id(true);
$_SESSION['customer_id'] = (int)$result['customer_id'];
$_SESSION['customer_name'] = $name;
$_SESSION['customer_email'] = $email;
$_SESSION['user_role'] = 1;
$_SESSION['success'] = 'Admin account created. You can now manage medicines, brands, categories and orders.';
redirect('../views/admin/product.php');

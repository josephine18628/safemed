<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_login();
check_csrf('../views/account/change_pass.php');

$current = $_POST['current_password'] ?? '';
$new     = $_POST['new_password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $new)) {
    $_SESSION['error'] = 'New password needs 8+ characters, including a letter, a number and a symbol.';
    redirect('../views/account/change_pass.php');
}
if ($new !== $confirm) {
    $_SESSION['error'] = 'The new passwords are not the same.';
    redirect('../views/account/change_pass.php');
}

$controller = new CustomerController();
$result = $controller->changePassword((int)$_SESSION['customer_id'], $current, $new);
if (!$result['success']) {
    $_SESSION['error'] = $result['error'];
    redirect('../views/account/change_pass.php');
}
$_SESSION['success'] = 'Your password was changed.';
redirect('../views/account/my_account.php');

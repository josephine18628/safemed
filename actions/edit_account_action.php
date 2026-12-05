<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_login();
check_csrf('../views/account/edit_account.php');

function edit_error($message) {
    $_SESSION['error'] = $message;
    redirect('../views/account/edit_account.php');
}

$name    = trim(strip_tags($_POST['name'] ?? ''));
$email   = trim(strip_tags($_POST['email'] ?? ''));
$country = trim(strip_tags($_POST['country'] ?? ''));
$city    = trim(strip_tags($_POST['city'] ?? ''));
$contact = preg_replace('/[\s\-]/', '', trim(strip_tags($_POST['contact'] ?? '')));

if (strlen($name) < 2 || strlen($name) > 100) {
    edit_error('Name must be 2 to 100 characters.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 50) {
    edit_error('Enter a valid email address (50 characters max).');
}
if ($country === '' || strlen($country) > 30 || $city === '' || strlen($city) > 30) {
    edit_error('Country and city are required (30 characters max each).');
}
if (!preg_match('/^\+?[0-9]{6,15}$/', $contact)) {
    edit_error('Enter a valid phone number (15 digits max including the country code).');
}

$controller = new CustomerController();
$result = $controller->editAccount((int)$_SESSION['customer_id'], [
    'name' => $name, 'email' => $email, 'country' => $country, 'city' => $city, 'contact' => $contact,
]);
if (!$result['success']) {
    edit_error($result['error']);
}

$_SESSION['customer_name'] = $name;
$_SESSION['customer_email'] = $email;
$_SESSION['success'] = 'Your details were updated.';
redirect('../views/account/my_account.php');

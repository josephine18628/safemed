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
require_once __DIR__ . '/../classes/CustomerClass.php';

class CustomerController {
    private $customerModel;

    public function __construct() {
        $this->customerModel = new CustomerClass();
    }

    // $data: name, email, pass, country, city, contact. $role 1 only after the Admin ID was checked.
    public function register($data, $role = 2) {
        if ($this->customerModel->emailExists($data['email'])) {
            return ['success' => false, 'error' => 'Email already registered'];
        }
        $id = $this->customerModel->addCustomer($data['name'], $data['email'], $data['pass'], $data['country'], $data['city'], $data['contact'], $role);
        if (!$id) {
            return ['success' => false, 'error' => 'Could not create the account. Try again.'];
        }
        $customer = $this->customerModel->getCustomerById($id);
        return ['success' => true, 'customer_id' => $id, 'user_role' => (int)$customer['user_role']];
    }

    // Returns the customer array if login works, or an error array if it does not
    public function login($email, $pass) {
        $customer = $this->customerModel->login($email, $pass);
        if ($customer) {
            return $customer;
        }
        return ['error' => 'Incorrect email or password'];
    }

    public function getCustomerById($id) {
        return $this->customerModel->getCustomerById($id);
    }

    // $data: name, email, country, city, contact
    public function editAccount($id, $data) {
        if ($this->customerModel->emailTakenByOther($data['email'], $id)) {
            return ['success' => false, 'error' => 'That email is already used by another account'];
        }
        $ok = $this->customerModel->editCustomer($id, $data['name'], $data['email'], $data['country'], $data['city'], $data['contact']);
        return $ok ? ['success' => true] : ['success' => false, 'error' => 'Could not update your details. Try again.'];
    }

    public function changePassword($id, $currentPass, $newPass) {
        $customer = $this->customerModel->getCustomerById($id);
        if (!$customer || !password_verify($currentPass, $customer['customer_pass'])) {
            return ['success' => false, 'error' => 'Your current password is wrong'];
        }
        $ok = $this->customerModel->changePassword($id, $newPass);
        return $ok ? ['success' => true] : ['success' => false, 'error' => 'Could not change the password. Try again.'];
    }
}

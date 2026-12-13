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
// classes/CustomerClass.php — Model: all SQL for customer accounts.
require_once __DIR__ . '/../core/db_class.php';

class CustomerClass extends Database {

    // true if an account already uses this email
    public function emailExists($email) {
        $stmt = $this->conn->prepare('SELECT customer_id FROM customer WHERE customer_email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $found = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $found;
    }

    // Adds a new account and returns the new customer_id.
    // $role: 2 = customer (normal sign-up), 1 = pharmacy admin (only via the Admin ID sign-up)
    public function addCustomer($name, $email, $pass, $country, $city, $contact, $role = 2) {
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $role = ($role === 1) ? 1 : 2;
        $stmt = $this->conn->prepare('INSERT INTO customer (customer_name, customer_email, customer_pass, customer_country, customer_city, customer_contact, user_role) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('ssssssi', $name, $email, $hash, $country, $city, $contact, $role);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();
        return $newId;
    }

    public function getCustomerByEmail($email) {
        $stmt = $this->conn->prepare('SELECT * FROM customer WHERE customer_email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? $row : false;
    }

    // Checks the email and password; returns the customer row if correct, false if not
    public function login($email, $pass) {
        $row = $this->getCustomerByEmail($email);
        if ($row && password_verify($pass, $row['customer_pass'])) {
            return $row;
        }
        return false;
    }

    public function getCustomerById($id) {
        $stmt = $this->conn->prepare('SELECT * FROM customer WHERE customer_id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? $row : false;
    }

    // true if the email belongs to a different customer
    public function emailTakenByOther($email, $id) {
        $stmt = $this->conn->prepare('SELECT customer_id FROM customer WHERE customer_email = ? AND customer_id <> ?');
        $stmt->bind_param('si', $email, $id);
        $stmt->execute();
        $found = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $found;
    }

    public function editCustomer($id, $name, $email, $country, $city, $contact) {
        $stmt = $this->conn->prepare('UPDATE customer SET customer_name = ?, customer_email = ?, customer_country = ?, customer_city = ?, customer_contact = ? WHERE customer_id = ?');
        $stmt->bind_param('sssssi', $name, $email, $country, $city, $contact, $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function changePassword($id, $newPass) {
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $stmt = $this->conn->prepare('UPDATE customer SET customer_pass = ? WHERE customer_id = ?');
        $stmt->bind_param('si', $hash, $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

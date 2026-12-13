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
// classes/CartClass.php — Model: all SQL for the shopping cart.
// The cart belongs to the logged-in customer (c_id). It is NOT matched by IP address,
// because on Render many visitors can reach the site through the same proxy IP.
require_once __DIR__ . '/../core/db_class.php';

class CartClass extends Database {

    public function inCart($product_id, $customer_id) {
        $stmt = $this->conn->prepare('SELECT p_id FROM cart WHERE p_id = ? AND c_id = ?');
        $stmt->bind_param('ii', $product_id, $customer_id);
        $stmt->execute();
        $found = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $found;
    }

    // How many units of one medicine are in this customer's cart (0 if none)
    public function cartQty($product_id, $customer_id) {
        $stmt = $this->conn->prepare('SELECT qty FROM cart WHERE p_id = ? AND c_id = ?');
        $stmt->bind_param('ii', $product_id, $customer_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? (int)$row['qty'] : 0;
    }

    public function cartAddition($product_id, $qty, $ip, $customer_id) {
        if ($qty < 1) {
            return false;
        }
        // INSERT ... SELECT only adds the row if the product really exists
        $stmt = $this->conn->prepare('INSERT INTO cart (p_id, ip_add, c_id, qty) SELECT product_id, ?, ?, ? FROM products WHERE product_id = ?');
        $stmt->bind_param('siii', $ip, $customer_id, $qty, $product_id);
        $stmt->execute();
        $added = $stmt->affected_rows > 0;
        $stmt->close();
        return $added;
    }

    public function getCartItems($customer_id) {
        $stmt = $this->conn->prepare(
            'SELECT cart.p_id, cart.qty, products.product_title, products.product_price,
                    products.product_type, products.product_max_qty,
                    (products.product_image IS NOT NULL) AS has_image
               FROM cart JOIN products ON cart.p_id = products.product_id
              WHERE cart.c_id = ?
              ORDER BY products.product_title'
        );
        $stmt->bind_param('i', $customer_id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function cartCount($customer_id) {
        $stmt = $this->conn->prepare('SELECT COALESCE(SUM(qty), 0) AS total FROM cart WHERE c_id = ?');
        $stmt->bind_param('i', $customer_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)$row['total'];
    }

    public function cartTotal($customer_id) {
        $total = 0.0;
        foreach ($this->getCartItems($customer_id) as $item) {
            $total += (int)$item['qty'] * (float)$item['product_price'];
        }
        return round($total, 2);
    }

    public function removeFromCart($product_id, $customer_id) {
        $stmt = $this->conn->prepare('DELETE FROM cart WHERE p_id = ? AND c_id = ?');
        $stmt->bind_param('ii', $product_id, $customer_id);
        $stmt->execute();
        $removed = $stmt->affected_rows > 0;
        $stmt->close();
        return $removed;
    }

    public function updateQty($product_id, $new_qty, $customer_id) {
        if ($new_qty < 1) {
            return false;
        }
        $stmt = $this->conn->prepare('UPDATE cart SET qty = ? WHERE p_id = ? AND c_id = ?');
        $stmt->bind_param('iii', $new_qty, $product_id, $customer_id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

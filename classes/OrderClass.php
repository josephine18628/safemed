<?php
// classes/OrderClass.php — Model: orders, prescriptions, pharmacist review and payment.
require_once __DIR__ . '/../core/db_class.php';

class OrderClass extends Database {

    // Orders in these states still count towards the "fewer than 5 units" rule
    private $countingStatuses = "('pending_review','approved','paid','ready','completed')";

    // Units of one medicine this customer ordered since $since (Y-m-d H:i:s).
    // $exclude_order lets the admin review page leave out the order being reviewed.
    public function recentlyOrderedQty($customer_id, $product_id, $since, $exclude_order = 0) {
        $stmt = $this->conn->prepare(
            'SELECT COALESCE(SUM(od.qty), 0) AS total
               FROM orderdetails od JOIN orders o ON od.order_id = o.order_id
              WHERE o.customer_id = ? AND od.product_id = ? AND o.order_date >= ?
                AND o.order_id <> ? AND o.order_status IN ' . $this->countingStatuses
        );
        $stmt->bind_param('iisi', $customer_id, $product_id, $since, $exclude_order);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)$row['total'];
    }

    // Turns the customer's cart into an order.
    // $prescription is null, or ['doctor' => ..., 'facility' => ..., 'data' => bytes, 'mime' => ...]
    // $decision = ['status' => 'approved'|'rejected'|'pending_review', 'note' => text,
    //              'source' => 'system'|null, 'report' => array|null]
    // A rejected order keeps the cart, so the customer can try again with a better prescription photo.
    // Returns the new order_id, or false.
    public function placeOrder($customer_id, $symptoms, $prescription, $decision) {
        $this->conn->begin_transaction();
        try {
            // Lock this customer's cart rows so a double-click cannot create two orders
            $stmt = $this->conn->prepare(
                'SELECT cart.p_id, cart.qty, products.product_price
                   FROM cart JOIN products ON cart.p_id = products.product_id
                  WHERE cart.c_id = ? FOR UPDATE'
            );
            $stmt->bind_param('i', $customer_id);
            $stmt->execute();
            $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            if (empty($items)) {
                $this->conn->rollback();
                return false;
            }

            $subtotal = 0.0;
            foreach ($items as $item) {
                $subtotal += (int)$item['qty'] * (float)$item['product_price'];
            }
            $subtotal = round($subtotal, 2);

            // 1. The order (mt_rand gives a random 6-digit invoice number)
            $invoice = mt_rand(100000, 999999);
            $now = date('Y-m-d H:i:s');
            $status = $decision['status'];
            $note = $decision['note'] !== null ? substr($decision['note'], 0, 500) : null;
            $source = $decision['source'];
            $reviewedAt = $source !== null ? $now : null;
            $report = $decision['report'] !== null ? json_encode($decision['report']) : null;
            $stmt = $this->conn->prepare('INSERT INTO orders (customer_id, invoice_no, order_date, order_status, symptoms, subtotal, review_note, review_source, reviewed_at, ai_report) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('iisssdssss', $customer_id, $invoice, $now, $status, $symptoms, $subtotal, $note, $source, $reviewedAt, $report);
            $stmt->execute();
            $order_id = $stmt->insert_id;
            $stmt->close();

            // 2. Copy each cart row into orderdetails, keeping today's price
            $stmt = $this->conn->prepare('INSERT INTO orderdetails (order_id, product_id, qty, unit_price) VALUES (?, ?, ?, ?)');
            foreach ($items as $item) {
                $pid = (int)$item['p_id'];
                $qty = (int)$item['qty'];
                $price = (float)$item['product_price'];
                $stmt->bind_param('iiid', $order_id, $pid, $qty, $price);
                $stmt->execute();
            }
            $stmt->close();

            // 3. The prescription image, if there is one
            if ($prescription !== null) {
                $stmt = $this->conn->prepare('INSERT INTO prescriptions (order_id, doctor_name, facility, image_data, image_mime, uploaded_at) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('isssss', $order_id, $prescription['doctor'], $prescription['facility'], $prescription['data'], $prescription['mime'], $now);
                $stmt->execute();
                $stmt->close();
            }

            // 4. Empty the cart (not for a rejected order: the customer may try again)
            if ($status !== 'rejected') {
                $stmt = $this->conn->prepare('DELETE FROM cart WHERE c_id = ?');
                $stmt->bind_param('i', $customer_id);
                $stmt->execute();
                $stmt->close();
            }

            $this->conn->commit();
            return $order_id;
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('placeOrder failed: ' . $e->getMessage());
            return false;
        }
    }

    // One order with its customer, payment, prescription details and items
    public function getOrderById($order_id) {
        $stmt = $this->conn->prepare(
            'SELECT orders.*, customer.customer_name, customer.customer_email, customer.customer_contact,
                    customer.customer_city, payment.amt, payment.currency, payment.payment_date, payment.reference,
                    prescriptions.presc_id, prescriptions.doctor_name, prescriptions.facility, prescriptions.image_mime
               FROM orders
               JOIN customer ON customer.customer_id = orders.customer_id
               LEFT JOIN payment ON payment.order_id = orders.order_id
               LEFT JOIN prescriptions ON prescriptions.order_id = orders.order_id
              WHERE orders.order_id = ?'
        );
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$order) {
            return false;
        }

        $stmt = $this->conn->prepare(
            'SELECT od.product_id, od.qty, od.unit_price, p.product_title, p.product_type,
                    (p.product_image IS NOT NULL) AS has_image
               FROM orderdetails od JOIN products p ON od.product_id = p.product_id
              WHERE od.order_id = ?'
        );
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $order['items'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $order;
    }

    public function getOrderByRef($reference) {
        $stmt = $this->conn->prepare('SELECT * FROM orders WHERE payment_ref = ?');
        $stmt->bind_param('s', $reference);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row;
    }

    // The prescription picture (bytes) for one order
    public function getPrescriptionImage($order_id) {
        $stmt = $this->conn->prepare('SELECT image_data, image_mime FROM prescriptions WHERE order_id = ?');
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row;
    }

    // Every order one customer made, newest first
    public function getOrdersByCustomer($customer_id) {
        $stmt = $this->conn->prepare(
            'SELECT o.order_id, o.invoice_no, o.order_date, o.order_status, o.subtotal, o.delivery_fee,
                    COALESCE(SUM(od.qty), 0) AS item_count
               FROM orders o LEFT JOIN orderdetails od ON od.order_id = o.order_id
              WHERE o.customer_id = ?
              GROUP BY o.order_id, o.invoice_no, o.order_date, o.order_status, o.subtotal, o.delivery_fee
              ORDER BY o.order_id DESC'
        );
        $stmt->bind_param('i', $customer_id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // Admin list. $status = '' means every order.
    public function getOrdersByStatus($status) {
        $sql = 'SELECT o.order_id, o.invoice_no, o.order_date, o.order_status, o.subtotal, o.delivery_fee, o.fulfilment, o.review_source,
                       c.customer_name,
                       (SELECT COUNT(*) FROM prescriptions pr WHERE pr.order_id = o.order_id) AS has_prescription
                  FROM orders o JOIN customer c ON c.customer_id = o.customer_id';
        if ($status !== '') {
            $stmt = $this->conn->prepare($sql . ' WHERE o.order_status = ? ORDER BY o.order_id DESC');
            $stmt->bind_param('s', $status);
        } else {
            $stmt = $this->conn->prepare($sql . ' ORDER BY o.order_id DESC');
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // Number of orders in each status (for the admin tabs)
    public function countByStatus() {
        $counts = [];
        $result = $this->conn->query('SELECT order_status, COUNT(*) AS n FROM orders GROUP BY order_status');
        foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
            $counts[$row['order_status']] = (int)$row['n'];
        }
        return $counts;
    }

    // Pharmacist decision. Only works while the order is still waiting for review.
    public function reviewOrder($order_id, $admin_id, $newStatus, $note) {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->conn->prepare("UPDATE orders SET order_status = ?, review_note = ?, reviewed_by = ?, reviewed_at = ?, review_source = 'pharmacist' WHERE order_id = ? AND order_status = 'pending_review'");
        $stmt->bind_param('ssisi', $newStatus, $note, $admin_id, $now, $order_id);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        return $changed;
    }

    // Remembers that the rejection email was delivered to the email service
    // Automatic decision on an order that was waiting (only changes it while still pending_review)
    public function systemDecide($order_id, $status, $note, $report) {
        $now = date('Y-m-d H:i:s');
        $note = substr($note, 0, 500);
        $report = $report !== null ? json_encode($report) : null;
        $stmt = $this->conn->prepare("UPDATE orders SET order_status = ?, review_note = ?, review_source = 'system', reviewed_at = ?, ai_report = ? WHERE order_id = ? AND order_status = 'pending_review'");
        $stmt->bind_param('ssssi', $status, $note, $now, $report, $order_id);
        $stmt->execute();
        $changed = $stmt->affected_rows === 1;
        $stmt->close();
        return $changed;
    }

    // Puts a rejected order's items back in the customer's cart (keeps anything already there)
    public function restoreCart($order_id) {
        $stmt = $this->conn->prepare(
            "INSERT IGNORE INTO cart (p_id, ip_add, c_id, qty)
             SELECT od.product_id, 'restored', o.customer_id, od.qty
               FROM orderdetails od JOIN orders o ON o.order_id = od.order_id
              WHERE od.order_id = ?"
        );
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $stmt->close();
    }

    // Rejected orders (last 14 days) whose rejection email has not gone out yet
    public function getUnsentRejections($customer_id = null) {
        $since = date('Y-m-d H:i:s', strtotime('-14 days'));
        $sql = "SELECT order_id FROM orders WHERE order_status = 'rejected' AND email_sent = 0
                  AND COALESCE(reviewed_at, order_date) >= ?";
        if ($customer_id !== null) {
            $stmt = $this->conn->prepare($sql . ' AND customer_id = ? ORDER BY order_id LIMIT 10');
            $stmt->bind_param('si', $since, $customer_id);
        } else {
            $stmt = $this->conn->prepare($sql . ' ORDER BY order_id LIMIT 10');
            $stmt->bind_param('s', $since);
        }
        $stmt->execute();
        $ids = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'order_id'));
        $stmt->close();
        return $ids;
    }

    public function markEmailSent($order_id) {
        $stmt = $this->conn->prepare('UPDATE orders SET email_sent = 1 WHERE order_id = ?');
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $stmt->close();
    }

    // Moves an order from one status to the next (e.g. paid -> ready). Returns true if it changed.
    public function changeStatus($order_id, $from, $to) {
        $stmt = $this->conn->prepare('UPDATE orders SET order_status = ? WHERE order_id = ? AND order_status = ?');
        $stmt->bind_param('sis', $to, $order_id, $from);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        return $changed;
    }

    // Customer cancels an order that has not been paid yet
    public function cancelOrder($order_id, $customer_id) {
        $stmt = $this->conn->prepare("UPDATE orders SET order_status = 'cancelled' WHERE order_id = ? AND customer_id = ? AND order_status IN ('pending_review','approved')");
        $stmt->bind_param('ii', $order_id, $customer_id);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        return $changed;
    }

    // Saves delivery/pickup choice and a fresh Paystack reference on an APPROVED order
    public function setFulfilment($order_id, $customer_id, $method, $address, $phone, $fee, $reference) {
        $stmt = $this->conn->prepare("UPDATE orders SET fulfilment = ?, delivery_address = ?, delivery_phone = ?, delivery_fee = ?, payment_ref = ? WHERE order_id = ? AND customer_id = ? AND order_status = 'approved'");
        $stmt->bind_param('sssdsii', $method, $address, $phone, $fee, $reference, $order_id, $customer_id);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        return $changed;
    }

    // Records a verified Paystack payment and marks the order paid (all or nothing)
    public function markPaid($order_id, $customer_id, $amount, $reference) {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare("UPDATE orders SET order_status = 'paid' WHERE order_id = ? AND order_status = 'approved'");
            $stmt->bind_param('i', $order_id);
            $stmt->execute();
            $changed = $stmt->affected_rows > 0;
            $stmt->close();
            if (!$changed) {
                $this->conn->rollback();
                return false;
            }
            $currency = CURRENCY;
            $now = date('Y-m-d H:i:s');
            $stmt = $this->conn->prepare('INSERT INTO payment (amt, customer_id, order_id, currency, payment_date, reference) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('diisss', $amount, $customer_id, $order_id, $currency, $now, $reference);
            $stmt->execute();
            $stmt->close();
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('markPaid failed (ref ' . $reference . '): ' . $e->getMessage());
            return false;
        }
    }

    // Medicines this customer bought (and paid for) most recently, no repeats
    public function getRecentlyPurchased($customer_id, $limit = 4) {
        $stmt = $this->conn->prepare(
            "SELECT p.product_id, p.product_title, p.product_price, p.product_type,
                    (p.product_image IS NOT NULL) AS has_image, MAX(o.order_id) AS last_order
               FROM orderdetails od
               JOIN orders o ON od.order_id = o.order_id
               JOIN products p ON od.product_id = p.product_id
              WHERE o.customer_id = ? AND o.order_status IN ('paid','ready','completed')
              GROUP BY p.product_id, p.product_title, p.product_price, p.product_type, has_image
              ORDER BY last_order DESC LIMIT ?"
        );
        $stmt->bind_param('ii', $customer_id, $limit);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
}

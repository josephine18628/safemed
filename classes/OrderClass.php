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
    // $decision['product_ids'] (optional) = the cart products that go into the order; the others stay
    // in the cart. $decision['refused'] (optional) = [['product_id','title','qty','reason'], ...]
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
            if (isset($decision['product_ids']) && $decision['status'] !== 'rejected') {
                $wanted = array_map('intval', $decision['product_ids']);
                $items = array_values(array_filter($items, fn($item) => in_array((int)$item['p_id'], $wanted, true)));
            }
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
            $refusedJson = !empty($decision['refused']) ? json_encode(array_values($decision['refused'])) : null;
            $stmt = $this->conn->prepare('INSERT INTO orders (customer_id, invoice_no, order_date, order_status, symptoms, subtotal, review_note, review_source, reviewed_at, ai_report, refused_items) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('iisssdsssss', $customer_id, $invoice, $now, $status, $symptoms, $subtotal, $note, $source, $reviewedAt, $report, $refusedJson);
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

            // 4. Take the ordered medicines out of the cart. Refused medicines stay in the cart,
            //    and a fully rejected order leaves the whole cart, so the customer can try again.
            if ($status !== 'rejected') {
                $stmt = $this->conn->prepare('DELETE FROM cart WHERE c_id = ? AND p_id = ?');
                foreach ($items as $item) {
                    $pid = (int)$item['p_id'];
                    $stmt->bind_param('ii', $customer_id, $pid);
                    $stmt->execute();
                }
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

    // Puts medicines back in the customer's cart (keeps anything already there).
    // $refused = null: every item of the order; otherwise the given [['product_id','qty'], ...]
    public function restoreCart($order_id, $refused = null) {
        if ($refused === null) {
            $stmt = $this->conn->prepare(
                "INSERT IGNORE INTO cart (p_id, ip_add, c_id, qty)
                 SELECT od.product_id, 'restored', o.customer_id, od.qty
                   FROM orderdetails od JOIN orders o ON o.order_id = od.order_id
                  WHERE od.order_id = ?"
            );
            $stmt->bind_param('i', $order_id);
            $stmt->execute();
            $stmt->close();
            return;
        }
        $stmt = $this->conn->prepare(
            "INSERT IGNORE INTO cart (p_id, ip_add, c_id, qty)
             SELECT ?, 'restored', customer_id, ? FROM orders WHERE order_id = ?"
        );
        foreach ($refused as $item) {
            $pid = (int)$item['product_id'];
            $qty = (int)$item['qty'];
            $stmt->bind_param('iii', $pid, $qty, $order_id);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Takes refused medicines out of an order, records them and recalculates the subtotal
    public function removeRefusedItems($order_id, $refused) {
        $stmt = $this->conn->prepare('DELETE FROM orderdetails WHERE order_id = ? AND product_id = ?');
        foreach ($refused as $item) {
            $pid = (int)$item['product_id'];
            $stmt->bind_param('ii', $order_id, $pid);
            $stmt->execute();
        }
        $stmt->close();
        $json = json_encode(array_values($refused));
        $stmt = $this->conn->prepare(
            'UPDATE orders SET refused_items = ?,
                    subtotal = (SELECT COALESCE(ROUND(SUM(qty * unit_price), 2), 0) FROM orderdetails WHERE order_id = ?)
              WHERE order_id = ?'
        );
        $stmt->bind_param('sii', $json, $order_id, $order_id);
        $stmt->execute();
        $stmt->close();
    }


    // Rejected orders (last 14 days) whose rejection email has not gone out yet
    public function getUnsentRejections($customer_id = null) {
        $since = date('Y-m-d H:i:s', strtotime('-14 days'));
        $sql = "SELECT order_id FROM orders WHERE (order_status = 'rejected' OR refused_items IS NOT NULL) AND email_sent = 0
                  AND order_status <> 'cancelled'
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

    // Orders still waiting for the automatic prescription check, oldest first
    public function getPendingOrderIds($limit) {
        $limit = max(1, (int)$limit);
        $result = $this->conn->query("SELECT order_id FROM orders WHERE order_status = 'pending_review' ORDER BY order_id LIMIT " . $limit);
        return array_map('intval', array_column($result->fetch_all(MYSQLI_ASSOC), 'order_id'));
    }

    // Marks a waiting order as "being checked now" so two requests never check it at once.
    // A claim older than 2 minutes counts as abandoned. Returns true if this request got it.
    public function claimPendingOrder($order_id) {
        $now = date('Y-m-d H:i:s');
        $stale = date('Y-m-d H:i:s', time() - 120);
        $stmt = $this->conn->prepare("UPDATE orders SET reviewed_at = ? WHERE order_id = ? AND order_status = 'pending_review' AND (reviewed_at IS NULL OR reviewed_at < ?)");
        $stmt->bind_param('sis', $now, $order_id, $stale);
        $stmt->execute();
        $claimed = $stmt->affected_rows === 1;
        $stmt->close();
        return $claimed;
    }

    // Cancels the customer's other UNPAID approved order placed in the same checkout
    // (within 10 seconds of this one), e.g. the multivitamin / OTC part of the cart.
    public function cancelSameCheckoutOrders($order_id, $note) {
        $stmt = $this->conn->prepare(
            "UPDATE orders o JOIN orders x ON x.order_id = ?
                SET o.order_status = 'cancelled', o.review_note = ?
              WHERE o.customer_id = x.customer_id AND o.order_id <> x.order_id
                AND o.order_status = 'approved'
                AND ABS(TIMESTAMPDIFF(SECOND, o.order_date, x.order_date)) <= 10"
        );
        $stmt->bind_param('is', $order_id, $note);
        $stmt->execute();
        $stmt->close();
    }

    // The customer's other orders placed in the same checkout (within 10 seconds)
    public function getSameCheckoutOrders($order_id) {
        $stmt = $this->conn->prepare(
            "SELECT o.order_id, o.invoice_no, o.order_status FROM orders o JOIN orders x ON x.order_id = ?
              WHERE o.customer_id = x.customer_id AND o.order_id <> x.order_id
                AND ABS(TIMESTAMPDIFF(SECOND, o.order_date, x.order_date)) <= 10
              ORDER BY o.order_id"
        );
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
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

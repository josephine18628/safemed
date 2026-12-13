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
require_once __DIR__ . '/../classes/OrderClass.php';

class OrderController {
    private $orderModel;

    public function __construct() {
        $this->orderModel = new OrderClass();
    }

    public function placeOrder($customer_id, $symptoms, $prescription, $decision) {
        return $this->orderModel->placeOrder($customer_id, $symptoms, $prescription, $decision);
    }

    public function systemDecide($order_id, $status, $note, $report) {
        return $this->orderModel->systemDecide($order_id, $status, $note, $report);
    }

    public function restoreCart($order_id, $refused = null) {
        return $this->orderModel->restoreCart($order_id, $refused);
    }

    public function removeRefusedItems($order_id, $refused) {
        return $this->orderModel->removeRefusedItems($order_id, $refused);
    }

    public function getUnsentRejections($customer_id = null) {
        return $this->orderModel->getUnsentRejections($customer_id === null ? null : (int)$customer_id);
    }

    public function getPendingOrderIds($limit) {
        return $this->orderModel->getPendingOrderIds($limit);
    }

    public function claimPendingOrder($order_id) {
        return $this->orderModel->claimPendingOrder($order_id);
    }

    public function cancelSameCheckoutOrders($order_id, $note) {
        return $this->orderModel->cancelSameCheckoutOrders($order_id, $note);
    }

    public function getSameCheckoutOrders($order_id) {
        return $this->orderModel->getSameCheckoutOrders($order_id);
    }

    public function markEmailSent($order_id) {
        return $this->orderModel->markEmailSent($order_id);
    }

    public function getOrderById($order_id) {
        return $this->orderModel->getOrderById($order_id);
    }

    // The order only if it belongs to this customer (stops customers opening other people's orders)
    public function getCustomerOrder($order_id, $customer_id) {
        $order = $this->orderModel->getOrderById($order_id);
        return ($order && (int)$order['customer_id'] === (int)$customer_id) ? $order : false;
    }

    public function getOrderByRef($reference) {
        return $this->orderModel->getOrderByRef($reference);
    }

    public function getPrescriptionImage($order_id) {
        return $this->orderModel->getPrescriptionImage($order_id);
    }

    public function getOrdersByCustomer($customer_id) {
        return $this->orderModel->getOrdersByCustomer($customer_id);
    }

    public function getOrdersByStatus($status) {
        return $this->orderModel->getOrdersByStatus($status);
    }

    public function countByStatus() {
        return $this->orderModel->countByStatus();
    }

    // Units of a medicine this customer ordered in the limit window, not counting $exclude_order
    public function recentQtyForReview($customer_id, $product_id, $exclude_order) {
        $since = date('Y-m-d H:i:s', strtotime('-' . QTY_LIMIT_WINDOW_DAYS . ' days'));
        return $this->orderModel->recentlyOrderedQty($customer_id, $product_id, $since, $exclude_order);
    }

    // $decision is 'approve' or 'reject'
    public function reviewOrder($order_id, $admin_id, $decision, $note) {
        $status = $decision === 'approve' ? 'approved' : 'rejected';
        return $this->orderModel->reviewOrder($order_id, $admin_id, $status, $note);
    }

    public function changeStatus($order_id, $from, $to) {
        return $this->orderModel->changeStatus($order_id, $from, $to);
    }

    public function cancelOrder($order_id, $customer_id) {
        return $this->orderModel->cancelOrder($order_id, $customer_id);
    }

    public function setFulfilment($order_id, $customer_id, $method, $address, $phone, $fee, $reference) {
        return $this->orderModel->setFulfilment($order_id, $customer_id, $method, $address, $phone, $fee, $reference);
    }

    public function markPaid($order_id, $customer_id, $amount, $reference) {
        return $this->orderModel->markPaid($order_id, $customer_id, $amount, $reference);
    }

    public function getRecentlyPurchased($customer_id, $limit = 4) {
        return $this->orderModel->getRecentlyPurchased($customer_id, $limit);
    }
}

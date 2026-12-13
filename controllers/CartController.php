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
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';

class CartController {
    private $cartModel;
    private $orderModel;
    private $productModel;

    public function __construct() {
        $this->cartModel = new CartClass();
        $this->orderModel = new OrderClass();
        $this->productModel = new ProductClass();
    }

    // ── The safety rule ─────────────────────────────────────
    // Most units of this medicine the customer may still have in the cart right now.
    // = the medicine's own limit (never above MAX_QTY_PER_MEDICINE, i.e. 4)
    //   minus what they already ordered in the last QTY_LIMIT_WINDOW_DAYS days.
    public function allowedQty($product, $customer_id) {
        $limit = min((int)$product['product_max_qty'], MAX_QTY_PER_MEDICINE);
        $since = date('Y-m-d H:i:s', strtotime('-' . QTY_LIMIT_WINDOW_DAYS . ' days'));
        $already = $this->orderModel->recentlyOrderedQty($customer_id, (int)$product['product_id'], $since);
        return max(0, $limit - $already);
    }

    // Returns null if $qty units are allowed, otherwise the message to show the customer
    public function qtyProblem($product, $qty, $customer_id) {
        $limit = min((int)$product['product_max_qty'], MAX_QTY_PER_MEDICINE);
        $allowed = $this->allowedQty($product, $customer_id);
        if ($qty <= $allowed) {
            return null;
        }
        $title = $product['product_title'];
        if ($allowed === 0) {
            return "For your safety you cannot order more \"$title\" right now: you already ordered the maximum of $limit in the last " . QTY_LIMIT_WINDOW_DAYS . ' days.';
        }
        if ($allowed < $limit) {
            return "For your safety you can only add $allowed more \"$title\" (limit $limit per " . QTY_LIMIT_WINDOW_DAYS . ' days, including your recent orders).';
        }
        return "For your safety the most \"$title\" you can buy is $limit. Large amounts of a medicine can be dangerous.";
    }

    // Checks every cart line again (used just before an order is placed)
    public function cartProblems($customer_id) {
        $problems = [];
        foreach ($this->cartModel->getCartItems($customer_id) as $item) {
            $product = $this->productModel->productById((int)$item['p_id']);
            $msg = $product ? $this->qtyProblem($product, (int)$item['qty'], $customer_id) : 'A medicine in your cart no longer exists.';
            if ($msg !== null) {
                $problems[] = $msg;
            }
        }
        return $problems;
    }

    public function cartHasPrescription($customer_id) {
        foreach ($this->cartModel->getCartItems($customer_id) as $item) {
            if ($item['product_type'] === 'prescription') {
                return true;
            }
        }
        return false;
    }

    // ── Plain cart operations ───────────────────────────────
    public function inCart($product_id, $customer_id) {
        return $this->cartModel->inCart($product_id, $customer_id);
    }

    public function cartQty($product_id, $customer_id) {
        return $this->cartModel->cartQty($product_id, $customer_id);
    }

    public function cartAddition($product_id, $qty, $ip, $customer_id) {
        return $this->cartModel->cartAddition($product_id, $qty, $ip, $customer_id);
    }

    public function getCartItems($customer_id) {
        return $this->cartModel->getCartItems($customer_id);
    }

    public function cartCount($customer_id) {
        return $this->cartModel->cartCount($customer_id);
    }

    public function cartTotal($customer_id) {
        return $this->cartModel->cartTotal($customer_id);
    }

    public function removeFromCart($product_id, $customer_id) {
        return $this->cartModel->removeFromCart($product_id, $customer_id);
    }

    public function updateQty($product_id, $new_qty, $customer_id) {
        return $this->cartModel->updateQty($product_id, $new_qty, $customer_id);
    }
}

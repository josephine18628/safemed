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
require_once __DIR__ . '/../classes/ProductClass.php';

class ProductController {
    private $productModel;

    public function __construct() {
        $this->productModel = new ProductClass();
    }

    // Checks the admin's product form. Returns ['data' => [...]] or ['error' => 'message'].
    public function validateProductForm($post) {
        $text = function ($key) use ($post) {
            $value = $post[$key] ?? '';
            return is_string($value) ? trim(strip_tags($value)) : '';
        };
        $title    = $text('product_title');
        $desc     = $text('product_desc');
        $keywords = $text('product_keywords');
        $type     = $text('product_type');
        $cat      = filter_var($post['product_cat'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $brand    = filter_var($post['product_brand'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $price    = filter_var($post['product_price'] ?? '', FILTER_VALIDATE_FLOAT);
        // The per-medicine limit can be 1, 2, 3 or 4 — never 5 or more
        $maxQty   = filter_var($post['product_max_qty'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => MAX_QTY_PER_MEDICINE]]);

        if ($title === '' || strlen($title) > 200) {
            return ['error' => 'Medicine name is required and must be 200 characters or less.'];
        }
        if ($price === false || $price <= 0 || $price > 1000000) {
            return ['error' => 'Enter a valid price greater than 0.'];
        }
        if (strlen($desc) > 500 || strlen($keywords) > 100) {
            return ['error' => 'Description must be 500 characters or less and keywords 100 or less.'];
        }
        if (!in_array($type, ['vitamin', 'otc', 'prescription'], true)) {
            return ['error' => 'Choose the medicine type.'];
        }
        if ($maxQty === false) {
            return ['error' => 'Maximum per customer must be a whole number from 1 to ' . MAX_QTY_PER_MEDICINE . '.'];
        }
        if (!$cat || !$brand || !$this->categoryById($cat) || !$this->brandById($brand)) {
            return ['error' => 'Choose a category and a brand that exist.'];
        }
        return ['data' => compact('title', 'desc', 'keywords', 'type', 'cat', 'brand', 'maxQty') + ['price' => round($price, 2)]];
    }

    public function addBrand($name) {
        return $this->productModel->addBrand($name);
    }

    public function getEveryBrand() {
        return $this->productModel->getEveryBrand();
    }

    public function updateBrand($id, $name) {
        return $this->productModel->updateBrand($id, $name);
    }

    public function brandById($id) {
        return $this->productModel->brandById($id);
    }

    public function addCategory($name) {
        return $this->productModel->addCategory($name);
    }

    public function getEveryCategory() {
        return $this->productModel->getEveryCategory();
    }

    public function updateCategory($id, $name) {
        return $this->productModel->updateCategory($id, $name);
    }

    public function categoryById($id) {
        return $this->productModel->categoryById($id);
    }

    public function addProduct($cat, $brand, $title, $price, $desc, $keywords, $type, $maxQty, $image, $mime) {
        return $this->productModel->addProduct($cat, $brand, $title, $price, $desc, $keywords, $type, $maxQty, $image, $mime);
    }

    public function updateProduct($id, $cat, $brand, $title, $price, $desc, $keywords, $type, $maxQty, $image, $mime) {
        return $this->productModel->updateProduct($id, $cat, $brand, $title, $price, $desc, $keywords, $type, $maxQty, $image, $mime);
    }

    public function productImage($id) {
        return $this->productModel->productImage($id);
    }

    public function productById($id) {
        return $this->productModel->productById($id);
    }

    public function getEveryProduct() {
        return $this->productModel->getEveryProduct();
    }

    public function getFeaturedProducts($limit = 8) {
        return $this->productModel->getFeaturedProducts($limit);
    }

    public function productsByCategory($cat_id) {
        return $this->productModel->productsByCategory($cat_id);
    }

    public function productsByBrand($brand_id) {
        return $this->productModel->productsByBrand($brand_id);
    }

    public function productsByType($type) {
        return $this->productModel->productsByType($type);
    }

    public function searchProducts($query) {
        return $this->productModel->searchProducts($query);
    }
}

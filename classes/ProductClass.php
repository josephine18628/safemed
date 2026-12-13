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
// classes/ProductClass.php — Model: all SQL for brands, categories and medicines (products).
require_once __DIR__ . '/../core/db_class.php';

class ProductClass extends Database {

    /* ---------------- Brands (manufacturers) ---------------- */

    public function addBrand($name) {
        $stmt = $this->conn->prepare('INSERT INTO brands (brand_name) VALUES (?)');
        $stmt->bind_param('s', $name);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getEveryBrand() {
        $result = $this->conn->query('SELECT * FROM brands ORDER BY brand_name ASC');
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function brandById($id) {
        $stmt = $this->conn->prepare('SELECT * FROM brands WHERE brand_id = ?');
        $stmt->bind_param('i', $id);
        return $this->fetchOne($stmt);
    }

    public function updateBrand($id, $name) {
        $stmt = $this->conn->prepare('UPDATE brands SET brand_name = ? WHERE brand_id = ?');
        $stmt->bind_param('si', $name, $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /* ---------------- Categories ---------------- */

    public function addCategory($name) {
        $stmt = $this->conn->prepare('INSERT INTO categories (cat_name) VALUES (?)');
        $stmt->bind_param('s', $name);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getEveryCategory() {
        $result = $this->conn->query('SELECT * FROM categories ORDER BY cat_name ASC');
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function categoryById($id) {
        $stmt = $this->conn->prepare('SELECT * FROM categories WHERE cat_id = ?');
        $stmt->bind_param('i', $id);
        return $this->fetchOne($stmt);
    }

    public function updateCategory($id, $name) {
        $stmt = $this->conn->prepare('UPDATE categories SET cat_name = ? WHERE cat_id = ?');
        $stmt->bind_param('si', $name, $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /* ---------------- Products (medicines) ---------------- */

    // Shared SELECT: every column EXCEPT the image bytes (they are large), plus a has_image flag
    // and the category and brand names.
    private $productSelect =
        'SELECT p.product_id, p.product_cat, p.product_brand, p.product_title, p.product_price,
                p.product_desc, p.product_keywords, p.product_type, p.product_max_qty,
                (p.product_image IS NOT NULL) AS has_image,
                c.cat_name, b.brand_name
           FROM products p
           JOIN categories c ON p.product_cat = c.cat_id
           JOIN brands b     ON p.product_brand = b.brand_id';

    // $image and $mime may be null (no picture)
    public function addProduct($cat, $brand, $title, $price, $desc, $keywords, $type, $maxQty, $image, $mime) {
        $stmt = $this->conn->prepare(
            'INSERT INTO products (product_cat, product_brand, product_title, product_price, product_desc,
                                   product_keywords, product_type, product_max_qty, product_image, product_image_mime)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('iisdsssiss', $cat, $brand, $title, $price, $desc, $keywords, $type, $maxQty, $image, $mime);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    // When $image is null the current picture is kept
    public function updateProduct($id, $cat, $brand, $title, $price, $desc, $keywords, $type, $maxQty, $image, $mime) {
        $stmt = $this->conn->prepare(
            'UPDATE products SET product_cat = ?, product_brand = ?, product_title = ?, product_price = ?,
                    product_desc = ?, product_keywords = ?, product_type = ?, product_max_qty = ?
              WHERE product_id = ?'
        );
        $stmt->bind_param('iisdsssii', $cat, $brand, $title, $price, $desc, $keywords, $type, $maxQty, $id);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok && $image !== null) {
            $stmt = $this->conn->prepare('UPDATE products SET product_image = ?, product_image_mime = ? WHERE product_id = ?');
            $stmt->bind_param('ssi', $image, $mime, $id);
            $ok = $stmt->execute();
            $stmt->close();
        }
        return $ok;
    }

    // Only the picture bytes and type (used by actions/show_image_action.php)
    public function productImage($id) {
        $stmt = $this->conn->prepare('SELECT product_image, product_image_mime FROM products WHERE product_id = ?');
        $stmt->bind_param('i', $id);
        return $this->fetchOne($stmt);
    }

    public function productById($id) {
        $stmt = $this->conn->prepare($this->productSelect . ' WHERE p.product_id = ?');
        $stmt->bind_param('i', $id);
        return $this->fetchOne($stmt);
    }

    public function getEveryProduct() {
        $result = $this->conn->query($this->productSelect . ' ORDER BY p.product_id DESC');
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getFeaturedProducts($limit = 8) {
        $stmt = $this->conn->prepare($this->productSelect . ' ORDER BY RAND() LIMIT ?');
        $stmt->bind_param('i', $limit);
        return $this->fetchAll($stmt);
    }

    public function productsByCategory($cat_id) {
        $stmt = $this->conn->prepare($this->productSelect . ' WHERE p.product_cat = ? ORDER BY p.product_title ASC');
        $stmt->bind_param('i', $cat_id);
        return $this->fetchAll($stmt);
    }

    public function productsByBrand($brand_id) {
        $stmt = $this->conn->prepare($this->productSelect . ' WHERE p.product_brand = ? ORDER BY p.product_title ASC');
        $stmt->bind_param('i', $brand_id);
        return $this->fetchAll($stmt);
    }

    public function productsByType($type) {
        $stmt = $this->conn->prepare($this->productSelect . ' WHERE p.product_type = ? ORDER BY p.product_title ASC');
        $stmt->bind_param('s', $type);
        return $this->fetchAll($stmt);
    }

    public function searchProducts($query) {
        // Lower-case both sides: TiDB compares text case-sensitively by default,
        // so "amoxicillin" would otherwise miss "Clavumed (Amoxicillin/Clavulanic Acid)".
        $like = '%' . mb_strtolower($query, 'UTF-8') . '%';
        $stmt = $this->conn->prepare(
            $this->productSelect . ' WHERE LOWER(p.product_title) LIKE ? OR LOWER(p.product_keywords) LIKE ? ORDER BY p.product_title ASC'
        );
        $stmt->bind_param('ss', $like, $like);
        return $this->fetchAll($stmt);
    }

    // Runs a prepared statement and always returns an array (never false).
    private function fetchAll($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    // Runs a prepared statement and returns one row, or null.
    private function fetchOne($stmt) {
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row;
    }
}

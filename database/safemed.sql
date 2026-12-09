-- ============================================================
-- SafeMed pharmacy e-commerce database
-- Works on MySQL 8, MariaDB (XAMPP) and TiDB Cloud (MySQL-compatible).
--
-- Two ways to load it:
--   1. On Render: open  https://YOUR-APP.onrender.com/database/install.php?key=YOUR_SETUP_KEY
--      (install.php runs this file for you and creates your admin account)
--   2. Locally (XAMPP): create a database called "safemed" in phpMyAdmin,
--      select it, then Import this file.
--
-- Tables are created only if they do not exist yet, so running it twice is safe.
-- Do not put a semicolon inside any text value in this file: install.php splits
-- the file into statements at each semicolon that ends a line.
-- ============================================================

SET NAMES utf8mb4;

-- ── brands (manufacturers) ──────────────────────────────────
CREATE TABLE IF NOT EXISTS `brands` (
  `brand_id` int(11) NOT NULL AUTO_INCREMENT,
  `brand_name` varchar(100) NOT NULL,
  PRIMARY KEY (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── categories ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `categories` (
  `cat_id` int(11) NOT NULL AUTO_INCREMENT,
  `cat_name` varchar(100) NOT NULL,
  PRIMARY KEY (`cat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── customer (user_role 1 = pharmacy admin, 2 = customer) ───
CREATE TABLE IF NOT EXISTS `customer` (
  `customer_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(50) NOT NULL,
  `customer_pass` varchar(150) NOT NULL,
  `customer_country` varchar(30) NOT NULL,
  `customer_city` varchar(30) NOT NULL,
  `customer_contact` varchar(15) NOT NULL,
  `user_role` int(11) NOT NULL DEFAULT 2,
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `customer_email` (`customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── products (medicines) ────────────────────────────────────
-- product_type: vitamin = multivitamin/supplement, otc = over the counter,
--               prescription = prescription-only medicine
-- product_max_qty: most units of this medicine one customer may order
--                  (1 to 4, because 5 or more is never allowed)
-- The image is stored inside the database (not in a folder) because
-- Render's free web services wipe uploaded files on every restart.
CREATE TABLE IF NOT EXISTS `products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_cat` int(11) NOT NULL,
  `product_brand` int(11) NOT NULL,
  `product_title` varchar(200) NOT NULL,
  `product_price` double NOT NULL,
  `product_desc` varchar(500) DEFAULT NULL,
  `product_keywords` varchar(100) DEFAULT NULL,
  `product_type` enum('vitamin','otc','prescription') NOT NULL DEFAULT 'otc',
  `product_max_qty` tinyint(4) NOT NULL DEFAULT 4,
  `product_image` mediumblob DEFAULT NULL,
  `product_image_mime` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`product_id`),
  KEY `product_cat` (`product_cat`),
  KEY `product_brand` (`product_brand`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`product_cat`) REFERENCES `categories` (`cat_id`),
  CONSTRAINT `products_ibfk_2` FOREIGN KEY (`product_brand`) REFERENCES `brands` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── cart (one row per customer per medicine) ────────────────
CREATE TABLE IF NOT EXISTS `cart` (
  `p_id` int(11) NOT NULL,
  `ip_add` varchar(50) NOT NULL,
  `c_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`c_id`, `p_id`),
  KEY `p_id` (`p_id`),
  CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`p_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`c_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── orders ──────────────────────────────────────────────────
-- order_status moves through:
--   approved -> paid -> ready -> completed   (OTC/vitamins: approved at once,
--                                             prescriptions: approved by the automatic check)
--   rejected                                  (automatic check or pharmacist said no; customer is emailed)
--   pending_review -> approved / rejected     (only when the automatic check is unsure or unavailable)
--   pending_review / approved -> cancelled    (customer cancelled before paying)
-- review_source: 'system' (automatic) or 'pharmacist'. ai_report: what the scan found (JSON).
CREATE TABLE IF NOT EXISTS `orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `invoice_no` int(11) NOT NULL,
  `order_date` datetime NOT NULL,
  `order_status` varchar(30) NOT NULL DEFAULT 'pending_review',
  `symptoms` text DEFAULT NULL,
  `review_note` varchar(500) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_source` varchar(20) DEFAULT NULL,
  `ai_report` text DEFAULT NULL,
  `email_sent` tinyint(1) NOT NULL DEFAULT 0,
  `refused_items` text DEFAULT NULL,
  `fulfilment` varchar(10) DEFAULT NULL,
  `delivery_address` varchar(255) DEFAULT NULL,
  `delivery_phone` varchar(15) DEFAULT NULL,
  `delivery_fee` double NOT NULL DEFAULT 0,
  `subtotal` double NOT NULL DEFAULT 0,
  `payment_ref` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`order_id`),
  KEY `customer_id` (`customer_id`),
  KEY `order_status` (`order_status`),
  UNIQUE KEY `payment_ref` (`payment_ref`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── orderdetails (unit_price is saved so later price changes do not alter old orders)
CREATE TABLE IF NOT EXISTS `orderdetails` (
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `unit_price` double NOT NULL,
  PRIMARY KEY (`order_id`, `product_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `orderdetails_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  CONSTRAINT `orderdetails_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── prescriptions (image of the doctor-signed prescription) ─
CREATE TABLE IF NOT EXISTS `prescriptions` (
  `presc_id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `doctor_name` varchar(100) NOT NULL,
  `facility` varchar(150) DEFAULT NULL,
  `image_data` mediumblob NOT NULL,
  `image_mime` varchar(30) NOT NULL,
  `uploaded_at` datetime NOT NULL,
  PRIMARY KEY (`presc_id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── payment ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `payment` (
  `pay_id` int(11) NOT NULL AUTO_INCREMENT,
  `amt` double NOT NULL,
  `customer_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `currency` varchar(5) NOT NULL,
  `payment_date` datetime NOT NULL,
  `reference` varchar(100) NOT NULL,
  PRIMARY KEY (`pay_id`),
  KEY `customer_id` (`customer_id`),
  UNIQUE KEY `pay_order` (`order_id`),
  CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`),
  CONSTRAINT `payment_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Starter data (only added when the tables are empty)
-- ============================================================
INSERT INTO `categories` (`cat_name`)
SELECT * FROM (
  SELECT 'Multivitamins and Supplements' UNION ALL
  SELECT 'Pain and Fever' UNION ALL
  SELECT 'Cold, Cough and Flu' UNION ALL
  SELECT 'Allergy' UNION ALL
  SELECT 'Digestive Health' UNION ALL
  SELECT 'Antibiotics' UNION ALL
  SELECT 'Chronic Care'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `categories`);

INSERT INTO `brands` (`brand_name`)
SELECT * FROM (
  SELECT 'Ernest Chemists' UNION ALL
  SELECT 'Kinapharma' UNION ALL
  SELECT 'Tobinco' UNION ALL
  SELECT 'Danadams' UNION ALL
  SELECT 'GSK' UNION ALL
  SELECT 'Pfizer' UNION ALL
  SELECT 'Bayer'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `brands`);

INSERT INTO `products` (`product_cat`, `product_brand`, `product_title`, `product_price`, `product_desc`, `product_keywords`, `product_type`, `product_max_qty`)
SELECT c.cat_id, b.brand_id, s.title, s.price, s.descr, s.kw, s.ptype, s.maxq
FROM (
  SELECT 'Multivitamins and Supplements' AS cat, 'Bayer' AS brand, 'Daily Multivitamin Tablets (30)' AS title, 85.00 AS price, 'One tablet a day after a meal. Supports general health and energy.' AS descr, 'vitamin, multivitamin, energy' AS kw, 'vitamin' AS ptype, 4 AS maxq UNION ALL
  SELECT 'Multivitamins and Supplements', 'Ernest Chemists', 'Vitamin C 1000mg Effervescent (20)', 45.00, 'Dissolve one tablet in water once a day.', 'vitamin c, immunity', 'vitamin', 4 UNION ALL
  SELECT 'Pain and Fever', 'Ernest Chemists', 'Paracetamol 500mg Tablets (Pack of 24)', 15.00, 'For mild to moderate pain and fever. Adults: 1 to 2 tablets every 4 to 6 hours. Do not take more than 8 tablets in 24 hours.', 'paracetamol, pain, fever, headache', 'otc', 4 UNION ALL
  SELECT 'Pain and Fever', 'Kinapharma', 'Ibuprofen 400mg Tablets (Pack of 24)', 22.00, 'Anti-inflammatory pain relief. Take with food. Not for people with stomach ulcers.', 'ibuprofen, pain, inflammation', 'otc', 2 UNION ALL
  SELECT 'Cold, Cough and Flu', 'Danadams', 'Cough Syrup 100ml', 30.00, 'Soothing relief for dry and chesty coughs.', 'cough, syrup, cold', 'otc', 2 UNION ALL
  SELECT 'Allergy', 'Tobinco', 'Loratadine 10mg Tablets (Pack of 10)', 18.00, 'Non-drowsy relief from hay fever and allergies.', 'allergy, loratadine, sneezing', 'otc', 4 UNION ALL
  SELECT 'Antibiotics', 'GSK', 'Amoxicillin 500mg Capsules (Pack of 21)', 60.00, 'Antibiotic. Prescription only. Finish the full course your doctor prescribed.', 'amoxicillin, antibiotic, infection', 'prescription', 1 UNION ALL
  SELECT 'Chronic Care', 'Pfizer', 'Amlodipine 5mg Tablets (Pack of 28)', 55.00, 'For high blood pressure. Prescription only.', 'amlodipine, blood pressure, hypertension', 'prescription', 2
) AS s
JOIN `categories` c ON c.cat_name = s.cat
JOIN `brands` b ON b.brand_name = s.brand
WHERE NOT EXISTS (SELECT 1 FROM `products`);

-- Every email the site tries to send (customer refusals, approvals, tests), for the admin page
CREATE TABLE IF NOT EXISTS `email_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sent_at` datetime NOT NULL,
  `to_email` varchar(100) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `ok` tinyint(1) NOT NULL DEFAULT 0,
  `detail` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`)
);

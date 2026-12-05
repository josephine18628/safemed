<?php
// Sends a medicine's picture to the browser. Pictures are kept in the database
// (Render's free disk is wiped on every restart, so a folder would lose them).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
session_write_close();   // images do not need the session; this lets them load in parallel

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$row = $id ? (new ProductController())->productImage($id) : null;

if (!$row || $row['product_image'] === null) {
    http_response_code(404);
    exit;
}

ob_end_clean();   // throw away anything buffered so only the image bytes are sent
header('Content-Type: ' . $row['product_image_mime']);
header('Content-Length: ' . strlen($row['product_image']));
header('Cache-Control: public, max-age=3600');
header('X-Content-Type-Options: nosniff');
echo $row['product_image'];
exit;

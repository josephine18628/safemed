<?php
// Shows a prescription picture. Private medical data: only the pharmacy admin
// and the customer who uploaded it may open it.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_login();

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$controller = new OrderController();
$order = $orderId ? $controller->getOrderById($orderId) : false;

if (!$order || (!is_admin() && (int)$order['customer_id'] !== (int)$_SESSION['customer_id'])) {
    http_response_code(404);
    exit('Not found.');
}
$image = $controller->getPrescriptionImage($orderId);
if (!$image) {
    http_response_code(404);
    exit('Not found.');
}

ob_end_clean();
header('Content-Type: ' . $image['image_mime']);
header('Content-Length: ' . strlen($image['image_data']));
header('Cache-Control: private, no-store');   // never kept in shared caches
header('X-Content-Type-Options: nosniff');
echo $image['image_data'];
exit;

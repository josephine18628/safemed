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
// Runs the automatic prescription check for one order that is "Checking your prescription".
// Called in the background (fetch) by the order page, My orders and the admin Orders page,
// so no page has to wait for the AI. Returns JSON: {"status": "...", "done": true|false}.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../controllers/OrderController.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_logged_in()
    || !hash_equals($_SESSION['csrf_token'] ?? '', (string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    echo json_encode(['status' => 'forbidden', 'done' => true]);
    exit;
}
$orderId = (int)($_POST['order_id'] ?? 0);
$controller = new OrderController();
$order = $controller->getOrderById($orderId);
$isAdmin = is_admin();
if (!$order || (!$isAdmin && (int)$order['customer_id'] !== (int)$_SESSION['customer_id'])) {
    http_response_code(404);
    echo json_encode(['status' => 'not_found', 'done' => true]);
    exit;
}
// The customer watching their own order page does not need an "approved" email as well
$watching = !$isAdmin && !empty($_POST['watching']);
session_write_close();   // let the customer keep browsing while the AI works
@set_time_limit(180);

$status = recheck_pending_order($orderId, !$watching);
echo json_encode(['status' => $status, 'done' => $status !== 'pending_review']);

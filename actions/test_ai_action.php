<?php
// Admin button: "Test the prescription check". Sends Claude a tiny message and shows the result,
// so the admin can see at once whether the key, credit and model name work.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/helpers.php';
require_admin();
check_csrf('../views/admin/orders.php');

$result = claude_request([['type' => 'text', 'text' => 'Reply with the single word OK.']], 10);
if ($result['ok']) {
    $_SESSION['success'] = 'The automatic prescription check is working.';
} else {
    $_SESSION['error'] = 'The automatic prescription check is NOT working: ' . $result['error'];
}
redirect('../views/admin/orders.php');

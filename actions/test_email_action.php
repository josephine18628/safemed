<?php
// Admin button: "Send a test email". Sends a short email to the logged-in admin's own address,
// so the admin can see at once whether customer emails (rejections, refusals) can be delivered.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/helpers.php';
require_admin();
check_csrf('../views/admin/orders.php');

$to = $_SESSION['customer_email'];
if (BREVO_API_KEY === '' || MAIL_FROM_EMAIL === '') {
    $_SESSION['error'] = 'Emails are switched off: add BREVO_API_KEY and MAIL_FROM_EMAIL in Render → Environment, then redeploy.';
} elseif (send_email($to, $_SESSION['customer_name'] ?? 'SafeMed admin', 'SafeMed test email', "This is a test email from SafeMed.\nIf you can read this, customer emails are working.")) {
    $_SESSION['success'] = 'Test email sent to ' . $to . '. If it is not in the inbox within a minute, check the spam folder, and check that ' . MAIL_FROM_EMAIL . ' is a verified sender in Brevo.';
} else {
    $_SESSION['error'] = 'The test email could not be sent. Check that BREVO_API_KEY is correct and that ' . MAIL_FROM_EMAIL . ' is a verified sender in Brevo (Brevo → Senders). The exact error is in Render → Logs.';
}
redirect('../views/admin/orders.php');

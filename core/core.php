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
// core/core.php — included once at the top of every page and action.

// Hold page output until the end, so a stray blank line in an included file
// can never stop header('Location: ...') redirects from working.
ob_start();
date_default_timezone_set('Africa/Accra');

// Error logger: errors never show on screen.
// Locally they go to error/error.log. On Render they go to the service's "Logs" tab.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
if (!getenv('RENDER')) {
    ini_set('error_log', __DIR__ . '/../error/error.log');
}

require_once __DIR__ . '/db_cred.php';
require_once __DIR__ . '/db_class.php';

// ── Safety net for errors nobody caught ─────────────────────
// Instead of a blank "500" page, show a friendly message and write the details to the log.
// Error 1146 = "table doesn't exist": the database is connected but install.php was not run yet.
set_exception_handler(function ($e) {
    error_log('Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $notSetUp = $e instanceof mysqli_sql_exception && (int)$e->getCode() === 1146;
    // 200 while waiting for setup, so Render's health check still lets the site go live
    http_response_code($notSetUp ? 200 : 500);
    $title = $notSetUp ? 'SafeMed is being set up' : 'Something went wrong';
    $text  = $notSetUp
        ? 'The pharmacy database is connected, but its tables have not been created yet. Please check back shortly.'
        : 'Sorry, something went wrong on our side. Please try again in a moment.';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . $title . '</title></head><body style="font-family:system-ui,sans-serif;background:#f0fdfa;color:#12312e;'
       . 'display:flex;align-items:center;justify-content:center;min-height:90vh;margin:0"><div style="background:#fff;padding:2rem;'
       . 'border-radius:12px;max-width:460px;text-align:center"><h1 style="color:#0b4f4a">' . $title . '</h1><p>' . $text . '</p></div></body></html>';
});

// ── Is this request using HTTPS? (Render sits behind a proxy that sets X-Forwarded-Proto)
function is_https() {
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    return strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),   // cookie only travels over HTTPS on Render
        'httponly' => true,         // JavaScript cannot read the session cookie
        'samesite' => 'Lax',        // still sent when Paystack redirects the customer back
    ]);
    session_start();
}

// ── Pharmacy safety rules ───────────────────────────────────
// A customer may never get 5 or more units of the same medicine. The limit counts what is
// in the cart PLUS what they ordered in the last QTY_LIMIT_WINDOW_DAYS days, so the rule
// cannot be dodged by splitting a large amount into several small orders.
define('MAX_QTY_PER_MEDICINE', 4);
define('QTY_LIMIT_WINDOW_DAYS', 7);
define('DELIVERY_FEE', 20.00);   // GH₵ added when the customer chooses home delivery
define('CURRENCY', 'GHS');
define('MAX_UPLOAD_BYTES', 4 * 1024 * 1024);   // prescription / product image: 4 MB

// ROOT_PREFIX is the relative URL prefix that leads from the current page back to the project root:
// ''  for index.php,  '../'  for views/*.php and actions/*.php,  '../../'  for views/admin/*.php and views/account/*.php.
$scriptDir = realpath(dirname($_SERVER['SCRIPT_FILENAME']));
$rootDir   = realpath(__DIR__ . '/..');
$depth     = 0;
if ($scriptDir && $rootDir && strpos($scriptDir, $rootDir) === 0) {
    $relative = trim(str_replace('\\', '/', substr($scriptDir, strlen($rootDir))), '/');
    $depth = ($relative === '') ? 0 : substr_count($relative, '/') + 1;
}
define('ROOT_PREFIX', str_repeat('../', $depth));
define('ROOT_DEPTH', $depth);
unset($scriptDir, $rootDir, $depth, $relative);

// Full address of the site root, e.g. https://safemed.onrender.com/ — Paystack needs a full
// address to send the customer back to after paying.
function base_url() {
    if (APP_URL !== '') {
        return APP_URL . '/';
    }
    $scheme = is_https() ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path   = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    for ($i = 0; $i < ROOT_DEPTH; $i++) {
        $path = dirname($path);
    }
    $path = rtrim(str_replace('\\', '/', $path), '/');
    return $scheme . '://' . $host . $path . '/';
}

// The visitor's IP address (on Render the real one is the first entry of X-Forwarded-For)
function get_ip() {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $first = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) {
            return $first;
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function redirect($url) {
    header('Location: ' . page_url($url));
    exit;
}

// Turns a link written relative to the current PHP file (e.g. '../views/cart.php') into an
// absolute address. With clean addresses switched on (.htaccess), page files are shown
// without "views/" and ".php": /views/account/order_details.php?x=1 -> /account/order_details?x=1
function page_url($url) {
    if (preg_match('#^(https?:)?//#', $url) || $url === '' || $url[0] === '/') {
        $absolute = $url;
    } else {
        // resolve against the real folder of the running script, not the (clean) address
        $parts = explode('/', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/' . $url);
        $out = [];
        foreach ($parts as $part) {
            if ($part === '..') {
                array_pop($out);
            } elseif ($part !== '.') {
                $out[] = $part;
            }
        }
        $absolute = implode('/', $out);
        if ($absolute === '' || $absolute[0] !== '/') {
            $absolute = '/' . $absolute;
        }
    }
    if (clean_urls_on()) {
        $absolute = preg_replace('#/views/([^?\#]+?)\.php(?=$|[?\#])#', '/$1', $absolute);
        $absolute = preg_replace('#/index\.php(?=$|[?\#])#', '/', $absolute);
    }
    return $absolute;
}

// Rewrites every page link in a finished HTML page (href/action) to its clean address, so
// browsers never request the old /views/....php form (which some may remember a wrong
// redirect for). Links to actions/, css/, images/ and other real files are left alone.
function clean_links_in_html($html) {
    if (!clean_urls_on()) {
        return $html;
    }
    return preg_replace_callback('#\b(href|action)="([^"]*?\.php(?:\?[^"]*)?)"#', function ($m) {
        $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        return $m[1] . '="' . htmlspecialchars(page_url($url), ENT_QUOTES, 'UTF-8') . '"';
    }, $html);
}

function clean_urls_on() {
    return !empty($_SERVER['CLEAN_URLS']) || !empty($_SERVER['REDIRECT_CLEAN_URLS']);
}

function is_logged_in() {
    return isset($_SESSION['customer_id']);
}

function is_admin() {
    return isset($_SESSION['user_role']) && (int)$_SESSION['user_role'] === 1;
}

function require_login() {
    if (!is_logged_in()) {
        $_SESSION['error'] = 'Please log in first.';
        redirect(ROOT_PREFIX . 'views/login.php');
    }
}

function require_admin() {
    if (!is_admin()) {
        $_SESSION['error'] = 'You must be a pharmacy administrator to view that page.';
        redirect(ROOT_PREFIX . 'index.php');
    }
}

// ── Admin ID check ──────────────────────────────────────────
// Returns null if the Admin ID is right, otherwise an error message.
// Used by the registration form. After 5 wrong tries the browser session is locked out for 15 minutes (stops guessing).
function check_admin_id($given) {
    if (ADMIN_ID === '') {
        return 'Admin access is switched off: the ADMIN_ID setting is missing on the server.';
    }
    $fails = $_SESSION['admin_id_fails'] ?? ['count' => 0, 'since' => time()];
    if ($fails['count'] >= 5 && time() - $fails['since'] < 15 * 60) {
        return 'Too many wrong Admin IDs. Try again in 15 minutes.';
    }
    if (!is_string($given) || !hash_equals(ADMIN_ID, trim($given))) {
        if (time() - $fails['since'] >= 15 * 60) {
            $fails = ['count' => 0, 'since' => time()];
        }
        $fails['count']++;
        $_SESSION['admin_id_fails'] = $fails;
        return 'The Admin ID is not correct.';
    }
    unset($_SESSION['admin_id_fails']);
    return null;
}

// ── CSRF protection: every POST form carries a secret token that only this session knows,
// so another website cannot submit forms (e.g. "approve order") on the admin's behalf.
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

// Call at the top of every POST action. Stops the request if the token is missing or wrong.
function check_csrf($back) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        exit('Invalid request method.');
    }
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        $_SESSION['error'] = 'Your session expired. Please try again.';
        redirect($back);
    }
}

// ── Small display helpers ───────────────────────────────────
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function money($amount) {
    return '<span class="money">GH&#8373; ' . number_format((float)$amount, 2) . '</span>';
}

// Shows (then clears) the success / error message saved by the last action
function show_messages() {
    foreach (['success' => 'success-message', 'error' => 'error-message'] as $key => $class) {
        if (isset($_SESSION[$key])) {
            echo '<p class="' . $class . '">' . e($_SESSION[$key]) . '</p>';
            unset($_SESSION[$key]);
        }
    }
}

function type_label($type) {
    $labels = ['vitamin' => 'Multivitamin', 'otc' => 'Over the counter', 'prescription' => 'Prescription only'];
    return $labels[$type] ?? $type;
}

function status_label($status) {
    $labels = [
        'pending_review' => 'Checking your prescription',
        'approved'       => 'Approved — choose delivery or pickup and pay',
        'rejected'       => 'Not approved (see reason)',
        'cancelled'      => 'Cancelled',
        'paid'           => 'Paid — being prepared',
        'ready'          => 'Ready (out for delivery / ready for pickup)',
        'completed'      => 'Completed',
    ];
    return $labels[$status] ?? $status;
}

// Product image URL (images live in the database, see actions/show_image_action.php)
function product_image_url($product_id) {
    return ROOT_PREFIX . 'actions/show_image_action.php?id=' . (int)$product_id;
}

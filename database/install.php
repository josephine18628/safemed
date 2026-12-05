<?php
// database/install.php — one-time setup page for a fresh database (e.g. TiDB Cloud on Render).
// 1. Creates every table from safemed.sql (skips tables that already exist) and adds starter data.
// 2. Creates the first pharmacy ADMIN account.
//
// It is locked: it only works when the SETUP_KEY environment variable is set and the
// same key is in the address:  /database/install.php?key=YOUR_SETUP_KEY
// After setup, DELETE the SETUP_KEY variable on Render so this page switches itself off.

require_once __DIR__ . '/../core/core.php';

$setupKey = env_value('SETUP_KEY');
$given    = $_GET['key'] ?? ($_POST['key'] ?? '');
if ($setupKey === '' || !is_string($given) || !hash_equals($setupKey, $given)) {
    http_response_code(404);
    exit('Not found.');
}

$db   = new Database();
$conn = $db->getConnection();
$log  = [];
$errors = [];

// ── Step 1: create tables + starter data ───────────────────
if (isset($_POST['run_schema'])) {
    $sql = file_get_contents(__DIR__ . '/safemed.sql');
    // Remove "-- comment" lines, then split into statements at each ";" that ends a line
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = preg_split('/;\s*$/m', $sql);
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        try {
            $conn->query($statement);
            $log[] = 'OK: ' . substr(preg_replace('/\s+/', ' ', $statement), 0, 70) . '...';
        } catch (Throwable $ex) {
            $errors[] = 'FAILED: ' . substr(preg_replace('/\s+/', ' ', $statement), 0, 70) . '... → ' . $ex->getMessage();
        }
    }
}

// ── Step 2: create the admin account ───────────────────────
if (isset($_POST['make_admin'])) {
    $name  = trim(strip_tags($_POST['name'] ?? ''));
    $email = trim(strip_tags($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 50) {
        $errors[] = 'Enter a name and a valid email (50 characters max).';
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $pass)) {
        $errors[] = 'Password needs 8+ characters, including a letter, a number and a symbol.';
    } else {
        try {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            // If the email already exists it is promoted to admin; otherwise a new admin is created
            $stmt = $conn->prepare("INSERT INTO customer (customer_name, customer_email, customer_pass, customer_country, customer_city, customer_contact, user_role)
                                    VALUES (?, ?, ?, 'Ghana', 'Accra', '+233000000000', 1)
                                    ON DUPLICATE KEY UPDATE user_role = 1, customer_pass = VALUES(customer_pass)");
            $stmt->bind_param('sss', $name, $email, $hash);
            $stmt->execute();
            $stmt->close();
            $log[] = 'Admin account ready for ' . $email . '. You can now log in.';
        } catch (Throwable $ex) {
            $errors[] = 'Could not create the admin: ' . $ex->getMessage() . ' (did you run step 1 first?)';
        }
    }
}

// Which tables exist right now?
$tables = [];
foreach ($conn->query('SHOW TABLES')->fetch_all() as $row) {
    $tables[] = $row[0];
}
$keyField = '<input type="hidden" name="key" value="' . e($given) . '">';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SafeMed setup</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<main>
    <h1>SafeMed one-time setup</h1>
    <p>Connected to database <strong><?= e(DB_NAME) ?></strong> on <strong><?= e(DB_HOST) ?></strong>.
       Tables found: <?= $tables ? e(implode(', ', $tables)) : 'none yet' ?>.</p>

    <?php foreach ($errors as $msg): ?><p class="error-message"><?= e($msg) ?></p><?php endforeach; ?>
    <?php if ($log): ?>
        <div class="success-message"><?php foreach ($log as $msg): ?><div><?= e($msg) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <section class="checkout-box">
        <h2>Step 1 — Create the tables and starter medicines</h2>
        <p>Safe to run more than once: existing tables and data are left alone.</p>
        <form method="POST"><?= $keyField ?><button type="submit" name="run_schema" value="1">Create tables</button></form>
    </section>

    <section class="checkout-box">
        <h2>Step 2 — Create the pharmacy admin account</h2>
        <form method="POST" class="admin-form">
            <?= $keyField ?>
            <div class="form-group"><label>Full name</label><input type="text" name="name" required maxlength="100"></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" required maxlength="50"></div>
            <div class="form-group"><label>Password (8+ characters, with a letter, a number and a symbol)</label><input type="password" name="password" required></div>
            <button type="submit" name="make_admin" value="1">Create admin</button>
        </form>
    </section>

    <p class="meta">When you are done: delete the <code>SETUP_KEY</code> environment variable on Render. This page then answers "Not found".
       <a href="../index.php">Go to the shop &rarr;</a></p>
</main>
</body>
</html>

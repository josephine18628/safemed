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
// core/db_cred.php — database (TiDB Cloud) and Paystack settings.
//
// On Render you type these in: Dashboard -> your web service -> Environment.
// On your own computer (XAMPP) put them in core/env_local.php instead
// (that file is listed in .gitignore, so it never reaches GitHub).

if (is_file(__DIR__ . '/env_local.php')) {
    require_once __DIR__ . '/env_local.php';   // fills $LOCAL_ENV for local testing
}

// Reads a setting: the real environment variable first, then env_local.php, then the default.
function env_value($name, $default = '') {
    global $LOCAL_ENV;
    $value = getenv($name);
    if ($value !== false && $value !== '') {
        return $value;
    }
    if (isset($LOCAL_ENV[$name]) && $LOCAL_ENV[$name] !== '') {
        return $LOCAL_ENV[$name];
    }
    return $default;
}

if (!defined('DB_HOST')) {
    // ── TiDB Cloud Starter (the ONLY database SafeMed uses) ──
    // Instance: SafeMed (ID 10559190293771899388), database: safemed.
    // Host and username are not secret, so they are written here.
    // The PASSWORD is secret: it is never written in code. Put it in
    //   - Render: Dashboard -> Environment -> DB_PASS
    //   - your laptop: core/env_local.php (kept off GitHub by .gitignore)
    // There is deliberately NO fallback to localhost/XAMPP or the school server.
    define('DB_HOST', env_value('DB_HOST', 'gateway01.eu-central-1.prod.aws.tidbcloud.com'));
    define('DB_PORT', (int)env_value('DB_PORT', '4000'));        // TiDB's port (MySQL uses 3306)
    define('DB_USER', env_value('DB_USER', '3VgRQaw45jNzqsR.root'));
    define('DB_PASS', env_value('DB_PASS'));
    define('DB_NAME', env_value('DB_NAME', 'safemed'));
    // TiDB Cloud only accepts encrypted (TLS) connections, so this is on by default
    define('DB_SSL', strtolower(env_value('DB_SSL', 'true')) === 'true');
    // Certificate file used to check TiDB's identity. Leave empty on Render (Linux has one built in).
    // On Windows/XAMPP: C:/xampp/php/extras/ssl/cacert.pem
    define('DB_SSL_CA', env_value('DB_SSL_CA'));

    // Secret Admin ID: typed in the optional Admin ID box when REGISTERING to make the account an admin.
    // Admins then log in with just email and password.
    // Set it on Render (Environment -> ADMIN_ID) and in core/env_local.php. Never in GitHub.
    define('ADMIN_ID', env_value('ADMIN_ID'));

    // Automatic prescription check (Claude vision API). Without a key, prescription
    // orders fall back to a pharmacist check instead of being decided automatically.
    define('ANTHROPIC_API_KEY', env_value('ANTHROPIC_API_KEY'));
    define('PRESCRIPTION_AI_MODEL', env_value('PRESCRIPTION_AI_MODEL', 'claude-sonnet-5-5'));
    // Google AI Studio (Gemini) key: another engine for the prescription check.
    // Set GEMINI_API_KEY in Render → Environment (never in this file). GEMINI_MODEL is optional.
    define('GEMINI_API_KEY', env_value('GEMINI_API_KEY'));
    define('GEMINI_MODEL', env_value('GEMINI_MODEL'));

    // Emails to customers (Brevo email API over HTTPS; Render's free plan blocks SMTP ports)
    define('BREVO_API_KEY', env_value('BREVO_API_KEY'));
    // Mailjet: a free alternative to Brevo (200 emails a day, no card). Use either one.
    // Gmail relay (tools/gmail_relay.gs deployed as a Google Apps Script web app): emails are
    // sent from your own Gmail account, so Gmail trusts them. Preferred over Mailjet/Brevo.
    define('GOOGLE_SCRIPT_URL', env_value('GOOGLE_SCRIPT_URL'));
    define('GOOGLE_SCRIPT_SECRET', env_value('GOOGLE_SCRIPT_SECRET'));
    define('MAILJET_API_KEY', env_value('MAILJET_API_KEY'));
    define('MAILJET_SECRET_KEY', env_value('MAILJET_SECRET_KEY'));
    define('MAIL_FROM_EMAIL', env_value('MAIL_FROM_EMAIL'));
    define('MAIL_FROM_NAME', env_value('MAIL_FROM_NAME', 'SafeMed Pharmacy'));

    define('PAYSTACK_PUBLIC_KEY', env_value('PAYSTACK_PUBLIC_KEY'));
    define('PAYSTACK_SECRET_KEY', env_value('PAYSTACK_SECRET_KEY'));

    // Full public address of the site, e.g. https://safemed.onrender.com (no slash at the end).
    // Optional: if it is empty the site works it out from the request.
    define('APP_URL', rtrim(env_value('APP_URL'), '/'));
}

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
// core/db_class.php — opens the MySQL connection. Every class in classes/ extends this.
require_once __DIR__ . '/db_cred.php';

class Database {
    protected $conn;
    // One connection is shared by every model in a request (cloud databases limit connections)
    private static $shared = null;

    public function __construct() {
        if (self::$shared !== null) {
            $this->conn = self::$shared;
            return;
        }
        // Throw exceptions on SQL errors so try/catch blocks (e.g. transactions) can roll back
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        // Stop with a clear message if the TiDB details were never filled in
        if (strpos(DB_HOST, 'GOES_HERE') !== false || strpos(DB_USER, 'GOES_HERE') !== false || DB_PASS === '') {
            error_log('TiDB settings missing: set DB_HOST, DB_USER and DB_PASS (see core/db_cred.php).');
            http_response_code(500);
            die('SafeMed is not connected to its TiDB database yet: DB_HOST, DB_USER or DB_PASS is missing.');
        }
        try {
            $this->conn = mysqli_init();
            $flags = 0;
            if (DB_SSL) {
                // Cloud databases (TiDB Cloud) only accept encrypted connections.
                // The CA file below comes with the Docker image used on Render.
                $ca = DB_SSL_CA !== '' ? DB_SSL_CA
                    : (is_file('/etc/ssl/certs/ca-certificates.crt') ? '/etc/ssl/certs/ca-certificates.crt' : null);
                $this->conn->ssl_set(null, null, $ca, null, null);
                $flags = MYSQLI_CLIENT_SSL;
            }
            $this->conn->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT, null, $flags);
            $this->conn->set_charset('utf8mb4');
            self::$shared = $this->conn;
        } catch (Throwable $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            die('SafeMed could not connect to its database. Please try again shortly.');
        }
        self::ensureTables($this->conn);
    }

    // ── Automatic setup ─────────────────────────────────────
    // The first time the site runs against an empty database (e.g. a new TiDB database),
    // this creates every table from database/safemed.sql and adds the starter medicines.
    // A small marker file remembers that the check passed, so later requests skip it.
    private static function ensureTables($conn) {
        $marker = sys_get_temp_dir() . '/safemed_tables_v4_' . md5(DB_HOST . DB_NAME);
        if (is_file($marker)) {
            return;
        }
        // 'payment' is the last table in safemed.sql, so if it exists, all of them do
        if ($conn->query("SHOW TABLES LIKE 'payment'")->num_rows === 0) {
            error_log('SafeMed: tables missing, creating them from database/safemed.sql');
            self::runSqlFile($conn, __DIR__ . '/../database/safemed.sql');
        }
        // Version 2 columns (automatic prescription check + rejection emails).
        // Added here so a database created by the first version is upgraded in place.
        $newColumns = [
            'review_source' => 'VARCHAR(20) DEFAULT NULL',
            'ai_report'     => 'TEXT DEFAULT NULL',
            'email_sent'    => 'TINYINT(1) NOT NULL DEFAULT 0',
            'refused_items' => 'TEXT DEFAULT NULL',     // version 3: medicines left out of a partly approved order
        ];
        foreach ($newColumns as $column => $definition) {
            if ($conn->query("SHOW COLUMNS FROM orders LIKE '$column'")->num_rows === 0) {
                error_log("SafeMed: adding column orders.$column");
                $conn->query("ALTER TABLE orders ADD COLUMN $column $definition");
            }
        }
        // Version 4: a log of every email the site tries to send, shown on the admin Orders page
        $conn->query("CREATE TABLE IF NOT EXISTS email_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sent_at DATETIME NOT NULL,
            to_email VARCHAR(100) NOT NULL,
            subject VARCHAR(200) NOT NULL,
            ok TINYINT(1) NOT NULL DEFAULT 0,
            detail VARCHAR(500) DEFAULT NULL
        )");
        @touch($marker);
    }

    // Runs a .sql file one statement at a time (statements end with ";" at the end of a line).
    // Returns a list of [statement, error-or-null] so database/install.php can show the results.
    public static function runSqlFile($conn, $path) {
        $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($path));
        $results = [];
        foreach (preg_split('/;\s*$/m', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement === '') {
                continue;
            }
            try {
                $conn->query($statement);
                $results[] = [$statement, null];
            } catch (Throwable $e) {
                error_log('SafeMed setup statement failed: ' . $e->getMessage());
                $results[] = [$statement, $e->getMessage()];
            }
        }
        return $results;
    }

    public function getConnection() {
        return $this->conn;
    }
}

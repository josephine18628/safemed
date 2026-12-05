<?php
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
    }

    public function getConnection() {
        return $this->conn;
    }
}

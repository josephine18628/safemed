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
// classes/EmailLogClass.php — Model: a record of every email the site tries to send.
require_once __DIR__ . '/../core/db_class.php';

class EmailLogClass extends Database {
    public function add($to, $subject, $ok, $detail) {
        $now = date('Y-m-d H:i:s');
        $to = substr((string)$to, 0, 100);
        $subject = substr((string)$subject, 0, 200);
        $detail = substr((string)$detail, 0, 500);
        $okInt = $ok ? 1 : 0;
        $stmt = $this->conn->prepare('INSERT INTO email_log (sent_at, to_email, subject, ok, detail) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssis', $now, $to, $subject, $okInt, $detail);
        $stmt->execute();
        $stmt->close();
    }

    public function latest($limit) {
        $limit = max(1, (int)$limit);
        return $this->conn->query('SELECT * FROM email_log ORDER BY id DESC LIMIT ' . $limit)->fetch_all(MYSQLI_ASSOC);
    }
}

<?php
date_default_timezone_set('Asia/Kuala_Lumpur');

require_once __DIR__ . '/config.php';

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "phishbait";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ============================================================
// CSRF helpers — all pages include db.php so these are global.
// ============================================================

/**
 * Returns the current session CSRF token, generating one if needed.
 */
function csrf_token(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validates the submitted CSRF token. Terminates with 403 on failure.
 */
function csrf_verify(?string $token): void {
    if (
        empty($_SESSION['csrf_token']) ||
        empty($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        die("Invalid or missing CSRF token.");
    }
}

<?php
/**
 * Database and application configuration.
 *
 * Responsibilities:
 *  - Enforce HTTPS in production environments
 *  - Set security-related HTTP response headers
 *  - Start a hardened session with secure cookie settings
 *  - Bootstrap Composer autoloader and CSRF helper
 *  - Connect to the SQLite database, enable foreign keys,
 *    apply schema migrations, and seed initial data if needed
 */

// ---------------------------------------------------------------------------
// HTTPS Redirect (skip for localhost / 127.0.0.1 during development)
// ---------------------------------------------------------------------------
if (!isset($_SERVER['HTTPS']) && !in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'])) {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit();
}

// ---------------------------------------------------------------------------
// Security Headers
// ---------------------------------------------------------------------------
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// ---------------------------------------------------------------------------
// Session Configuration (secure, HttpOnly, SameSite cookies)
// ---------------------------------------------------------------------------
session_set_cookie_params([
    'lifetime' => 0,          // Session cookie – expires when the browser closes
    'path' => '/',
    'domain' => '',
    'secure' => true,         // Only transmit over HTTPS
    'httponly' => true,       // Prevent JavaScript access to the cookie
    'samesite' => 'Strict'   // Block cross-site requests carrying this cookie
]);
session_start();

// ---------------------------------------------------------------------------
// Composer Autoload & CSRF Helper
// ---------------------------------------------------------------------------
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../public/php/includes/csrf.php';

// ---------------------------------------------------------------------------
// SQLite Database Initialisation
// ---------------------------------------------------------------------------
$dbPath    = __DIR__ . '/config.db';
$schemaPath = __DIR__ . '/init-database.sql';
$seedPath   = __DIR__ . '/seed.sql';

$dsn = 'sqlite:' . $dbPath;

try {
    $pdo = new PDO($dsn);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Enable foreign key enforcement (SQLite disables it by default)
    $pdo->exec('PRAGMA foreign_keys = ON');

    // Ensure the MemberFavourite join table exists (idempotent migration)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS MemberFavourite (
            member_id INTEGER NOT NULL,
            class_catalog_id INTEGER NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (member_id, class_catalog_id),
            FOREIGN KEY (member_id) REFERENCES Member(user_id) ON DELETE CASCADE,
            FOREIGN KEY (class_catalog_id) REFERENCES ClassCatalog(id) ON DELETE CASCADE
        )
    ");

    // Add the is_active column if it does not already exist (silent failure expected)
    try {
        $pdo->exec("ALTER TABLE User ADD COLUMN is_active INTEGER NOT NULL DEFAULT 1");
    } catch (PDOException $e) {
    }

    // ---------------------------------------------------------------------------
    // Auto-seed: if the User table is empty, apply schema + seed SQL
    // ---------------------------------------------------------------------------
    $needsSeed = false;
    try {
        $count = $pdo->query('SELECT COUNT(*) FROM User')->fetchColumn();
        if ((int)$count === 0) {
            $needsSeed = true;
        }
    } catch (PDOException $e) {
        // Table does not exist yet – seed is required
        $needsSeed = true;
    }

    if ($needsSeed) {
        if (file_exists($schemaPath)) {
            $schema = file_get_contents($schemaPath);
            $pdo->exec($schema);
        }
        if (file_exists($seedPath)) {
            $seed = file_get_contents($seedPath);
            $pdo->exec($seed);
        }
    }

} catch (PDOException $e) {
    // In production this should log the error rather than expose it
    echo 'Connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES);
}

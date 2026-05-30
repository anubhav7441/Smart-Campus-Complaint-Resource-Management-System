<?php
/**
 * Smart Campus - Database Configuration
 * File: /config/database.php
 *
 * Uses PDO for prepared statements & SQL injection protection.
 * Singleton pattern to avoid multiple connections.
 */

define('DB_HOST',    'localhost');
define('DB_NAME',    'smart_campus_db');
define('DB_USER',    'root');
define('DB_PASS',    '');           // Change in production
define('DB_CHARSET', 'utf8mb4');

class Database {
    private static ?PDO $instance = null;

    /**
     * Returns the shared PDO instance (singleton).
     */
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared stmts
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // In production, log this — never expose raw errors
                error_log('DB Connection failed: ' . $e->getMessage());
                http_response_code(503);
                die(json_encode([
                    'error' => true,
                    'message' => 'Database connection failed. Please try again later.'
                ]));
            }
        }
        return self::$instance;
    }

    // Prevent cloning / unserialization
    private function __clone() {}
    public function __wakeup() { throw new Exception("Cannot unserialize singleton."); }
}

/**
 * Shorthand helper – returns the shared PDO connection.
 *
 * Usage:
 *   $pdo = db();
 *   $stmt = db()->prepare("SELECT * FROM users WHERE id = ?");
 */
function db(): PDO {
    return Database::getInstance();
}

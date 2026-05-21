<?php
/**
 * db.php
 * Centralized database connection configuration
 * This file handles all database connections for the application
 * Change database credentials here only
 */

require_once __DIR__ . '/app-bootstrap.php';

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'web3wallethub');
define('DB_CHARSET', 'utf8');


/**
 * Get MySQLi connection
 * Returns a MySQLi object for use in PHP files
 */
function getDbConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        appLogError('Database connection failed', ['error' => $conn->connect_error]);
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $conn->connect_error
        ]);
        exit;
    }
    
    // Set charset to UTF-8
    $conn->set_charset(DB_CHARSET);
    
    return $conn;
}

/**
 * Get PDO connection
 * Returns a PDO object for use in PHP files
 */
function getDbConnectionPDO() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        appLogError('PDO database connection failed', ['error' => $e->getMessage()]);
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $e->getMessage()
        ]);
        exit;
    }
}

?>

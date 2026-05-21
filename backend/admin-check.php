<?php
/**
 * admin-check.php
 * Simple admin check for access control
 */

require_once __DIR__ . '/app-bootstrap.php';
startAppSession();

header('Content-Type: application/json');

$adminEmail = 'admin@web3guardedbackup.com';

if (!isset($_SESSION['email'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'isAdmin' => false
    ]);
    exit;
}

$isAdmin = $_SESSION['email'] === $adminEmail;

echo json_encode([
    'success' => true,
    'isAdmin' => $isAdmin,
    'email' => $_SESSION['email'],
    'username' => $_SESSION['username'] ?? ''
]);
?>

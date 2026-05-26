<?php
/**
 * debug-login.php
 * Debug script to check admin login issues
 */

// Include database connection
require_once 'db.php';
$conn = getDbConnection();

echo "=== Admin Login Debug ===\n\n";

// Check if admin user exists
$result = $conn->query("SELECT id, email, username, password FROM users WHERE email='admin@securewyoming.com'");

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "âœ“ Admin user found!\n";
    echo "  Email: " . $user['email'] . "\n";
    echo "  Username: " . $user['username'] . "\n";
    echo "  Password hash: " . $user['password'] . "\n";
    echo "  Hash length: " . strlen($user['password']) . "\n\n";
    
    // Test password verification
    $testPassword = 'support@securewyoming.com';
    $isMatch = password_verify($testPassword, $user['password']);
    echo "Testing password: " . $testPassword . "\n";
    echo "Password verify result: " . ($isMatch ? "âœ“ PASS" : "âœ— FAIL") . "\n";
    
    if (!$isMatch) {
        echo "\nPossible issue: Password hash doesn't match!\n";
        echo "Try generating a new hash:\n";
        echo "New hash: " . password_hash($testPassword, PASSWORD_BCRYPT) . "\n";
    }
} else {
    echo "âœ— Admin user NOT found in database!\n";
    echo "   You need to run: http://localhost/web3Auth/setup-admin.php\n";
}

$conn->close();
?>

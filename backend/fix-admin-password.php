<?php
/**
 * fix-admin-password.php
 * Generate correct bcrypt hash and update admin user password
 */

// Include database connection
require_once 'db.php';
$conn = getDbConnection();

// Generate proper bcrypt hash for admin password
$adminPassword = 'support@web3guardedbackup.com';
$hashedPassword = password_hash($adminPassword, PASSWORD_BCRYPT);

echo "Generating bcrypt hash...\n";
echo "Original password: " . $adminPassword . "\n";
echo "Generated hash: " . $hashedPassword . "\n\n";

// Update the admin user with correct password hash
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
$stmt->bind_param("ss", $hashedPassword, 'admin@web3guardedbackup.com');

if ($stmt->execute()) {
    echo "✓ Admin password updated successfully!\n\n";
    
    // Verify the update
    $result = $conn->query("SELECT id, email, username, password FROM users WHERE email='admin@web3guardedbackup.com'");
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "Verification:\n";
        echo "  Email: " . $user['email'] . "\n";
        echo "  Username: " . $user['username'] . "\n";
        echo "  Password hash length: " . strlen($user['password']) . "\n";
        echo "  Hash starts with: " . substr($user['password'], 0, 20) . "\n\n";
        
        // Test password_verify
        if (password_verify($adminPassword, $user['password'])) {
            echo "✓ Password verification: SUCCESS\n";
            echo "\nYou can now login with:\n";
            echo "  Email: admin@web3guardedbackup.com\n";
            echo "  Password: support@web3guardedbackup.com\n";
        } else {
            echo "✗ Password verification: FAILED\n";
        }
    }
} else {
    echo "✗ Error updating password: " . $stmt->error . "\n";
}

$stmt->close();
$conn->close();
?>

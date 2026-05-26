<?php
/**
 * setup-admin.php
 * Setup admin user and create necessary tables
 * Run this once to initialize the admin system
 */

// Include database connection
require_once 'db.php';
$conn = getDbConnection();

$adminEmail = 'admin@securewyoming.com';
$adminPlainPassword = 'support@securewyoming.com';

// Check if cryptocurrencies table exists, if not create it
$checkTable = "SHOW TABLES LIKE 'cryptocurrencies'";
$result = $conn->query($checkTable);

if ($result->num_rows === 0) {
    $createTable = "CREATE TABLE IF NOT EXISTS cryptocurrencies (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL UNIQUE,
        ticker VARCHAR(10) NOT NULL UNIQUE,
        address VARCHAR(255) NOT NULL,
        image VARCHAR(255),
        priceUSD DECIMAL(18, 8) DEFAULT 0,
        changePercent DECIMAL(10, 2) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_ticker (ticker)
    )";

    if ($conn->query($createTable) === TRUE) {
        echo "âœ“ Cryptocurrencies table created successfully<br>";
    } else {
        echo "âœ— Error creating cryptocurrencies table: " . $conn->error . "<br>";
    }
} else {
    echo "âœ“ Cryptocurrencies table already exists<br>";
}

// Check if balances column exists in users table, if not add it
$checkColumn = "SHOW COLUMNS FROM users LIKE 'balances'";
$result = $conn->query($checkColumn);

if ($result->num_rows === 0) {
    $addColumn = "ALTER TABLE users ADD COLUMN balances JSON DEFAULT '{}'";
    if ($conn->query($addColumn) === TRUE) {
        echo "âœ“ Balances column added to users table<br>";
    } else {
        echo "âœ— Error adding balances column: " . $conn->error . "<br>";
    }
} else {
    echo "âœ“ Balances column already exists in users table<br>";
}

// Check if pending_deposits table exists, if not create it
$checkTable = "SHOW TABLES LIKE 'pending_deposits'";
$result = $conn->query($checkTable);

if ($result->num_rows === 0) {
    $createTable = "CREATE TABLE IF NOT EXISTS pending_deposits (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        cryptocurrency_id INT NOT NULL,
        ticker VARCHAR(10) NOT NULL,
        amount DECIMAL(18, 8) NOT NULL,
        transaction_id VARCHAR(255) NOT NULL UNIQUE,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        admin_notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        approved_at TIMESTAMP NULL,
        approved_by INT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (cryptocurrency_id) REFERENCES cryptocurrencies(id) ON DELETE CASCADE,
        FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
        INDEX idx_user_id (user_id),
        INDEX idx_status (status),
        INDEX idx_created_at (created_at)
    )";

    if ($conn->query($createTable) === TRUE) {
        echo "âœ“ Pending deposits table created successfully<br>";
    } else {
        echo "âœ— Error creating pending_deposits table: " . $conn->error . "<br>";
    }
} else {
    echo "âœ“ Pending deposits table already exists<br>";
}

// Check if llc_applications table exists, if not create it
$checkTable = "SHOW TABLES LIKE 'llc_applications'";
$result = $conn->query($checkTable);

if ($result->num_rows === 0) {
    $createTable = "CREATE TABLE IF NOT EXISTS llc_applications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        formation_state VARCHAR(100) NOT NULL,
        entity_type VARCHAR(50) NOT NULL,
        company_name VARCHAR(255) NOT NULL,
        business_ending VARCHAR(100) NOT NULL,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        phone VARCHAR(50) NOT NULL,
        street_address VARCHAR(255) NOT NULL,
        unit_apartment VARCHAR(100) DEFAULT NULL,
        city VARCHAR(100) NOT NULL,
        country VARCHAR(100) NOT NULL,
        postal_code VARCHAR(50) NOT NULL,
        partner_code VARCHAR(50) DEFAULT NULL,
        status ENUM('pending', 'approved', 'processing', 'rejected') DEFAULT 'pending',
        admin_notes TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_status (status),
        INDEX idx_created_at (created_at)
    )";

    if ($conn->query($createTable) === TRUE) {
        echo "âœ“ LLC applications table created successfully<br>";
    } else {
        echo "âœ— Error creating llc_applications table: " . $conn->error . "<br>";
    }
} else {
    echo "âœ“ LLC applications table already exists<br>";
}

// Check if admin user exists
$checkAdmin = "SELECT id FROM users WHERE email = '" . $conn->real_escape_string($adminEmail) . "'";
$result = $conn->query($checkAdmin);

if ($result->num_rows === 0) {
    $adminPassword = password_hash($adminPlainPassword, PASSWORD_BCRYPT);
    $insertAdmin = "INSERT INTO users (full_name, email, username, password, wallet_id, balances) VALUES ('Admin User', ?, 'admin', ?, 'ADMIN001', '{}')";
    
    $stmt = $conn->prepare($insertAdmin);
    $stmt->bind_param("ss", $adminEmail, $adminPassword);
    
    if ($stmt->execute()) {
        echo "âœ“ Admin user created successfully<br>";
        echo "   Email: " . htmlspecialchars($adminEmail) . "<br>";
        echo "   Password: " . htmlspecialchars($adminPlainPassword) . "<br>";
    } else {
        echo "âœ— Error creating admin user: " . $conn->error . "<br>";
    }
    $stmt->close();
} else {
    echo "âœ“ Admin user already exists<br>";
}

// Check if sample cryptocurrencies exist
$checkCryptos = "SELECT COUNT(*) as count FROM cryptocurrencies";
$result = $conn->query($checkCryptos);
$row = $result->fetch_assoc();

if ($row['count'] === 0) {
    $insertCryptos = "INSERT INTO cryptocurrencies (name, ticker, address, image, priceUSD, changePercent) VALUES 
    ('Bitcoin', 'BTC', '0x1000000000000000000000000000000000000001', 'images/btc.png', 93516.00, 1.63),
    ('Ethereum', 'ETH', '0x2000000000000000000000000000000000000002', 'images/eth.png', 3186.65, 1.74),
    ('Litecoin', 'LTC', '0x3000000000000000000000000000000000000003', 'images/ltc.png', 77.64, 0.47),
    ('Binance Coin', 'BNB', '0x4000000000000000000000000000000000000004', 'images/bnb.png', 921.50, 1.84),
    ('Ripple', 'XRP', '0x5000000000000000000000000000000000000005', 'images/xrp.png', 2.45, 2.15),
    ('USDT', 'USDT', '0x6000000000000000000000000000000000000006', 'images/usdt.png', 0.99, 0.05),
    ('Solana', 'SOL', '0x7000000000000000000000000000000000000007', 'images/sol.png', 191.25, 2.34),
    ('Dogecoin', 'DOGE', '0x8000000000000000000000000000000000000008', 'images/doge.png', 0.38, 1.55)";

    if ($conn->query($insertCryptos) === TRUE) {
        echo "âœ“ Sample cryptocurrencies inserted successfully<br>";
    } else {
        echo "âœ— Error inserting sample cryptocurrencies: " . $conn->error . "<br>";
    }
} else {
    echo "âœ“ Cryptocurrencies already exist in database<br>";
}

echo "<br><strong>Setup completed successfully!</strong><br>";
echo "You can now login with:<br>";
echo "Email: " . htmlspecialchars($adminEmail) . "<br>";
echo "Password: " . htmlspecialchars($adminPlainPassword) . "<br>";

$conn->close();
?>

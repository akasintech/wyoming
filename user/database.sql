
-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    wallet_id VARCHAR(20) NOT NULL UNIQUE,
    balances JSON DEFAULT '{}',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_wallet_id (wallet_id)
);

-- Create cryptocurrencies table
CREATE TABLE IF NOT EXISTS cryptocurrencies (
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
);

-- Create pending_deposits table
CREATE TABLE IF NOT EXISTS pending_deposits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    cryptocurrency_id INT NOT NULL,
    ticker VARCHAR(10) NOT NULL,
    amount DECIMAL(18, 8) NOT NULL,
    transaction_id VARCHAR(255) NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    admin_notes TEXT,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (cryptocurrency_id) REFERENCES cryptocurrencies(id),
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_ticker (ticker)
);

-- Insert admin user (password: 'support@web3guardedbackup.com')
-- Password hash: $2y$10$p4Z8Q9J9N0K0K0K0K0K0KuQ8K0K0K0K0K0K0K0K0K0K0K0K0K0K0KK
INSERT INTO users (full_name, email, username, password, wallet_id, balances) VALUES 
('Admin User', 'admin@web3guardedbackup.com', 'admin', '$2y$10$p4Z8Q9J9N0K0K0K0K0K0KuQ8K0K0K0K0K0K0K0K0K0K0K0K0K0K0KK', 'ADMIN001', '{}');

-- Insert sample user (password: 'password123')
INSERT INTO users (full_name, email, username, password, wallet_id, balances) VALUES 
('Test User', 'testuser@example.com', 'testuser', '$2y$10$N9qo', '12345678', '{}');

-- Insert sample cryptocurrencies
INSERT INTO cryptocurrencies (name, ticker, address, image, priceUSD, changePercent) VALUES 
('Bitcoin', 'BTC', '0x1000000000000000000000000000000000000001', 'images/btc.png', 93516.00, 1.63),
('Ethereum', 'ETH', '0x2000000000000000000000000000000000000002', 'images/eth.png', 3186.65, 1.74),
('Litecoin', 'LTC', '0x3000000000000000000000000000000000000003', 'images/ltc.png', 77.64, 0.47),
('Binance Coin', 'BNB', '0x4000000000000000000000000000000000000004', 'images/bnb.png', 921.50, 1.84),
('Ripple', 'XRP', '0x5000000000000000000000000000000000000005', 'images/xrp.png', 2.45, 2.15);

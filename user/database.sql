-- Secure Wyoming project database bootstrap
-- Matches backend/db.php (database name: web3wallethub)
-- Admin email: admin@securewyoming.com
-- Admin password: support@securewyoming.com

CREATE DATABASE IF NOT EXISTS web3wallethub
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE web3wallethub;

CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    wallet_id VARCHAR(20) NOT NULL UNIQUE,
    balances JSON DEFAULT ('{}'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_wallet_id (wallet_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pending_deposits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    cryptocurrency_id INT NOT NULL,
    ticker VARCHAR(10) NOT NULL,
    amount DECIMAL(18, 8) NOT NULL,
    transaction_id VARCHAR(255) NOT NULL UNIQUE,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approved_at TIMESTAMP NULL DEFAULT NULL,
    approved_by INT NULL DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (cryptocurrency_id) REFERENCES cryptocurrencies(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS llc_applications (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (full_name, email, username, password, wallet_id, balances)
SELECT 'Admin User', 'admin@securewyoming.com', 'admin', '$2y$10$GFrUvuONPKvcqTFUGMWtr.N9vC7JzScZbeVwN/m1aNP5wOfox0VQu', 'ADMIN001', '{}'
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE email = 'admin@securewyoming.com'
);

INSERT INTO users (full_name, email, username, password, wallet_id, balances)
SELECT 'Test User', 'testuser@example.com', 'testuser', '$2y$10$Z3yZ.b5hOK32d.nKIDF3W./vIdpNtEuCtNjzh.aYPDt7LgAHkavW2', '12345678', '{}'
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE email = 'testuser@example.com'
);

INSERT INTO cryptocurrencies (name, ticker, address, image, priceUSD, changePercent)
SELECT * FROM (
    SELECT 'Bitcoin' AS name, 'BTC' AS ticker, '0x1000000000000000000000000000000000000001' AS address, 'images/btc.png' AS image, 93516.00 AS priceUSD, 1.63 AS changePercent
    UNION ALL
    SELECT 'Ethereum', 'ETH', '0x2000000000000000000000000000000000000002', 'images/eth.png', 3186.65, 1.74
    UNION ALL
    SELECT 'Litecoin', 'LTC', '0x3000000000000000000000000000000000000003', 'images/ltc.png', 77.64, 0.47
    UNION ALL
    SELECT 'Binance Coin', 'BNB', '0x4000000000000000000000000000000000000004', 'images/bnb.png', 921.50, 1.84
    UNION ALL
    SELECT 'Ripple', 'XRP', '0x5000000000000000000000000000000000000005', 'images/xrp.png', 2.45, 2.15
    UNION ALL
    SELECT 'USDT', 'USDT', '0x6000000000000000000000000000000000000006', 'images/usdt.png', 0.99, 0.05
    UNION ALL
    SELECT 'Solana', 'SOL', '0x7000000000000000000000000000000000000007', 'images/sol.png', 191.25, 2.34
    UNION ALL
    SELECT 'Dogecoin', 'DOGE', '0x8000000000000000000000000000000000000008', 'images/doge.png', 0.38, 1.55
) AS seed
WHERE NOT EXISTS (
    SELECT 1 FROM cryptocurrencies existing WHERE existing.ticker = seed.ticker
);

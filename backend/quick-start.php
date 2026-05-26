<?php
/**
 * quick-start.php
 * Quick start guide and validation for admin dashboard
 * Visit this file in browser to verify everything is set up correctly
 */

// Include database connection
require_once 'db.php';

// Color codes for terminal/HTML output
$colors = [
    'success' => '#27ae60',
    'error' => '#e74c3c',
    'warning' => '#f39c12',
    'info' => '#3498db'
];

// Start output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard Quick Start</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #0f0f1e 0%, #1a1a2e 100%);
            color: #e0e0e0;
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 30px 20px;
            background: #1a1f3a;
            border: 1px solid #2a2a4a;
            border-radius: 12px;
        }

        .header h1 {
            font-size: 32px;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #8b5cf6, #a855f7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .header p {
            color: #9aa4b2;
            font-size: 14px;
        }

        .section {
            background: #1a1f3a;
            border: 1px solid #2a2a4a;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 20px;
        }

        .section h2 {
            font-size: 20px;
            margin-bottom: 20px;
            border-bottom: 2px solid #2a2a4a;
            padding-bottom: 10px;
        }

        .check-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            margin-bottom: 10px;
            background: #0f1724;
            border-radius: 8px;
            border-left: 3px solid #2a2a4a;
        }

        .check-item.success {
            border-left-color: #27ae60;
            background: rgba(39, 174, 96, 0.1);
        }

        .check-item.error {
            border-left-color: #e74c3c;
            background: rgba(231, 76, 60, 0.1);
        }

        .check-item.warning {
            border-left-color: #f39c12;
            background: rgba(243, 156, 18, 0.1);
        }

        .check-icon {
            font-size: 20px;
            min-width: 25px;
        }

        .check-content {
            flex: 1;
        }

        .check-content .label {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .check-content .message {
            font-size: 13px;
            color: #9aa4b2;
        }

        .code-block {
            background: #0f1724;
            border: 1px solid #2a2a4a;
            border-radius: 8px;
            padding: 15px;
            font-family: 'Monaco', 'Menlo', monospace;
            font-size: 13px;
            overflow-x: auto;
            margin: 15px 0;
            color: #10b981;
        }

        .button-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
            display: inline-block;
            font-family: inherit;
        }

        .btn-primary {
            background: linear-gradient(135deg, #8b5cf6, #a855f7);
            color: white;
        }

        .btn-primary:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #2a2a4a;
            color: #e0e0e0;
            border: 1px solid #3a3a5a;
        }

        .btn-secondary:hover {
            background: #3a3a5a;
        }

        .credentials-box {
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.1), rgba(168, 85, 247, 0.1));
            border: 1px solid #8b5cf6;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }

        .credentials-box h3 {
            margin-bottom: 15px;
            color: #a855f7;
        }

        .credential-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #2a2a4a;
        }

        .credential-item:last-child {
            border-bottom: none;
        }

        .credential-label {
            font-weight: 600;
            color: #e0e0e0;
        }

        .credential-value {
            font-family: monospace;
            background: #0f1724;
            padding: 8px 12px;
            border-radius: 4px;
            color: #10b981;
            user-select: all;
        }

        .steps {
            counter-reset: step;
            list-style: none;
        }

        .steps li {
            counter-increment: step;
            margin-bottom: 20px;
            padding-left: 40px;
            position: relative;
        }

        .steps li::before {
            content: counter(step);
            position: absolute;
            left: 0;
            top: 0;
            background: linear-gradient(135deg, #8b5cf6, #a855f7);
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .footer {
            text-align: center;
            margin-top: 40px;
            padding: 20px;
            color: #9aa4b2;
            font-size: 13px;
        }

        .file-list {
            background: #0f1724;
            border: 1px solid #2a2a4a;
            border-radius: 8px;
            padding: 15px;
            list-style: none;
        }

        .file-list li {
            padding: 8px 0;
            border-bottom: 1px solid #2a2a4a;
        }

        .file-list li:last-child {
            border-bottom: none;
        }

        .file-name {
            font-family: monospace;
            color: #a855f7;
        }

        .file-desc {
            color: #9aa4b2;
            font-size: 13px;
            margin-top: 3px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>ðŸ” Admin Dashboard Quick Start</h1>
            <p>Setup verification and getting started guide</p>
        </div>

        <!-- System Checks -->
        <div class="section">
            <h2>âœ“ System Checks</h2>
            
            <?php
            // Check PHP version
            $phpVersion = phpversion();
            $phpOk = version_compare($phpVersion, '7.4.0', '>=');
            echo '<div class="check-item ' . ($phpOk ? 'success' : 'error') . '">';
            echo '<span class="check-icon">' . ($phpOk ? 'âœ“' : 'âœ—') . '</span>';
            echo '<div class="check-content">';
            echo '<div class="label">PHP Version</div>';
            echo '<div class="message">PHP ' . $phpVersion . ' ' . ($phpOk ? '(Compatible)' : '(Requires 7.4+)') . '</div>';
            echo '</div></div>';

            // Check MySQL connection
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
            $dbOk = $conn->connect_error === null;
            echo '<div class="check-item ' . ($dbOk ? 'success' : 'error') . '">';
            echo '<span class="check-icon">' . ($dbOk ? 'âœ“' : 'âœ—') . '</span>';
            echo '<div class="check-content">';
            echo '<div class="label">MySQL Connection</div>';
            echo '<div class="message">' . ($dbOk ? 'Successfully connected to MySQL' : 'Connection failed: ' . $conn->connect_error) . '</div>';
            echo '</div></div>';

            // Check database exists
            if ($dbOk) {
                $result = $conn->select_db(DB_NAME);
                $dbExists = $result;
                echo '<div class="check-item ' . ($dbExists ? 'success' : 'warning') . '">';
                echo '<span class="check-icon">' . ($dbExists ? 'âœ“' : 'âš ') . '</span>';
                echo '<div class="check-content">';
                echo '<div class="label">Database Exists</div>';
                echo '<div class="message">' . ($dbExists ? 'Database "' . DB_NAME . '" found' : 'Database not found - will be created during setup') . '</div>';
                echo '</div></div>';

                // Check tables exist
                if ($dbExists) {
                    $checkUsersTable = $conn->query("SHOW TABLES LIKE 'users'");
                    $usersTableOk = $checkUsersTable && $checkUsersTable->num_rows > 0;
                    echo '<div class="check-item ' . ($usersTableOk ? 'success' : 'warning') . '">';
                    echo '<span class="check-icon">' . ($usersTableOk ? 'âœ“' : 'âš ') . '</span>';
                    echo '<div class="check-content">';
                    echo '<div class="label">Users Table</div>';
                    echo '<div class="message">' . ($usersTableOk ? 'Users table exists' : 'Users table not found - run setup.sql first') . '</div>';
                    echo '</div></div>';

                    $checkCryptosTable = $conn->query("SHOW TABLES LIKE 'cryptocurrencies'");
                    $cryptosTableOk = $checkCryptosTable && $checkCryptosTable->num_rows > 0;
                    echo '<div class="check-item ' . ($cryptosTableOk ? 'success' : 'warning') . '">';
                    echo '<span class="check-icon">' . ($cryptosTableOk ? 'âœ“' : 'âš ') . '</span>';
                    echo '<div class="check-content">';
                    echo '<div class="label">Cryptocurrencies Table</div>';
                    echo '<div class="message">' . ($cryptosTableOk ? 'Cryptocurrencies table exists' : 'Run setup-admin.php to create') . '</div>';
                    echo '</div></div>';

                    // Check admin user exists
                    $checkAdmin = $conn->query("SELECT id FROM users WHERE email = 'admin@securewyoming.com'");
                    $adminExists = $checkAdmin && $checkAdmin->num_rows > 0;
                    echo '<div class="check-item ' . ($adminExists ? 'success' : 'warning') . '">';
                    echo '<span class="check-icon">' . ($adminExists ? 'âœ“' : 'âš ') . '</span>';
                    echo '<div class="check-content">';
                    echo '<div class="label">Admin User</div>';
                    echo '<div class="message">' . ($adminExists ? 'Admin user exists' : 'Run setup-admin.php to create admin user') . '</div>';
                    echo '</div></div>';
                }
            }

            // Check files exist
            $files = [
                'admin-dashboard.html' => 'Admin Dashboard UI',
                'admin-dashboard.js' => 'Admin Dashboard JavaScript',
                'admin-functions.php' => 'Admin Backend Functions',
                'crypto-api.php' => 'Cryptocurrency Price API',
                'setup-admin.php' => 'Admin Setup Script'
            ];

            foreach ($files as $file => $desc) {
                $fileExists = file_exists($file);
                echo '<div class="check-item ' . ($fileExists ? 'success' : 'error') . '">';
                echo '<span class="check-icon">' . ($fileExists ? 'âœ“' : 'âœ—') . '</span>';
                echo '<div class="check-content">';
                echo '<div class="label">' . $file . '</div>';
                echo '<div class="message">' . ($fileExists ? 'Found' : 'Missing - ' . $desc) . '</div>';
                echo '</div></div>';
            }
            ?>
        </div>

        <!-- New Files -->
        <div class="section">
            <h2>ðŸ“ New Files Added</h2>
            <ul class="file-list">
                <li>
                    <div class="file-name">admin-dashboard.html</div>
                    <div class="file-desc">Admin dashboard interface with all UI components</div>
                </li>
                <li>
                    <div class="file-name">admin-dashboard.js</div>
                    <div class="file-desc">Client-side functionality for admin operations</div>
                </li>
                <li>
                    <div class="file-name">admin-functions.php</div>
                    <div class="file-desc">Server-side backend for admin operations</div>
                </li>
                <li>
                    <div class="file-name">admin-check.php</div>
                    <div class="file-desc">Simple admin access verification</div>
                </li>
                <li>
                    <div class="file-name">crypto-api.php</div>
                    <div class="file-desc">CoinGecko API integration for price updates</div>
                </li>
                <li>
                    <div class="file-name">setup-admin.php</div>
                    <div class="file-desc">One-time setup script to initialize admin system</div>
                </li>
                <li>
                    <div class="file-name">ADMIN_SETUP.md</div>
                    <div class="file-desc">Comprehensive admin setup documentation</div>
                </li>
            </ul>
        </div>

        <!-- Getting Started -->
        <div class="section">
            <h2>ðŸš€ Getting Started</h2>
            <ol class="steps">
                <li>
                    <strong>Run Setup Script</strong>
                    <p>Execute the setup script to initialize the admin system:</p>
                    <div class="code-block">
                        http://localhost/web3Auth/setup-admin.php
                    </div>
                    <p style="font-size: 13px; color: #9aa4b2; margin-top: 10px;">This will create tables and add the admin user to your database.</p>
                </li>
                <li>
                    <strong>Admin Credentials</strong>
                    <div class="credentials-box">
                        <h3>ðŸ” Login Credentials</h3>
                        <div class="credential-item">
                            <span class="credential-label">Email:</span>
                            <span class="credential-value">admin@securewyoming.com</span>
                        </div>
                        <div class="credential-item">
                            <span class="credential-label">Password:</span>
                            <span class="credential-value">support@securewyoming.com</span>
                        </div>
                    </div>
                </li>
                <li>
                    <strong>Access Admin Dashboard</strong>
                    <p>Login to access the admin dashboard. You'll be automatically redirected from the login page.</p>
                    <div class="button-group">
                        <a href="login.html" class="btn btn-primary">Go to Login</a>
                        <a href="admin-dashboard.html" class="btn btn-secondary">Admin Dashboard</a>
                    </div>
                </li>
                <li>
                    <strong>Update Cryptocurrency Prices</strong>
                    <p>Fetch real-time prices from CoinGecko API:</p>
                    <div class="code-block">
                        http://localhost/web3Auth/crypto-api.php?action=update_prices
                    </div>
                </li>
            </ol>
        </div>

        <!-- Key Features -->
        <div class="section">
            <h2>âœ¨ Key Features</h2>
            <div style="display: grid; gap: 15px;">
                <div style="padding: 15px; background: #0f1724; border-radius: 8px; border-left: 3px solid #8b5cf6;">
                    <h4 style="margin-bottom: 5px; color: #a855f7;">ðŸ’° Manage Cryptocurrencies</h4>
                    <p style="font-size: 13px; color: #9aa4b2;">Add, edit, and delete cryptocurrencies. Set wallet addresses and prices.</p>
                </div>
                <div style="padding: 15px; background: #0f1724; border-radius: 8px; border-left: 3px solid #8b5cf6;">
                    <h4 style="margin-bottom: 5px; color: #a855f7;">ðŸ‘¥ Manage Users</h4>
                    <p style="font-size: 13px; color: #9aa4b2;">View all registered users and edit their cryptocurrency balances.</p>
                </div>
                <div style="padding: 15px; background: #0f1724; border-radius: 8px; border-left: 3px solid #8b5cf6;">
                    <h4 style="margin-bottom: 5px; color: #a855f7;">ðŸ“Š Real-time Prices</h4>
                    <p style="font-size: 13px; color: #9aa4b2;">Automatically fetch prices from CoinGecko API. No authentication needed.</p>
                </div>
                <div style="padding: 15px; background: #0f1724; border-radius: 8px; border-left: 3px solid #8b5cf6;">
                    <h4 style="margin-bottom: 5px; color: #a855f7;">ðŸ” Secure Access</h4>
                    <p style="font-size: 13px; color: #9aa4b2;">Admin-only features protected by email verification and session checks.</p>
                </div>
            </div>
        </div>

        <!-- Documentation -->
        <div class="section">
            <h2>ðŸ“š Documentation</h2>
            <p style="margin-bottom: 15px; color: #9aa4b2;">Complete setup and usage guide:</p>
            <div class="button-group">
                <a href="ADMIN_SETUP.md" class="btn btn-secondary">ðŸ“– Admin Setup Guide</a>
                <a href="SETUP_GUIDE.md" class="btn btn-secondary">ðŸ“– General Setup</a>
                <a href="database.sql" class="btn btn-secondary">ðŸ—„ï¸ Database Schema</a>
            </div>
        </div>

        <!-- Troubleshooting -->
        <div class="section">
            <h2>ðŸ”§ Troubleshooting</h2>
            <div style="background: #0f1724; border-left: 3px solid #f39c12; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                <h4 style="color: #f39c12; margin-bottom: 10px;">Setup script shows errors?</h4>
                <p style="font-size: 13px; color: #9aa4b2;">
                    1. Verify database connection in setup-admin.php<br>
                    2. Ensure web3wallethub database exists<br>
                    3. Check MySQL credentials are correct<br>
                    4. Look for error messages on the page
                </p>
            </div>
            <div style="background: #0f1724; border-left: 3px solid #f39c12; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                <h4 style="color: #f39c12; margin-bottom: 10px;">Can't login as admin?</h4>
                <p style="font-size: 13px; color: #9aa4b2;">
                    1. Make sure you ran setup-admin.php first<br>
                    2. Use exact email: admin@securewyoming.com<br>
                    3. Clear browser cache and cookies<br>
                    4. Check browser console for errors
                </p>
            </div>
            <div style="background: #0f1724; border-left: 3px solid #f39c12; padding: 15px; border-radius: 8px;">
                <h4 style="color: #f39c12; margin-bottom: 10px;">Prices not updating?</h4>
                <p style="font-size: 13px; color: #9aa4b2;">
                    1. Verify server has internet connection<br>
                    2. Check CoinGecko API status<br>
                    3. Ensure cryptocurrency tickers are correct<br>
                    4. Run crypto-api.php?action=update_prices manually
                </p>
            </div>
        </div>

        <div class="footer">
            <p>Web3 Guarded Backup - Admin Dashboard Setup</p>
            <p style="margin-top: 10px;">Last Updated: January 29, 2026</p>
        </div>
    </div>
</body>
</html>

<?php $conn->close(); ?>

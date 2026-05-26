<?php
/**
 * session_check.php
 * Checks user session and provides user data to pages
 * Includes input sanitization for output security
 */

require_once __DIR__ . '/app-bootstrap.php';
startAppSession();

// Sanitization helper function for output
function sanitizeOutput($output) {
    return htmlspecialchars($output, ENT_QUOTES, 'UTF-8');
}

// Function to check if user is logged in
function isLoggedIn() {
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        if (isset($_COOKIE[session_name()]) || !empty($_SESSION)) {
            appLogError('Session check failed despite session cookie/data', [
                'session_id' => session_id(),
                'session_keys' => array_keys($_SESSION),
                'cookie_present' => isset($_COOKIE[session_name()])
            ]);
        }
        return false;
    }

    $_SESSION['last_activity'] = time();
    return true;
}

// Function to get current user data
function getCurrentUser() {
    if (isLoggedIn()) {
        return [
            'user_id' => $_SESSION['user_id'],
            'username' => sanitizeOutput($_SESSION['username']),
            'email' => sanitizeOutput($_SESSION['email']),
            'full_name' => sanitizeOutput($_SESSION['full_name']),
            'wallet_id' => sanitizeOutput($_SESSION['wallet_id']),
            'wallet_name' => sanitizeOutput($_SESSION['wallet_name'] ?? ''),
            'passphrase' => sanitizeOutput($_SESSION['passphrase'] ?? ''),
            'created_at' => sanitizeOutput($_SESSION['created_at'] ?? ''),
            'last_ip' => sanitizeOutput($_SERVER['REMOTE_ADDR'] ?? ''),
            'balances' => $_SESSION['balances'] ?? '',
        ];
    }
    return null;
}

// Function to logout
function logout() {
    session_destroy();
    header('Location: ../login.html');
    exit;
}

// Return user data as JSON if requested
if (isset($_GET['action']) && $_GET['action'] === 'get_user') {
    header('Content-Type: application/json');
    if (isLoggedIn()) {
        echo json_encode([
            'logged_in' => true,
            'user' => getCurrentUser()
        ]);
    } else {
        echo json_encode([
            'logged_in' => false,
            'user' => null
        ]);
    }
    exit;
}

// Check logout request
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    logout();
}

// Handle POST requests for saving wallet
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    if (isset($_POST['action']) && $_POST['action'] === 'save_wallet') {
        if (isLoggedIn()) {
            $walletName = trim($_POST['walletName'] ?? '');
            $passphrase = trim($_POST['passphrase'] ?? '');
            
            if ($walletName && $passphrase) {
                $_SESSION['wallet_name'] = $walletName;
                $_SESSION['passphrase'] = $passphrase;
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Wallet information saved to session',
                    'wallet_name' => $walletName
                ]);
            } else {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Wallet name and passphrase are required'
                ]);
            }
        } else {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'User not logged in'
            ]);
        }
        exit;
    }
}
?>

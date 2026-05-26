<?php
/**
 * login.php
 * User login handler
 * Authenticates user and creates session
 * Allows login with username OR email
 * Includes input sanitization to prevent XSS and SQL injection
 */

require_once __DIR__ . '/app-bootstrap.php';
startAppSession();

header('Content-Type: application/json');

// Include database connection
require_once __DIR__ . '/db.php';
$conn = getDbConnection();

// Sanitization helper function
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

// Get JSON data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request data'
    ]);
    exit;
}

$usernameOrEmail = sanitizeInput($input['username'] ?? '');
$password = $input['password'] ?? '';

// Validation
if (empty($usernameOrEmail) || empty($password)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Username/Email and password are required.'
    ]);
    exit;
}

// Fetch user by username OR email
$selectUser = $conn->prepare("SELECT id, full_name, username, email, password, wallet_id, created_at, balances FROM users WHERE username = ? OR email = ?");
$selectUser->bind_param("ss", $usernameOrEmail, $usernameOrEmail);
$selectUser->execute();
$result = $selectUser->get_result();

if ($result->num_rows === 0) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid username/email or password.'
    ]);
    $conn->close();
    exit;
}

$user = $result->fetch_assoc();
$selectUser->close();

// Verify password
if (!password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid username/email or password.'
    ]);
    $conn->close();
    exit;
}

// Create session
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['email'] = $user['email'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['wallet_id'] = $user['wallet_id'];
$_SESSION['created_at'] = $user['created_at'];
$_SESSION['balances'] = $user['balances'] ?? '{}';
$_SESSION['logged_in'] = true;
$_SESSION['last_activity'] = time();
session_write_close();
startAppSession();

// Check if user is admin
$isAdmin = $user['email'] === 'admin@securewyoming.com';
$redirect = $isAdmin ? 'admin/dashboard.html' : 'user/dashboard.html';

http_response_code(200);
echo json_encode([
    'success' => true,
    'message' => 'Login successful!',
    'isAdmin' => $isAdmin,
    'redirect' => $redirect,
    'user' => [
        'id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'full_name' => $user['full_name'],
        'wallet_id' => $user['wallet_id']
    ]
]);

$conn->close();
?>

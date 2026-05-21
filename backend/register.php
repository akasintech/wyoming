<?php
/**
 * register.php
 * User registration handler
 * Creates user account and generates unique Wallet ID
 * Includes input sanitization to prevent XSS and SQL injection
 */

header('Content-Type: application/json');

// Include database connection
require_once 'db.php';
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

// Sanitize all inputs
$fullName = sanitizeInput($input['fullName'] ?? '');
$email = sanitizeInput($input['email'] ?? '');
$username = sanitizeInput($input['username'] ?? '');
$password = $input['password'] ?? '';
$confirmPassword = $input['confirmPassword'] ?? '';

// Validation
$errors = [];

if (empty($fullName)) {
    $errors[] = 'Full Name is required.';
} elseif (strlen($fullName) > 100) {
    $errors[] = 'Full Name must be less than 100 characters.';
}

if (empty($email)) {
    $errors[] = 'Email is required.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
} elseif (strlen($email) > 100) {
    $errors[] = 'Email must be less than 100 characters.';
}

if (empty($username)) {
    $errors[] = 'Username is required.';
} elseif (strlen($username) < 3) {
    $errors[] = 'Username must be at least 3 characters long.';
} elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    $errors[] = 'Username can only contain letters, numbers, and underscores.';
}

if (empty($password)) {
    $errors[] = 'Password is required.';
} elseif (strlen($password) < 6) {
    $errors[] = 'Password must be at least 6 characters long.';
}

if (empty($confirmPassword)) {
    $errors[] = 'Please confirm your password.';
} elseif ($password !== $confirmPassword) {
    $errors[] = 'Passwords do not match.';
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => implode(' ', $errors)
    ]);
    exit;
}

// Check if username already exists
$checkUsername = $conn->prepare("SELECT id FROM users WHERE username = ?");
$checkUsername->bind_param("s", $username);
$checkUsername->execute();
$result = $checkUsername->get_result();

if ($result->num_rows > 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Username already exists. Please choose a different username.'
    ]);
    $conn->close();
    exit;
}

$checkUsername->close();

// Check if email already exists
$checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
$checkEmail->bind_param("s", $email);
$checkEmail->execute();
$result = $checkEmail->get_result();

if ($result->num_rows > 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Email already exists. Please use a different email or login.'
    ]);
    $conn->close();
    exit;
}

$checkEmail->close();

// Generate unique Wallet ID (8-10 digits)
$walletId = rand(10000000, 99999999);

// Check if wallet ID already exists (very unlikely but safe)
while (true) {
    $checkWallet = $conn->prepare("SELECT id FROM users WHERE wallet_id = ?");
    $checkWallet->bind_param("s", $walletId);
    $checkWallet->execute();
    $result = $checkWallet->get_result();
    $checkWallet->close();
    
    if ($result->num_rows === 0) {
        break;
    }
    $walletId = rand(10000000, 99999999);
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// Insert user into database
$insertUser = $conn->prepare("INSERT INTO users (full_name, email, username, password, wallet_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
$insertUser->bind_param("sssss", $fullName, $email, $username, $hashedPassword, $walletId);

if ($insertUser->execute()) {
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Account created successfully! Your Wallet ID is ' . htmlspecialchars($walletId) . '. Please login.',
        'wallet_id' => $walletId
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error creating account. Please try again.'
    ]);
}

$insertUser->close();
$conn->close();
?>

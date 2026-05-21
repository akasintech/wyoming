<?php
/**
 * submit-llc.php
 * Handle LLC formation application submissions
 * Can be used by logged-in users or guest users (creates account on-the-fly)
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

// Get form parameters (could be multipart/form-data or JSON)
$isJson = isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false;
if ($isJson) {
    $inputData = json_decode(file_get_contents('php://input'), true);
} else {
    $inputData = $_POST;
}

// Extract variables and sanitize
$formationState = sanitizeInput($inputData['formationState'] ?? 'Wyoming');
$entityType = sanitizeInput($inputData['entityType'] ?? '');
$companyName = sanitizeInput($inputData['companyName'] ?? '');
$businessEnding = sanitizeInput($inputData['businessEnding'] ?? '');
$firstName = sanitizeInput($inputData['firstName'] ?? '');
$lastName = sanitizeInput($inputData['lastName'] ?? '');
$email = sanitizeInput($inputData['email'] ?? '');
$phone = sanitizeInput($inputData['phone'] ?? '');
$password = $inputData['password'] ?? '';
$streetAddress = sanitizeInput($inputData['streetAddress'] ?? '');
$unitApartment = sanitizeInput($inputData['unitApartment'] ?? '');
$city = sanitizeInput($inputData['city'] ?? '');
$country = sanitizeInput($inputData['country'] ?? '');
$postalCode = sanitizeInput($inputData['postalCode'] ?? '');
$partnerCode = sanitizeInput($inputData['partnerCode'] ?? '');

// Basic validations
if (empty($entityType) || empty($companyName) || empty($firstName) || empty($lastName) || empty($email)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Please fill in all required fields (Entity Type, Company Name, Contact Details)'
    ]);
    exit;
}

// Check if user is logged in
$userId = null;
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $userId = $_SESSION['user_id'];
} else {
    // User is not logged in: we must register them first.
    // Password validation is required in this case
    if (empty($password) || strlen($password) < 8) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Password must be at least 8 characters long.'
        ]);
        exit;
    }

    // Check if email already exists in users table
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'An account with this email address already exists. Please log in first.'
        ]);
        $stmt->close();
        exit;
    }
    $stmt->close();

    // Create username from email (part before @)
    $username = explode('@', $email)[0];
    // Append random number to ensure username uniqueness
    $originalUsername = $username;
    $suffix = 1;
    while (true) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();
        $stmt->close();
        if ($res->num_rows === 0) {
            break;
        }
        $username = $originalUsername . $suffix;
        $suffix++;
    }

    // Generate unique Wallet ID (8 digits)
    $walletId = rand(10000000, 99999999);
    while (true) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE wallet_id = ?");
        $stmt->bind_param("s", $walletId);
        $stmt->execute();
        $res = $stmt->get_result();
        $stmt->close();
        if ($res->num_rows === 0) {
            break;
        }
        $walletId = rand(10000000, 99999999);
    }

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    $fullName = $firstName . ' ' . $lastName;

    // Insert new user
    $insertUser = $conn->prepare("INSERT INTO users (full_name, email, username, password, wallet_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $insertUser->bind_param("sssss", $fullName, $email, $username, $hashedPassword, $walletId);
    
    if (!$insertUser->execute()) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to create user account. Please try again.'
        ]);
        $insertUser->close();
        exit;
    }
    
    $userId = $insertUser->insert_id;
    $insertUser->close();
}

// Now insert the LLC formation application
$insertLlc = $conn->prepare("INSERT INTO llc_applications 
    (user_id, formation_state, entity_type, company_name, business_ending, first_name, last_name, email, phone, street_address, unit_apartment, city, country, postal_code, partner_code, status, created_at) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");

$insertLlc->bind_param("issssssssssssss", 
    $userId, 
    $formationState, 
    $entityType, 
    $companyName, 
    $businessEnding, 
    $firstName, 
    $lastName, 
    $email, 
    $phone, 
    $streetAddress, 
    $unitApartment, 
    $city, 
    $country, 
    $postalCode, 
    $partnerCode
);

if ($insertLlc->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Your company formation application has been submitted successfully!',
        'redirect' => (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) ? 'dashboard.html' : 'login.html?registered=true&type=company'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to submit LLC application. Error: ' . $conn->error
    ]);
}

$insertLlc->close();
$conn->close();
?>

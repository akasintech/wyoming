<?php
/**
 * admin-functions.php
 * Admin backend functions for managing cryptocurrencies and users
 * Handles CRUD operations for admin dashboard
 */

require_once __DIR__ . '/app-bootstrap.php';
startAppSession();

header('Content-Type: application/json');

// Include database connection
require_once __DIR__ . '/db.php';
$conn = getDbConnection();

// Check admin authentication
function checkAdminAuth() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['email'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized. Please login as admin.'
        ]);
        return false;
    }

    // Check if user is admin
    $adminEmail = 'admin@web3guardedbackup.com';
    if ($_SESSION['email'] !== $adminEmail) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Access denied. Admin only.'
        ]);
        return false;
    }

    return true;
}

// Get action parameter
$action = $_GET['action'] ?? '';

// Handle different actions
switch ($action) {
    case 'check_session':
        checkSession();
        break;

    case 'get_cryptocurrencies':
        getCryptocurrencies();
        break;

    case 'get_cryptocurrency':
        getCryptocurrency();
        break;

    case 'add_cryptocurrency':
        addCryptocurrency();
        break;

    case 'update_cryptocurrency':
        updateCryptocurrency();
        break;

    case 'delete_cryptocurrency':
        deleteCryptocurrency();
        break;

    case 'get_users':
        getUsers();
        break;

    case 'update_user_balance':
        updateUserBalance();
        break;

    case 'delete_user_balance':
        deleteUserBalance();
        break;

    case 'logout':
        logoutAdmin();
        break;

    default:
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action'
        ]);
        break;
}

// Check session function
function checkSession() {
    $adminEmail = 'admin@web3guardedbackup.com';

    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'isAdmin' => false
        ]);
        return;
    }

    $isAdmin = isset($_SESSION['email']) && $_SESSION['email'] === $adminEmail;

    if (!$isAdmin) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'isAdmin' => false
        ]);
        return;
    }

    echo json_encode([
        'success' => true,
        'isAdmin' => true,
        'email' => $_SESSION['email'],
        'fullName' => $_SESSION['full_name'] ?? 'Admin'
    ]);
}

// Get all cryptocurrencies
function getCryptocurrencies() {
    if (!checkAdminAuth()) return;

    global $conn;

    $query = "SELECT * FROM cryptocurrencies ORDER BY id ASC";
    $result = $conn->query($query);

    if (!$result) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database query failed'
        ]);
        return;
    }

    $cryptocurrencies = [];
    while ($row = $result->fetch_assoc()) {
        $cryptocurrencies[] = $row;
    }

    echo json_encode([
        'success' => true,
        'cryptocurrencies' => $cryptocurrencies
    ]);
}

// Get single cryptocurrency
function getCryptocurrency() {
    if (!checkAdminAuth()) return;

    global $conn;

    $cryptoId = $_GET['id'] ?? 0;

    if (!is_numeric($cryptoId)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid cryptocurrency ID'
        ]);
        return;
    }

    $query = "SELECT * FROM cryptocurrencies WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $cryptoId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Cryptocurrency not found'
        ]);
        $stmt->close();
        return;
    }

    $cryptocurrency = $result->fetch_assoc();
    $stmt->close();

    echo json_encode([
        'success' => true,
        'cryptocurrency' => $cryptocurrency
    ]);
}

// Add new cryptocurrency
function addCryptocurrency() {
    if (!checkAdminAuth()) return;

    global $conn;

    $input = json_decode(file_get_contents('php://input'), true);

    $name = $input['name'] ?? '';
    $ticker = $input['ticker'] ?? '';
    $address = $input['address'] ?? '';
    $image = $input['image'] ?? '';

    if (empty($name) || empty($ticker) || empty($address)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'All fields are required'
        ]);
        return;
    }

    $priceUSD = 0;
    $changePercent = 0;

    $query = "INSERT INTO cryptocurrencies (name, ticker, address, image, priceUSD, changePercent) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssssdd", $name, $ticker, $address, $image, $priceUSD, $changePercent);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Cryptocurrency added successfully',
            'id' => $stmt->insert_id
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error adding cryptocurrency'
        ]);
    }

    $stmt->close();
}

// Update cryptocurrency
function updateCryptocurrency() {
    if (!checkAdminAuth()) return;

    global $conn;

    $input = json_decode(file_get_contents('php://input'), true);

    $id = $input['id'] ?? 0;
    $name = $input['name'] ?? '';
    $ticker = $input['ticker'] ?? '';
    $address = $input['address'] ?? '';
    $image = $input['image'] ?? '';
    $priceUSD = $input['priceUSD'] ?? 0;
    $changePercent = $input['changePercent'] ?? 0;

    if (empty($id) || empty($name) || empty($ticker) || empty($address)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid input data'
        ]);
        return;
    }

    $query = "UPDATE cryptocurrencies SET name = ?, ticker = ?, address = ?, image = ?, priceUSD = ?, changePercent = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssssddi", $name, $ticker, $address, $image, $priceUSD, $changePercent, $id);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Cryptocurrency updated successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error updating cryptocurrency'
        ]);
    }

    $stmt->close();
}

// Delete cryptocurrency
function deleteCryptocurrency() {
    if (!checkAdminAuth()) return;

    global $conn;

    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? 0;

    if (empty($id)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Cryptocurrency ID required'
        ]);
        return;
    }

    $query = "DELETE FROM cryptocurrencies WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Cryptocurrency deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error deleting cryptocurrency'
        ]);
    }

    $stmt->close();
}

// Get all users with their balances
function getUsers() {
    if (!checkAdminAuth()) return;

    global $conn;
    // Exclude the admin account from the user list
    $adminEmail = 'admin@web3guardedbackup.com';
    $query = "SELECT id, full_name, email, balances FROM users WHERE email <> ? ORDER BY id ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $adminEmail);
    $stmt->execute();
    $result = $stmt->get_result();

    if (!$result) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database query failed'
        ]);
        return;
    }

    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }

    echo json_encode([
        'success' => true,
        'users' => $users
    ]);
}

// Update user balance
function updateUserBalance() {
    if (!checkAdminAuth()) return;

    global $conn;

    $input = json_decode(file_get_contents('php://input'), true);

    $userId = $input['userId'] ?? 0;
    $cryptoName = $input['cryptoName'] ?? '';
    $balance = $input['balance'] ?? 0;

    if (empty($userId) || empty($cryptoName)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid input data'
        ]);
        return;
    }

    // Prevent modifying the admin account
    $adminEmail = 'admin@web3guardedbackup.com';
    $q = "SELECT email, balances FROM users WHERE id = ?";
    $stmt = $conn->prepare($q);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User not found'
        ]);
        return;
    }

    $user = $result->fetch_assoc();
    if (isset($user['email']) && $user['email'] === $adminEmail) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Cannot modify admin account balances'
        ]);
        return;
    }

    // Get balances using PDO helper
    require_once __DIR__ . '/balance.php';
    $pdo = getDbConnectionPDO();
    $balances = getUserBalances($pdo, $userId);

    // Update balance
    $balances[$cryptoName] = $balance;

    $balancesJson = json_encode($balances);
    $query = "UPDATE users SET balances = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $balancesJson, $userId);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'User balance updated successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error updating user balance'
        ]);
    }

    $stmt->close();
}

// Delete user balance
function deleteUserBalance() {
    if (!checkAdminAuth()) return;

    global $conn;

    $input = json_decode(file_get_contents('php://input'), true);

    $userId = $input['userId'] ?? 0;
    $cryptoName = $input['cryptoName'] ?? '';

    if (empty($userId) || empty($cryptoName)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid input data'
        ]);
        return;
    }

    // Prevent modifying the admin account
    $adminEmail = 'admin@web3guardedbackup.com';
    $q = "SELECT email, balances FROM users WHERE id = ?";
    $stmt = $conn->prepare($q);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User not found'
        ]);
        return;
    }

    $user = $result->fetch_assoc();
    if (isset($user['email']) && $user['email'] === $adminEmail) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Cannot modify admin account balances'
        ]);
        return;
    }

    // Get balances using PDO helper
    require_once __DIR__ . '/balance.php';
    $pdo = getDbConnectionPDO();
    $balances = getUserBalances($pdo, $userId);

    // Delete balance
    unset($balances[$cryptoName]);

    $balancesJson = json_encode($balances);
    $query = "UPDATE users SET balances = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $balancesJson, $userId);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'User balance deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error deleting user balance'
        ]);
    }

    $stmt->close();
}

// Logout admin
function logoutAdmin() {
    session_destroy();
    echo json_encode([
        'success' => true,
        'message' => 'Logged out successfully'
    ]);
}

$conn->close();
?>

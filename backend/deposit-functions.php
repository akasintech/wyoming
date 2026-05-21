<?php
/**
 * deposit-functions.php
 * Handle user deposit submissions and admin deposit approvals
 */

require_once __DIR__ . '/app-bootstrap.php';
startAppSession();

header('Content-Type: application/json');

// Include database connection
require_once 'db.php';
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

// Check user session
function checkUserSession() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized. Please login.'
        ]);
        return false;
    }
    return true;
}

// Get action parameter
$action = $_GET['action'] ?? '';

// Handle different actions
switch ($action) {
    case 'get_cryptocurrencies':
        getCryptocurrencies();
        break;

    case 'get_wallet_address':
        getWalletAddress();
        break;

    case 'submit_deposit':
        submitDeposit();
        break;

    case 'get_pending_deposits':
        getPendingDeposits();
        break;

    case 'approve_deposit':
        approveDeposit();
        break;

    case 'reject_deposit':
        rejectDeposit();
        break;

    case 'delete_pending_deposit':
        deletePendingDeposit();
        break;

    case 'get_user_deposits':
        getUserDeposits();
        break;

    default:
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action'
        ]);
        break;
}

// Get all cryptocurrencies
function getCryptocurrencies() {
    global $conn;

    $query = "SELECT id, name, ticker, address, image, priceUSD, changePercent FROM cryptocurrencies ORDER BY id ASC";
    $result = $conn->query($query);

    if (!$result) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to fetch cryptocurrencies'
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

// Get wallet address for a cryptocurrency
function getWalletAddress() {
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

    $query = "SELECT id, name, ticker, address, image FROM cryptocurrencies WHERE id = ?";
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

// User submits a deposit
function submitDeposit() {
    if (!checkUserSession()) return;

    global $conn;

    $input = json_decode(file_get_contents('php://input'), true);

    $userId = $_SESSION['user_id'];
    $cryptoId = $input['crypto_id'] ?? 0;
    $ticker = $input['ticker'] ?? '';
    $amount = $input['amount'] ?? 0;
    $transactionId = $input['transaction_id'] ?? '';

    // Validation
    if (empty($cryptoId) || empty($ticker) || empty($transactionId)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'All fields are required'
        ]);
        return;
    }

    if (!is_numeric($amount) || $amount <= 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid amount'
        ]);
        return;
    }

    // Check if cryptocurrency exists
    $cryptoCheck = $conn->prepare("SELECT id FROM cryptocurrencies WHERE id = ?");
    $cryptoCheck->bind_param("i", $cryptoId);
    $cryptoCheck->execute();
    $cryptoResult = $cryptoCheck->get_result();
    $cryptoCheck->close();

    if ($cryptoResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Cryptocurrency not found'
        ]);
        return;
    }

    // Check for duplicate transaction ID
    $dupCheck = $conn->prepare("SELECT id FROM pending_deposits WHERE transaction_id = ? AND user_id = ? AND ticker = ?");
    $dupCheck->bind_param("sis", $transactionId, $userId, $ticker);
    $dupCheck->execute();
    $dupResult = $dupCheck->get_result();
    $dupCheck->close();

    if ($dupResult->num_rows > 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'This transaction has already been submitted'
        ]);
        return;
    }

    // Insert pending deposit
    $query = "INSERT INTO pending_deposits (user_id, cryptocurrency_id, ticker, amount, transaction_id, status) VALUES (?, ?, ?, ?, ?, 'pending')";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iisds", $userId, $cryptoId, $ticker, $amount, $transactionId);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Deposit submitted successfully. Pending admin approval.',
            'deposit_id' => $stmt->insert_id
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error submitting deposit'
        ]);
    }

    $stmt->close();
}

// Get pending deposits (Admin only)
function getPendingDeposits() {
    if (!checkAdminAuth()) return;

    global $conn;

    $query = "SELECT 
        pd.id,
        pd.user_id,
        pd.cryptocurrency_id,
        pd.ticker,
        pd.amount,
        pd.transaction_id,
        pd.status,
        pd.created_at,
        u.full_name,
        u.email,
        c.name as crypto_name
        FROM pending_deposits pd
        JOIN users u ON pd.user_id = u.id
        JOIN cryptocurrencies c ON pd.cryptocurrency_id = c.id
        ORDER BY pd.created_at DESC";

    $result = $conn->query($query);

    if (!$result) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to fetch pending deposits'
        ]);
        return;
    }

    $deposits = [];
    while ($row = $result->fetch_assoc()) {
        $deposits[] = $row;
    }

    echo json_encode([
        'success' => true,
        'deposits' => $deposits
    ]);
}

// Approve deposit (Admin only)
function approveDeposit() {
    if (!checkAdminAuth()) return;

    global $conn;

    $input = json_decode(file_get_contents('php://input'), true);

    $depositId = $input['deposit_id'] ?? 0;
    $adminNotes = $input['admin_notes'] ?? '';
    $adminId = $_SESSION['user_id'];

    if (empty($depositId)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Deposit ID required'
        ]);
        return;
    }

    // Get deposit details
    $getDeposit = $conn->prepare("SELECT user_id, ticker, amount, cryptocurrency_id FROM pending_deposits WHERE id = ? AND status = 'pending'");
    $getDeposit->bind_param("i", $depositId);
    $getDeposit->execute();
    $depositResult = $getDeposit->get_result();
    $getDeposit->close();

    if ($depositResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Deposit not found or already processed'
        ]);
        return;
    }

    $deposit = $depositResult->fetch_assoc();
    $userId = $deposit['user_id'];
    $ticker = $deposit['ticker'];
    $amount = $deposit['amount'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Update deposit status
        $updateDeposit = $conn->prepare("UPDATE pending_deposits SET status = 'approved', admin_notes = ?, approved_by = ?, approved_at = NOW() WHERE id = ?");
        $updateDeposit->bind_param("sii", $adminNotes, $adminId, $depositId);
        $updateDeposit->execute();
        $updateDeposit->close();

        // Get user's current balance using helper
        require_once 'balance.php';
        $pdo = getDbConnectionPDO();
        $balances = getUserBalances($pdo, $userId);

        // Add to balance
        $currentBalance = isset($balances[$ticker]) ? floatval($balances[$ticker]) : 0;
        $balances[$ticker] = $currentBalance + floatval($amount);

        // Update user balance
        $balancesJson = json_encode($balances);
        $updateUser = $conn->prepare("UPDATE users SET balances = ? WHERE id = ?");
        $updateUser->bind_param("si", $balancesJson, $userId);
        $updateUser->execute();
        $updateUser->close();

        $conn->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Deposit approved successfully',
            'new_balance' => $balances[$ticker]
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error approving deposit: ' . $e->getMessage()
        ]);
    }
}

// Reject deposit (Admin only)
function rejectDeposit() {
    if (!checkAdminAuth()) return;

    global $conn;

    $input = json_decode(file_get_contents('php://input'), true);

    $depositId = $input['deposit_id'] ?? 0;
    $adminNotes = $input['admin_notes'] ?? '';
    $adminId = $_SESSION['user_id'];

    if (empty($depositId)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Deposit ID required'
        ]);
        return;
    }

    $query = "UPDATE pending_deposits SET status = 'rejected', admin_notes = ?, approved_by = ? WHERE id = ? AND status = 'pending'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sii", $adminNotes, $adminId, $depositId);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Deposit rejected successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error rejecting deposit'
        ]);
    }

    $stmt->close();
}

// Get user's deposit history
function getUserDeposits() {
    if (!checkUserSession()) return;

    global $conn;

    $userId = $_SESSION['user_id'];

    $query = "SELECT 
        id,
        ticker,
        amount,
        transaction_id,
        status,
        admin_notes,
        created_at,
        approved_at
        FROM pending_deposits
        WHERE user_id = ?
        ORDER BY created_at DESC";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    $deposits = [];
    while ($row = $result->fetch_assoc()) {
        $deposits[] = $row;
    }

    echo json_encode([
        'success' => true,
        'deposits' => $deposits
    ]);
}

// Delete pending deposit (Admin only)
function deletePendingDeposit() {
    if (!checkAdminAuth()) return;

    global $conn;

    $input = json_decode(file_get_contents('php://input'), true);
    $depositId = $input['deposit_id'] ?? 0;

    if (empty($depositId) || !is_numeric($depositId)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid deposit ID'
        ]);
        return;
    }

    $query = "DELETE FROM pending_deposits WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $depositId);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Pending deposit deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error deleting pending deposit'
        ]);
    }

    $stmt->close();
}

$conn->close();
?>

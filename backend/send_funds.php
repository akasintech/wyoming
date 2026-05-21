<?php
require_once __DIR__ . '/app-bootstrap.php';
startAppSession();
header('Content-Type: application/json'); // Always output JSON

// Check user session
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Include database connection and balance helpers
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/balance.php';
$pdo = getDbConnectionPDO();

// Get POST data (assuming JSON)
$input = json_decode(file_get_contents('php://input'), true);
$ticker = $input['ticker'] ?? '';
$amount = floatval($input['amount'] ?? 0);
$address = $input['address'] ?? '';

if (!$ticker || !$amount || !$address) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

// Get user balances using helper
$userId = $_SESSION['user_id'];
$balances = getUserBalances($pdo, $userId);
$currentBalance = floatval($balances[$ticker] ?? 0);

if ($currentBalance < $amount) {
    echo json_encode(['success'=>false,'message'=>'Insufficient balance']);
    exit;
}

// Deduct the amount and update user balances in DB
$balances[$ticker] = $currentBalance - $amount;
$stmt = $pdo->prepare("UPDATE users SET balances = ? WHERE id = ?");
$stmt->execute([json_encode($balances), $userId]);

echo json_encode([
    'success' => true,
    'message' => "Sent $amount $ticker to $address",
    'newBalance' => $balances[$ticker]
]);

<?php
/**
 * swap.php
 * Endpoint to swap user's crypto balances.
 */

require_once __DIR__ . '/app-bootstrap.php';
startAppSession();
header('Content-Type: application/json');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/balance.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$fromTicker = strtoupper($input['fromTicker'] ?? '');
$toTicker = strtoupper($input['toTicker'] ?? '');
$amountIn = floatval($input['amountIn'] ?? 0);
$amountOut = floatval($input['amountOut'] ?? 0);

if (!$fromTicker || !$toTicker || $amountIn <= 0 || $amountOut <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    $pdo = getDbConnectionPDO();
    $userId = intval($_SESSION['user_id']);
    
    // Start transaction
    $pdo->beginTransaction();
    
    $balances = getUserBalances($pdo, $userId);
    
    $currentFromBalance = floatval($balances[$fromTicker] ?? 0);
    
    if ($currentFromBalance < $amountIn) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Insufficient balance for ' . $fromTicker]);
        exit;
    }
    
    // Deduct from token
    $balances[$fromTicker] = $currentFromBalance - $amountIn;
    // Add to token
    $currentToBalance = floatval($balances[$toTicker] ?? 0);
    $balances[$toTicker] = $currentToBalance + $amountOut;
    
    // Update db
    $stmt = $pdo->prepare("UPDATE users SET balances = ? WHERE id = ?");
    $stmt->execute([json_encode($balances), $userId]);
    
    $pdo->commit();
    
    refreshUserBalancesInSession($pdo, $userId);
    
    echo json_encode(['success' => true, 'message' => 'Swap successful', 'balances' => $balances]);
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>

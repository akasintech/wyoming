<?php
/**
 * balance_api.php
 * Simple API endpoints to return fresh user balances from the database.
 */

require_once __DIR__ . '/app-bootstrap.php';
startAppSession();
header('Content-Type: application/json');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/balance.php';

if (!isset($_GET['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Action required']);
    exit;
}

$action = $_GET['action'];

if ($action === 'get_balances') {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit;
    }

    try {
        $pdo = getDbConnectionPDO();
        $balances = getUserBalances($pdo, intval($_SESSION['user_id']));
        echo json_encode(['success' => true, 'balances' => $balances]);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

if ($action === 'get_balance') {
    $ticker = $_GET['ticker'] ?? '';
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit;
    }
    if (!$ticker) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ticker required']);
        exit;
    }

    try {
        $pdo = getDbConnectionPDO();
        $bal = getUserBalanceForTicker($pdo, intval($_SESSION['user_id']), strtoupper($ticker));
        echo json_encode(['success' => true, 'ticker' => strtoupper($ticker), 'balance' => $bal]);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Unknown action']);

?>

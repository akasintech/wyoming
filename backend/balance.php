<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Fetch the balances JSON for a user and decode into an associative array.
 *
 * @param PDO $pdo
 * @param int $userId
 * @return array Associative array of ticker => balance
 */
function getUserBalances(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare("SELECT balances FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $balancesJson = $stmt->fetchColumn();

    if (!$balancesJson) return [];

    $decoded = json_decode($balancesJson, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Convenience to get a single ticker balance for a user.
 *
 * @param PDO $pdo
 * @param int $userId
 * @param string $ticker
 * @return float
 */
function getUserBalanceForTicker(PDO $pdo, int $userId, string $ticker): float {
    $balances = getUserBalances($pdo, $userId);
    if (!isset($balances[$ticker])) return 0.0;
    return floatval($balances[$ticker]);
}

/**
 * Optionally refresh the balances JSON stored in $_SESSION from the DB.
 * This is useful if some parts of the app still rely on session values.
 *
 * @param PDO $pdo
 * @param int $userId
 */
function refreshUserBalancesInSession(PDO $pdo, int $userId): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        if (function_exists('startAppSession')) {
            startAppSession();
        } else {
            session_start();
        }
    }

    $balances = getUserBalances($pdo, $userId);
    $_SESSION['balances'] = json_encode($balances);
}

?>

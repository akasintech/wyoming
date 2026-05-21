<?php
/**
 * crypto-api.php
 * Fetch cryptocurrency prices from CoinGecko API
 * Can be called periodically to update crypto prices
 */

// Include database connection
require_once 'db.php';
$conn = getDbConnection();

/**
 * Fetch crypto prices from CoinGecko API
 * CoinGecko API is free and doesn't require authentication
 */
function fetchCryptoPrices() {
    global $conn;

    // Get all cryptocurrencies from database
    $query = "SELECT id, ticker FROM cryptocurrencies";
    $result = $conn->query($query);

    if (!$result) {
        return [
            'success' => false,
            'message' => 'Failed to fetch cryptocurrencies'
        ];
    }

    $cryptos = [];
    while ($row = $result->fetch_assoc()) {
        $cryptos[] = $row;
    }

    if (empty($cryptos)) {
        return [
            'success' => false,
            'message' => 'No cryptocurrencies found'
        ];
    }

    // Map tickers to CoinGecko IDs
    $tickerMap = [
        'BTC' => 'bitcoin',
        'ETH' => 'ethereum',
        'LTC' => 'litecoin',
        'BNB' => 'binancecoin',
        'XRP' => 'ripple',
        'USDT' => 'tether',
        'SOL' => 'solana',
        'DOGE' => 'dogecoin',
        'ADA' => 'cardano',
        'PEPE' => 'pepe',
        'FIGR_HELOC' => 'figaro',
        'WEETH' => 'wrapped-ethereum',
        'XDC' => 'xdc-network',
        'XLM' => 'stellar',
        'ALGORAND' => 'algorand',
        'HNT' => 'helium'
    ];

    $geckoIds = [];
    $cryptoIdMap = [];

    foreach ($cryptos as $crypto) {
        $ticker = strtoupper($crypto['ticker']);
        if (isset($tickerMap[$ticker])) {
            $geckoIds[] = $tickerMap[$ticker];
            $cryptoIdMap[$ticker] = $crypto['id'];
        }
    }

    if (empty($geckoIds)) {
        return [
            'success' => false,
            'message' => 'No supported cryptocurrencies found'
        ];
    }

    // Fetch prices from CoinGecko API
    $geckoUrl = 'https://api.coingecko.com/api/v3/simple/price';
    $params = [
        'ids' => implode(',', $geckoIds),
        'vs_currencies' => 'usd',
        'include_market_cap' => 'false',
        'include_24hr_vol' => 'false',
        'include_24hr_change' => 'true',
        'include_last_updated_at' => 'false'
    ];

    $url = $geckoUrl . '?' . http_build_query($params);

    // Make API request with timeout
    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'header' => 'User-Agent: Mozilla/5.0'
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        return [
            'success' => false,
            'message' => 'Failed to fetch prices from CoinGecko API'
        ];
    }

    $data = json_decode($response, true);

    if (!$data) {
        return [
            'success' => false,
            'message' => 'Invalid API response'
        ];
    }

    // Update cryptocurrencies table with fetched prices
    $updatedCount = 0;
    foreach ($tickerMap as $ticker => $geckoId) {
        if (isset($data[$geckoId]) && isset($cryptoIdMap[$ticker])) {
            $cryptoId = $cryptoIdMap[$ticker];
            $priceData = $data[$geckoId];

            $priceUSD = isset($priceData['usd']) ? floatval($priceData['usd']) : 0;
            $changePercent = isset($priceData['usd_24h_change']) ? floatval($priceData['usd_24h_change']) : 0;

            $updateQuery = "UPDATE cryptocurrencies SET priceUSD = ?, changePercent = ? WHERE id = ?";
            $stmt = $conn->prepare($updateQuery);
            $stmt->bind_param("ddi", $priceUSD, $changePercent, $cryptoId);

            if ($stmt->execute()) {
                $updatedCount++;
            }
            $stmt->close();
        }
    }

    return [
        'success' => true,
        'message' => "Successfully updated $updatedCount cryptocurrency prices",
        'updated' => $updatedCount
    ];
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';

    if ($action === 'update_prices') {
        $result = fetchCryptoPrices();
        header('Content-Type: application/json');
        echo json_encode($result);
    } else if ($action === 'get_prices') {
        // Return all current prices
        $query = "SELECT id, name, ticker, priceUSD, changePercent FROM cryptocurrencies ORDER BY id ASC";
        $result = $conn->query($query);

        if (!$result) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Failed to fetch prices'
            ]);
            $conn->close();
            exit;
        }

        $prices = [];
        while ($row = $result->fetch_assoc()) {
            $prices[] = $row;
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'prices' => $prices
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action'
        ]);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
}

$conn->close();
?>

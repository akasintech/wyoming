<?php
/**
 * get_user_llcs.php
 * Retrieve LLC formation applications for the logged-in user
 */

require_once __DIR__ . '/app-bootstrap.php';
startAppSession();

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access. Please log in.'
    ]);
    exit;
}

require_once __DIR__ . '/db.php';
$conn = getDbConnection();

$userId = $_SESSION['user_id'];

// Fetch all applications
$stmt = $conn->prepare("SELECT id, formation_state, entity_type, company_name, business_ending, first_name, last_name, email, phone, street_address, unit_apartment, city, country, postal_code, partner_code, status, admin_notes, created_at FROM llc_applications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$llcs = [];
while ($row = $result->fetch_assoc()) {
    $llcs[] = [
        'id' => (int)$row['id'],
        'formation_state' => $row['formation_state'],
        'entity_type' => $row['entity_type'],
        'company_name' => $row['company_name'],
        'business_ending' => $row['business_ending'],
        'first_name' => $row['first_name'],
        'last_name' => $row['last_name'],
        'email' => $row['email'],
        'phone' => $row['phone'],
        'street_address' => $row['street_address'],
        'unit_apartment' => $row['unit_apartment'],
        'city' => $row['city'],
        'country' => $row['country'],
        'postal_code' => $row['postal_code'],
        'partner_code' => $row['partner_code'],
        'status' => $row['status'],
        'admin_notes' => $row['admin_notes'],
        'created_at' => $row['created_at']
    ];
}

$stmt->close();
$conn->close();

echo json_encode([
    'success' => true,
    'llcs' => $llcs
]);
?>

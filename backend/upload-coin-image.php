<?php
/**
 * upload-coin-image.php
 * Handle cryptocurrency image uploads
 * Creates directory structure: images/{ticker}/image.{ext}
 */

require_once __DIR__ . '/app-bootstrap.php';
startAppSession();

header('Content-Type: application/json');

// Check admin authentication
$adminEmail = 'admin@web3guardedbackup.com';
if (!isset($_SESSION['email']) || $_SESSION['email'] !== $adminEmail) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Admin only.'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'No file uploaded or upload error'
    ]);
    exit;
}

$ticker = $_POST['ticker'] ?? '';

if (empty($ticker)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Ticker is required'
    ]);
    exit;
}

// Sanitize ticker (alphanumeric only)
$ticker = preg_replace('/[^a-zA-Z0-9]/', '', strtoupper($ticker));

if (empty($ticker)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid ticker'
    ]);
    exit;
}

$file = $_FILES['image'];
$fileName = basename($file['name']);
$fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

// Allowed extensions
$allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

if (!in_array($fileType, $allowedTypes)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid file type. Allowed: jpg, jpeg, png, gif, webp'
    ]);
    exit;
}

// Create directory structure: images/{ticker}/
$uploadDir = __DIR__ . '/images/' . $ticker;

if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create upload directory'
        ]);
        exit;
    }
}

// Generate unique filename to avoid conflicts
$newFileName = 'coin.' . $fileType;
$uploadPath = $uploadDir . '/' . $newFileName;

// Move uploaded file
if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
    $relativePath = 'images/' . $ticker . '/' . $newFileName;
    
    echo json_encode([
        'success' => true,
        'message' => 'Image uploaded successfully',
        'path' => $relativePath,
        'fullPath' => $uploadPath
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to move uploaded file'
    ]);
}
?>

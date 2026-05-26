<?php

/**
 * llc-management-api.php
 * API for admin LLC management (review, approve, reject, fetch)
 */

require_once __DIR__ . '/app-bootstrap.php';
startAppSession();

header('Content-Type: application/json');

// Admin authentication check
function checkAdminAuth()
{
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['email'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $adminEmail = 'admin@securewyoming.com';
    if ($_SESSION['email'] !== $adminEmail) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden']);
        exit;
    }
}

checkAdminAuth();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/llc_mailer.php';

$action = $_GET['action'] ?? $_POST['action'] ?? null;

switch ($action) {
    case 'get_pending_llcs':
        getPendingLlcs();
        break;

    case 'get_all_llcs':
        getAllLlcs();
        break;

    case 'get_llc_detail':
        getLlcDetail();
        break;

    case 'approve_llc':
        approveLlc();
        break;

    case 'reject_llc':
        rejectLlc();
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

/**
 * Get all pending LLCs with user details
 */
function getPendingLlcs()
{
    $conn = getDbConnection();

    $sql = "SELECT 
        la.id,
        la.user_id,
        la.formation_state,
        la.entity_type,
        la.company_name,
        la.first_name,
        la.last_name,
        la.email,
        la.phone,
        la.status,
        la.created_at,
        u.username,
        u.wallet_id
    FROM llc_applications la
    JOIN users u ON la.user_id = u.id
    WHERE la.status = 'pending'
    ORDER BY la.created_at DESC";

    $result = $conn->query($sql);
    $llcs = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $llcs[] = [
                'id' => (int)$row['id'],
                'user_id' => (int)$row['user_id'],
                'formation_state' => $row['formation_state'],
                'entity_type' => $row['entity_type'],
                'company_name' => $row['company_name'],
                'applicant_name' => $row['first_name'] . ' ' . $row['last_name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'username' => $row['username'],
                'wallet_id' => $row['wallet_id'],
                'status' => $row['status'],
                'created_at' => $row['created_at']
            ];
        }
    }

    echo json_encode(['success' => true, 'llcs' => $llcs]);
    $conn->close();
}

/**
 * Get all LLCs with filtering options
 */
function getAllLlcs()
{
    $conn = getDbConnection();
    $status = $_GET['status'] ?? 'all';

    $sql = "SELECT 
        la.id,
        la.user_id,
        la.formation_state,
        la.entity_type,
        la.company_name,
        la.first_name,
        la.last_name,
        la.email,
        la.status,
        la.created_at,
        la.updated_at,
        u.username,
        u.wallet_id
    FROM llc_applications la
    JOIN users u ON la.user_id = u.id";

    if ($status !== 'all') {
        $sql .= " WHERE la.status = '" . $conn->real_escape_string($status) . "'";
    }

    $sql .= " ORDER BY la.created_at DESC LIMIT 100";

    $result = $conn->query($sql);
    $llcs = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $llcs[] = [
                'id' => (int)$row['id'],
                'user_id' => (int)$row['user_id'],
                'formation_state' => $row['formation_state'],
                'entity_type' => $row['entity_type'],
                'company_name' => $row['company_name'],
                'applicant_name' => $row['first_name'] . ' ' . $row['last_name'],
                'email' => $row['email'],
                'status' => $row['status'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
                'username' => $row['username'],
                'wallet_id' => $row['wallet_id']
            ];
        }
    }

    echo json_encode(['success' => true, 'llcs' => $llcs]);
    $conn->close();
}

/**
 * Get detailed LLC information
 */
function getLlcDetail()
{
    $llcId = (int)($_GET['llc_id'] ?? 0);

    if (!$llcId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid LLC ID']);
        return;
    }

    $conn = getDbConnection();
    $stmt = $conn->prepare("SELECT 
        la.*,
        u.username,
        u.wallet_id,
        u.created_at as user_created_at
    FROM llc_applications la
    JOIN users u ON la.user_id = u.id
    WHERE la.id = ?");

    $stmt->bind_param("i", $llcId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'LLC not found']);
        $stmt->close();
        $conn->close();
        return;
    }

    $row = $result->fetch_assoc();
    echo json_encode(['success' => true, 'llc' => $row]);

    $stmt->close();
    $conn->close();
}

/**
 * Approve LLC and send email notification
 */
function approveLlc()
{
    $llcId = (int)($_POST['llc_id'] ?? 0);
    $adminNotes = $_POST['admin_notes'] ?? '';

    if (!$llcId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid LLC ID']);
        return;
    }

    $conn = getDbConnection();

    // Get LLC details
    $stmt = $conn->prepare("SELECT la.*, u.email, u.full_name FROM llc_applications la JOIN users u ON la.user_id = u.id WHERE la.id = ?");
    $stmt->bind_param("i", $llcId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'LLC not found']);
        $stmt->close();
        $conn->close();
        return;
    }

    $llc = $result->fetch_assoc();
    $stmt->close();

    // Update status to approved
    $updateStmt = $conn->prepare("UPDATE llc_applications SET status = 'approved', admin_notes = ?, updated_at = NOW() WHERE id = ?");
    $updateStmt->bind_param("si", $adminNotes, $llcId);

    if ($updateStmt->execute()) {
        // Send approval email
        $emailSent = sendLlcStatusEmail(
            $llc['email'],
            $llc['first_name'] . ' ' . $llc['last_name'],
            $llc['company_name'],
            'approved',
            $adminNotes
        );

        echo json_encode([
            'success' => true,
            'message' => 'LLC approved successfully' . ($emailSent ? ' and email sent' : ''),
            'email_sent' => $emailSent
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }

    $updateStmt->close();
    $conn->close();
}

/**
 * Reject LLC and send email notification with optional reason
 */
function rejectLlc()
{
    $llcId = (int)($_POST['llc_id'] ?? 0);
    $rejectionReason = $_POST['rejection_reason'] ?? '';
    $adminNotes = $_POST['admin_notes'] ?? '';

    if (!$llcId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid LLC ID']);
        return;
    }

    $conn = getDbConnection();

    // Get LLC details
    $stmt = $conn->prepare("SELECT la.*, u.email, u.full_name FROM llc_applications la JOIN users u ON la.user_id = u.id WHERE la.id = ?");
    $stmt->bind_param("i", $llcId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'LLC not found']);
        $stmt->close();
        $conn->close();
        return;
    }

    $llc = $result->fetch_assoc();
    $stmt->close();

    // Combine rejection reason and admin notes
    $notes = $rejectionReason ? "Rejection Reason: " . $rejectionReason : '';
    if ($adminNotes) {
        $notes .= ($notes ? "\n\nAdditional Notes: " : "Additional Notes: ") . $adminNotes;
    }

    // Update status to rejected
    $updateStmt = $conn->prepare("UPDATE llc_applications SET status = 'rejected', admin_notes = ?, updated_at = NOW() WHERE id = ?");
    $updateStmt->bind_param("si", $notes, $llcId);

    if ($updateStmt->execute()) {
        // Send rejection email
        $emailSent = sendLlcStatusEmail(
            $llc['email'],
            $llc['first_name'] . ' ' . $llc['last_name'],
            $llc['company_name'],
            'rejected',
            $rejectionReason ?: $adminNotes
        );

        echo json_encode([
            'success' => true,
            'message' => 'LLC rejected and email sent' . ($emailSent ? ' successfully' : ' (with errors)'),
            'email_sent' => $emailSent
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }

    $updateStmt->close();
    $conn->close();
}

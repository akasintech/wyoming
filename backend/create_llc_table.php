<?php
/**
 * create_llc_table.php
 * Creates the llc_applications table in the database if it doesn't exist.
 */

require_once __DIR__ . '/db.php';

try {
    $conn = getDbConnection();
    
    $sql = "CREATE TABLE IF NOT EXISTS llc_applications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        formation_state VARCHAR(100) NOT NULL,
        entity_type VARCHAR(50) NOT NULL,
        company_name VARCHAR(255) NOT NULL,
        business_ending VARCHAR(100) NOT NULL,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        phone VARCHAR(50) NOT NULL,
        street_address VARCHAR(255) NOT NULL,
        unit_apartment VARCHAR(100) DEFAULT NULL,
        city VARCHAR(100) NOT NULL,
        country VARCHAR(100) NOT NULL,
        postal_code VARCHAR(50) NOT NULL,
        partner_code VARCHAR(50) DEFAULT NULL,
        status ENUM('pending', 'approved', 'processing', 'rejected') DEFAULT 'pending',
        admin_notes TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_status (status),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

    if ($conn->query($sql) === TRUE) {
        echo json_encode([
            'success' => true,
            'message' => 'llc_applications table checked/created successfully.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Error creating table: ' . $conn->error
        ]);
    }
    
    $conn->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Exception occurred: ' . $e->getMessage()
    ]);
}
?>

<?php
require_once 'db.php';

// Create audit_log table if it doesn't exist
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS audit_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            action VARCHAR(100) NOT NULL,
            table_name VARCHAR(50) NOT NULL,
            record_id INT NOT NULL,
            details TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )
    ");
    
    // Add missing columns to rph table if they don't exist
    $pdo->exec("
        ALTER TABLE rph 
        ADD COLUMN IF NOT EXISTS tarikh_pengesahan TIMESTAMP NULL,
        ADD COLUMN IF NOT EXISTS pengesah_id INT NULL,
        ADD COLUMN IF NOT EXISTS sebab_penolakan TEXT NULL,
        ADD INDEX IF NOT EXISTS idx_rph_status (status),
        ADD INDEX IF NOT EXISTS idx_rph_guru (guru_id),
        ADD INDEX IF NOT EXISTS idx_rph_tarikh (tarikh)
    ");
    
    echo "Database tables updated successfully!";
    
} catch (PDOException $e) {
    echo "Error updating database: " . $e->getMessage();
}
?>

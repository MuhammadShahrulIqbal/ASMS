<?php
require_once 'db.php';

// Test database connection and check tables
echo "<h2>Database Status Check</h2>";

// 1. Check users table
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $totalUsers = $stmt->fetchColumn();
    echo "<p>Total Users: <strong>$totalUsers</strong></p>";
    
    // Check by role
    $stmt = $pdo->query("SELECT jawatan, COUNT(*) as count FROM users GROUP BY jawatan");
    while ($row = $stmt->fetch()) {
        echo "<p>- {$row['jawatan']}: {$row['count']}</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error checking users: " . $e->getMessage() . "</p>";
}

// 2. Check RPH table
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM rph");
    $totalRPH = $stmt->fetchColumn();
    echo "<p>Total RPH: <strong>$totalRPH</strong></p>";
    
    // Check by status
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM rph GROUP BY status");
    while ($row = $stmt->fetch()) {
        echo "<p>- {$row['status']}: {$row['count']}</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error checking RPH: " . $e->getMessage() . "</p>";
}

// 3. Test the exact queries from admindashboard.php
echo "<h3>Testing Admin Dashboard Queries</h3>";

try {
    // Test teacher count
    $teachersCount = $pdo->query("SELECT COUNT(*) FROM users WHERE jawatan = 'guru'")->fetchColumn();
    echo "<p>Teachers Count: <strong>$teachersCount</strong></p>";
    
    // Test admin count
    $adminsCount = $pdo->query("SELECT COUNT(*) FROM users WHERE jawatan = 'pentadbir'")->fetchColumn();
    echo "<p>Admins Count: <strong>$adminsCount</strong></p>";
    
    // Test RPH verification query
    $stmt = $pdo->query("
        SELECT r.*, u.nama as guru_nama 
        FROM rph r 
        JOIN users u ON r.guru_id = u.id 
        WHERE r.status IN ('Draf', 'Menunggu') 
        ORDER BY r.tarikh DESC, r.created_at DESC 
        LIMIT 5
    ");
    $rph_verification = $stmt->fetchAll();
    echo "<p>RPH for Verification: <strong>" . count($rph_verification) . "</strong></p>";
    
    // Test RPH rejected query
    $stmt = $pdo->query("
        SELECT r.*, u.nama as guru_nama 
        FROM rph r 
        JOIN users u ON r.guru_id = u.id 
        WHERE r.status = 'Ditolak' 
        ORDER BY r.updated_at DESC 
        LIMIT 5
    ");
    $rph_ditolak = $stmt->fetchAll();
    echo "<p>RPH Rejected: <strong>" . count($rph_ditolak) . "</strong></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error in dashboard queries: " . $e->getMessage() . "</p>";
}

// 4. Check if tables exist at all
echo "<h3>Table Existence Check</h3>";
$tables = ['users', 'rph', 'acara'];
foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✓ Table '$table' exists</p>";
        } else {
            echo "<p style='color: red;'>✗ Table '$table' does not exist</p>";
        }
    } catch (PDOException $e) {
        echo "<p style='color: red;'>Error checking table '$table': " . $e->getMessage() . "</p>";
    }
}
?>

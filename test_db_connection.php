<?php
require_once 'db.php';

echo "<h2>Database Connection Test</h2>";

// Test connection
try {
    $pdo->query("SELECT 1");
    echo "<p style='color: green;'>✓ Database connection successful</p>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Check if users table exists
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Users table exists</p>";
        
        // Check table structure
        $stmt = $pdo->query("DESCRIBE users");
        echo "<h3>Users Table Structure:</h3>";
        echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
        while ($row = $stmt->fetch()) {
            echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td></tr>";
        }
        echo "</table>";
        
        // Count users by role
        echo "<h3>User Counts:</h3>";
        $stmt = $pdo->query("SELECT jawatan, COUNT(*) as count FROM users GROUP BY jawatan");
        while ($row = $stmt->fetch()) {
            echo "<p>{$row['jawatan']}: {$row['count']}</p>";
        }
        
        // Total users
        $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        echo "<p><strong>Total Users: $totalUsers</strong></p>";
        
    } else {
        echo "<p style='color: red;'>✗ Users table does not exist</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error checking users table: " . $e->getMessage() . "</p>";
}

// Check if rph table exists
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'rph'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ RPH table exists</p>";
        
        // Check table structure
        $stmt = $pdo->query("DESCRIBE rph");
        echo "<h3>RPH Table Structure:</h3>";
        echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
        while ($row = $stmt->fetch()) {
            echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td></tr>";
        }
        echo "</table>";
        
        // Count RPH by status
        echo "<h3>RPH Counts by Status:</h3>";
        $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM rph GROUP BY status");
        while ($row = $stmt->fetch()) {
            echo "<p>{$row['status']}: {$row['count']}</p>";
        }
        
        // Total RPH
        $totalRPH = $pdo->query("SELECT COUNT(*) FROM rph")->fetchColumn();
        echo "<p><strong>Total RPH: $totalRPH</strong></p>";
        
    } else {
        echo "<p style='color: red;'>✗ RPH table does not exist</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error checking RPH table: " . $e->getMessage() . "</p>";
}

// List all tables
echo "<h3>All Tables in Database:</h3>";
try {
    $stmt = $pdo->query("SHOW TABLES");
    echo "<ul>";
    while ($row = $stmt->fetch()) {
        echo "<li>" . $row[0] . "</li>";
    }
    echo "</ul>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error listing tables: " . $e->getMessage() . "</p>";
}
?>

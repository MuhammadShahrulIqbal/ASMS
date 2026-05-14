<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir']);

header('Content-Type: application/json');

$rphId = $_GET['id'] ?? '';

if (empty($rphId)) {
    echo json_encode(['success' => false, 'message' => 'ID RPH tidak diberikan']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.nama as guru_nama 
        FROM rph r 
        JOIN users u ON r.guru_id = u.id 
        WHERE r.id = ?
    ");
    $stmt->execute([$rphId]);
    $rph = $stmt->fetch();
    
    if (!$rph) {
        echo json_encode(['success' => false, 'message' => 'RPH tidak dijumpai']);
        exit;
    }
    
    echo json_encode(['success' => true, 'data' => $rph]);
} catch (PDOException $e) {
    error_log("Get RPH details error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Ralat sistem. Sila cuba lagi.']);
}
?>

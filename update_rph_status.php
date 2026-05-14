<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $id = $input['id'] ?? '';
    $status = $input['status'] ?? '';
    $sebab = $input['sebab'] ?? '';
    
    if (empty($id) || empty($status)) {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
        exit;
    }
    
    try {
        if ($status === 'Ditolak' && empty($sebab)) {
            echo json_encode(['success' => false, 'message' => 'Sebab penolakan diperlukan']);
            exit;
        }
        
        if ($status === 'Ditolak') {
            $stmt = $pdo->prepare("
                UPDATE rph 
                SET status = ?, sebab_penolakan = ?, tarikh_pengesahan = NOW(), pengesah_id = ? 
                WHERE id = ?
            ");
            $stmt->execute([$status, $sebab, $_SESSION['user_id'], $id]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE rph 
                SET status = ?, tarikh_pengesahan = NOW(), pengesah_id = ?, sebab_penolakan = NULL
                WHERE id = ?
            ");
            $stmt->execute([$status, $_SESSION['user_id'], $id]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Status RPH berjaya dikemaskini']);
    } catch (PDOException $e) {
        error_log("Update RPH status error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Ralat sistem. Sila cuba lagi.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method tidak dibenarkan']);
}
?>

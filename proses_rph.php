<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';
require_role('pentadbir');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rph_id = $_POST['rph_id'];
    $action = $_POST['action'];

    try {
        if ($action === 'sah') {
            // Jika sah, kosongkan ulasan lama
            $stmt = $pdo->prepare("UPDATE rph SET status = 'Disahkan', sebab_penolakan = NULL, tarikh_pengesahan = NOW(), pengesah_id = ? WHERE id = ?");
            $stmt->execute([$_SESSION['user_id'], $rph_id]);
        } 
        elseif ($action === 'tolak') {
            // Jika tolak, simpan ulasan/justifikasi
            $justifikasi = trim($_POST['justifikasi']);
            $stmt = $pdo->prepare("UPDATE rph SET status = 'Ditolak', sebab_penolakan = ?, tarikh_pengesahan = NOW(), pengesah_id = ? WHERE id = ?");
            $stmt->execute([$justifikasi, $_SESSION['user_id'], $rph_id]);
        }
        header("Location: s_laporanrph.php?success=1");
    } catch (PDOException $e) {
        error_log($e->getMessage());
        header("Location: s_laporanrph.php?error=1");
    }
    exit();
}
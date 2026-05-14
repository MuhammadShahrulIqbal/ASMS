<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir']);

$rph_id = $_GET['id'] ?? '';

if (empty($rph_id)) {
    header('Location: admin_laporan_rph.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT guru_id FROM rph WHERE id = ?");
    $stmt->execute([$rph_id]);
    $rph = $stmt->fetch();
    
    if (!$rph) {
        header('Location: admin_laporan_rph.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Get RPH error: " . $e->getMessage());
    header('Location: admin_laporan_rph.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM rph WHERE id = ?");
            $stmt->execute([$rph_id]);
            
            $_SESSION['success'] = 'RPH berjaya dipadam!';
        } catch (PDOException $e) {
            error_log("Delete RPH error: " . $e->getMessage());
            $_SESSION['error'] = 'Ralat sistem. Sila cuba lagi.';
        }
    }
    
    header('Location: admin_laporan_rph.php');
    exit;
}
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ASMS | Padam RPH</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    :root {
      --sidebar: #b79a82;   
      --sidebar-dark: #a08268;
      --accent: #e74c3c;    
      --bg: #f3f4f6;        
      --card: #ffffff;      
      --text: #1f2937;      
      --muted: #6b7280;     
    }
    *{box-sizing:border-box}
    body{
        margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
        background:var(--bg);color:var(--text)
    }
    .layout{
        display:grid;
        grid-template-columns:240px 1fr;
        min-height:100vh;
    }
    .sidebar{
        background:linear-gradient(180deg,var(--sidebar),var(--sidebar-dark));
        padding:16px;
        position: fixed;
        top:0;
        left:0;
        width: 240px;
        height:100vh;
        display:flex;
        flex-direction:column;
        justify-content:space-between;
        color:#fff
        overflow-y:auto;
        z-index: 10;
    }
    .brand {
        display: flex;
        gap: 12px;
        align-items: center; 
        margin-bottom: 24px;
    }
    .brand-badge {
        width: 110px; 
        height: 42px; 
        display: flex;
        justify-content: space-between; 
        align-items: center;
    }

    .brand-badge img {
        width: 60px; 
        height: auto;
        display: block;
    }
    .nav{
        display:flex;
        flex-direction:column;
        gap:5px
    }
    .nav a{
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px 12px;
        border-radius:12px;
        color:#fff;
        text-decoration:none;
        opacity:.95;
        transition:.2s
    }
    .nav a:hover{
        background:#00000019
    }
    .nav a.active{
        background:var(--accent);
    }
    .footer-nav a{
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px 12px;
        border-radius:12px;
        color:#fff;
        text-decoration:none;
        opacity:.95
    }
    .footer-nav a:hover{
        background:#00000019
    }
    .main{
        grid-column:2 / 3;
        padding:24px
        max-width; 1300px;
        margin-right:auto;
        margin-left:auto;
    }
    .topbar{
        display:flex;
        justify-content:space-between;
        align-items:center;
        gap:12px;
        margin-bottom:20px
    }
    .profile{
        display:flex;
        gap:10px;
        align-items:center;
        background:var(--card);
        padding:8px 12px;
        border-radius:16px;
        box-shadow:0 1px 2px rgba(0,0,0,.06)
    }
    .avatar{
        width:40px;
        height:40px;
        border-radius:999px;
        background:var(--accent);
        display:grid;
        place-items:center;
        color:#fff;
        font: weight 700px;
    }
    .muted{
        color:var(--muted)
    }
    .heading{
        font-size:24px;
        font-weight:800
    }
    .content-card {
        background: white; border-radius: 16px; padding: 40px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        text-align: center;
        max-width: 500px;
        margin: 50px auto;
    }
    .warning-icon {
        font-size: 64px;
        color: var(--accent);
        margin-bottom: 20px;
    }
    .warning-title {
        font-size: 24px;
        font-weight: 700;
        color: var(--text);
        margin-bottom: 15px;
    }
    .warning-message {
        font-size: 16px;
        color: var(--muted);
        margin-bottom: 30px;
        line-height: 1.5;
    }
    .btn {
        padding: 12px 24px; 
        border-radius: 8px; 
        cursor: pointer;
        font-weight: 600; 
        border: none; 
        transition: 0.3s;
        font-size: 14px; 
        display: inline-flex; 
        align-items: center; 
        gap: 8px;
        text-decoration: none;
        margin: 0 10px;
    }
    .btn-danger { 
        background: #ef4444; 
        color: white; 
    }
    .btn-danger:hover { 
        background: #dc2626; 
    }
    .btn-secondary { 
        background: #6b7280; 
        color: white; 
        border: 1px solid #4b5563;
    }
  </style>
</head>
<body>
  <div class="layout">
    <!-- Sidebar -->
    <aside class="sidebar">
      <div>
        <div class="brand">
          <div class="brand-badge">
          <img src="Gambar/logo_sekolah-removebg-preview.png" alt="Logo 1">
          <img src="Gambar/logo_asms-removebg-preview.png" alt="Logo 2">
          </div>
          <div>
            <div style="font-size:11px;opacity:.8;text-transform:uppercase;letter-spacing:.1em">Sistem</div>
            <div style="font-weight:700">Pengurusan Sekolah</div>
          </div>
        </div>
        <nav class="nav">
          <a href="admindashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
          <a href="adminurusbiodataguru.php"><i class="fa-solid fa-users"></i> Urus Biodata Guru</a>
          <a href="adminlaporankehadiran.php"><i class="fa-solid fa-clipboard-check"></i> Laporan Kehadiran</a>
        </nav>
        
        <div class="nav-label">PENTADBIR SEKOLAH</div>
        <nav class="nav">
          <a href="adminurusbiodatapentadbir.php"><i class="fa-solid fa-user-shield"></i> Urus Biodata Pentadbir</a>
          <a href="urustakwim.php"><i class="fa-solid fa-calendar-days"></i> Urus Takwim</a>
          <a href="admin_laporan_rph.php"><i class="fa-regular fa-file-lines"></i> Laporan RPH</a>
          <a href="tambah_rph.php"><i class="fa-solid fa-plus"></i> Tambah RPH</a>
        </nav>
      </div>
      
      <div class="footer-nav">
        <a href="#"><i class="fa-regular fa-circle-question"></i> QnA</a>
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Keluar</a>
      </div>
    </aside>

    <!-- Main content -->
    <main class="main">
      <div class="topbar">
        <div class="heading">Padam RPH</div>
        <div class="profile" aria-label="Profil Admin">
          <div class="avatar"><?php echo strtoupper(substr($_SESSION['nama'], 0, 2)); ?></div>
          <div>
            <div style="font-weight:700; font-size:14px;"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
            <div class="muted" style="font-size:12px;"><?php echo ucfirst($_SESSION['jawatan']); ?></div>
          </div>
        </div>
      </div>

      <div class="content-card">
        <div class="warning-icon">
          <i class="fa-solid fa-exclamation-triangle"></i>
        </div>
        
        <div class="warning-title">Padam RPH</div>
        
        <div class="warning-message">
          Adakah anda pasti ingin memadam RPH ini?<br>
          Tindakan ini tidak boleh dibatalkan.
        </div>
        
        <form method="POST" action="">
          <input type="hidden" name="action" value="delete">
          <div>
            <button type="submit" class="btn btn-danger">
              <i class="fa-solid fa-trash"></i> Ya, Padam
            </button>
            <a href="admin_laporan_rph.php" class="btn btn-secondary">
              <i class="fa-solid fa-arrow-left"></i> Batal
            </a>
          </div>
        </form>
      </div>
    </main>
  </div>
</body>
</html>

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

// Get RPH details
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.nama as guru_nama 
        FROM rph r 
        JOIN users u ON r.guru_id = u.id 
        WHERE r.id = ?
    ");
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
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ASMS | View RPH</title>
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
        background: white; border-radius: 16px; padding: 30px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }
    .rph-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e5e7eb;
    }
    .rph-title {
        font-size: 24px;
        font-weight: 700;
        color: var(--text);
    }
    .rph-meta {
        display: flex;
        gap: 20px;
        align-items: center;
    }
    .meta-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .meta-label {
        font-size: 14px;
        font-weight: 600;
        color: var(--muted);
        min-width: 80px;
    }
    .meta-value {
        font-size: 16px;
        color: var(--text);
        font-weight: 500;
    }
    .section {
        margin-bottom: 30px;
    }
    .section-title {
        font-size: 18px;
        font-weight: 600;
        color: var(--text);
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .section-title i {
        color: var(--sidebar);
    }
    .content-box {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 12px;
        border-left: 4px solid var(--sidebar);
        margin-bottom: 20px;
    }
    .content-text {
        font-size: 16px;
        line-height: 1.6;
        color: var(--text);
        white-space: pre-wrap;
    }
    .badge { 
        padding: 8px 16px; 
        border-radius: 20px; 
        font-size: 12px; 
        font-weight: 700; 
        text-transform: uppercase; 
    }
    .badge-success { 
        background: #dcfce7; 
        color: #166534; 
    }
    .badge-warning { 
        background: #fef9c3; 
        color: #854d0e; 
    }
    .badge-danger { 
        background: #fee2e2; 
        color: #991b1b; 
    }
    .action-buttons {
        display: flex;
        gap: 15px;
        margin-top: 30px;
        justify-content: center;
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
    }
    .btn-primary { 
        background: var(--sidebar); 
        color: white; 
    }
    .btn-primary:hover { 
        background: var(--sidebar-dark); 
    }
    .btn-secondary { 
        background: #6b7280; 
        color: white; 
        border: 1px solid #4b5563;
    }
    .btn-success { 
        background: #22c55e; 
        color: white; 
    }
    .btn-danger { 
        background: #ef4444; 
        color: white; 
    }
    .rejection-note {
        background: #fee2e2;
        color: #991b1b;
        padding: 15px;
        border-radius: 8px;
        margin-top: 15px;
        font-size: 14px;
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
        <div class="heading">View RPH</div>
        <div class="profile" aria-label="Profil Admin">
          <div class="avatar"><?php echo strtoupper(substr($_SESSION['nama'], 0, 2)); ?></div>
          <div>
            <div style="font-weight:700; font-size:14px;"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
            <div class="muted" style="font-size:12px;"><?php echo ucfirst($_SESSION['jawatan']); ?></div>
          </div>
        </div>
      </div>

      <div class="content-card">
        <div class="rph-header">
          <div class="rph-title"><?php echo htmlspecialchars($rph['subjek']); ?></div>
          <div class="rph-meta">
            <div class="meta-item">
              <span class="meta-label">Guru:</span>
              <span class="meta-value"><?php echo htmlspecialchars($rph['guru_nama']); ?></span>
            </div>
            <div class="meta-item">
              <span class="meta-label">Tarikh:</span>
              <span class="meta-value"><?php echo date('d/m/Y', strtotime($rph['tarikh'])); ?></span>
            </div>
            <div class="meta-item">
              <span class="meta-label">Kelas:</span>
              <span class="meta-value"><?php echo htmlspecialchars($rph['kelas']); ?></span>
            </div>
            <div class="meta-item">
              <span class="meta-label">Masa:</span>
              <span class="meta-value"><?php echo htmlspecialchars($rph['masa']); ?></span>
            </div>
            <div class="meta-item">
              <span class="meta-label">Status:</span>
              <span class="badge <?php 
                echo match($rph['status']) {
                    'Draf' => 'badge-warning',
                    'Menunggu' => 'badge-warning', 
                    'Disahkan' => 'badge-success',
                    'Ditolak' => 'badge-danger',
                    default: 'badge-warning'
                };
              ?>">
                <?php echo htmlspecialchars($rph['status']); ?>
              </span>
            </div>
          </div>
        </div>

        <div class="section">
          <h3 class="section-title">
            <i class="fa-solid fa-bullseye"></i> Objektif Pembelajaran
          </h3>
          <div class="content-box">
            <div class="content-text"><?php echo nl2br(htmlspecialchars($rph['objektif'] ?? 'Tiada objektif')); ?></div>
          </div>
        </div>

        <div class="section">
          <h3 class="section-title">
            <i class="fa-solid fa-chalkboard-user"></i> Aktiviti Pengajaran dan Pembelajaran
          </h3>
          <div class="content-box">
            <div class="content-text"><?php echo nl2br(htmlspecialchars($rph['aktiviti_pdp'] ?? 'Tiada aktiviti PdP')); ?></div>
          </div>
        </div>

        <div class="section">
          <h3 class="section-title">
            <i class="fa-solid fa-brain"></i> Aktiviti Pemikiran Aras Tinggi
          </h3>
          <div class="content-box">
            <div class="content-text"><?php echo nl2br(htmlspecialchars($rph['aktiviti_pemikiran'] ?? 'Tiada aktiviti pemikiran')); ?></div>
          </div>
        </div>

        <div class="section">
          <h3 class="section-title">
            <i class="fa-solid fa-book"></i> Alat Bantu Mengajar
          </h3>
          <div class="content-box">
            <div class="content-text"><?php echo nl2br(htmlspecialchars($rph['abm'] ?? 'Tiada ABM')); ?></div>
          </div>
        </div>

        <div class="section">
          <h3 class="section-title">
            <i class="fa-solid fa-reflect"></i> Refleksi
          </h3>
          <div class="content-box">
            <div class="content-text"><?php echo nl2br(htmlspecialchars($rph['refleksi'] ?? 'Tiada refleksi')); ?></div>
          </div>
        </div>

        <?php if ($rph['sebab_penolakan']): ?>
        <div class="section">
          <h3 class="section-title">
            <i class="fa-solid fa-exclamation-triangle"></i> Sebab Penolakan
          </h3>
          <div class="rejection-note">
            <?php echo nl2br(htmlspecialchars($rph['sebab_penolakan'])); ?>
          </div>
        </div>
        <?php endif; ?>

        <div class="action-buttons">
          <a href="admin_laporan_rph.php" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Kembali
          </a>
          
          <?php if ($rph['status'] === 'Draf' || $rph['status'] === 'Menunggu'): ?>
            <button class="btn btn-success" onclick="approveRph(<?php echo $rph['id']; ?>)">
              <i class="fa-solid fa-check"></i> Luluskan
            </button>
            <button class="btn btn-danger" onclick="rejectRph(<?php echo $rph['id']; ?>)">
              <i class="fa-solid fa-times"></i> Tolak
            </button>
          <?php endif; ?>
        </div>
      </div>
    </main>
  </div>

  <script>
    function approveRph(rphId) {
      if (confirm('Adakah anda pasti ingin meluluskan RPH ini?')) {
        fetch('update_rph_status.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            id: rphId,
            status: 'Disahkan'
          })
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alert('RPH berjaya diluluskan!');
            location.reload();
          } else {
            alert('Gagal meluluskan RPH: ' + data.message);
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert('Ralat sistem. Sila cuba lagi.');
        });
      }
    }
    
    function rejectRph(rphId) {
      const reason = prompt('Sila nyatakan sebab penolakan:');
      if (reason) {
        fetch('update_rph_status.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            id: rphId,
            status: 'Ditolak',
            sebab: reason
          })
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alert('RPH berjaya ditolak!');
            location.reload();
          } else {
            alert('Gagal menolak RPH: ' + data.message);
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert('Ralat sistem. Sila cuba lagi.');
        });
      }
    }
  </script>
</body>
</html>

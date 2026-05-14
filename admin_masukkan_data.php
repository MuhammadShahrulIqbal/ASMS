<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir']);

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_type = $_POST['report_type'] ?? '';
    $user_id = $_POST['user_id'] ?? '';
    $tarikh = $_POST['tarikh'] ?? '';
    $keterangan = trim($_POST['keterangan'] ?? '');
    
    // Validation
    if (empty($report_type) || empty($user_id) || empty($tarikh)) {
        $error = 'Sila pilih jenis laporan, pengguna dan tarikh';
    } elseif (!in_array($report_type, ['RPH', 'Kehadiran'])) {
        $error = 'Jenis laporan tidak sah';
    } else {
        try {
            // Insert report into database
            $stmt = $pdo->prepare("
                INSERT INTO laporan (jenis_laporan, pengguna_id, tarikh_lapor, keterangan) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$report_type, $user_id, $tarikh, $keterangan]);
            
            $success = 'Laporan berjaya dimasukkan!';
            
            // Clear form
            $report_type = $user_id = $tarikh = $keterangan = '';
            
        } catch (PDOException $e) {
            error_log("Insert report error: " . $e->getMessage());
            $error = 'Ralat sistem. Sila cuba lagi.';
        }
    }
}

// Get users for dropdown
$users = [];
try {
    $stmt = $pdo->query("SELECT id, nama, jawatan FROM users ORDER BY nama");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Get users error: " . $e->getMessage());
}
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ASMS | Masukkan Data Laporan</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="external.css">
  
  <style>
    :root {
      --sidebar: #b79a82ff; --sidebar-dark: #a08268;
      --accent: #e74c3c; --bg: #f3f4f6; --card: #ffffff;
      --text: #1f2937; --muted: #6b7280; --info: #3498db;
    }
    *{box-sizing:border-box}
    body{ margin:0; font-family:Inter, sans-serif; background:var(--bg); color:var(--text); }
    .layout{ display:grid; grid-template-columns:240px 1fr; min-height:100vh; }
    
    .sidebar{
        background:linear-gradient(180deg,var(--sidebar),var(--sidebar-dark));
        padding:16px; position: fixed; top:0; left:0; width: 240px; height:100vh;
        display:flex; flex-direction:column; justify-content:space-between; color:#fff; z-index: 10;
    }
    .brand { display: flex; gap: 12px; align-items: center; margin-bottom: 24px; }
    .brand-badge img { width: 50px; height: auto; }
    .nav-label { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; margin: 15px 0 5px 12px; opacity: 0.7; }
    .nav{ display:flex; flex-direction:column; gap:5px }
    .nav a{
        display:flex; align-items:center; gap:10px; padding:10px 12px;
        border-radius:12px; color:#fff; text-decoration:none; transition:.2s; font-size: 14px;
    }
    .nav a:hover{ background: rgba(255,255,255,0.1); }
    .nav a.active{ background:var(--accent); font-weight: 600; }

    .main{ grid-column:2 / 3; padding:24px; }
    .topbar{ display:flex; justify-content:space-between; align-items:center; margin-bottom:20px }
    .heading{ font-size:24px; font-weight:800 }
    
    .profile {
        display: flex; align-items: center; gap: 15px;
        background: #ffffff; padding: 8px 20px; border-radius: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
    .avatar {
        width: 40px; height: 40px; border-radius: 50%;
        background-color: #e74c3c; display: flex; align-items: center; justify-content: center;
        color: #ffffff; font-weight: 800; font-size: 14px;
    }
    .profile-name { font-weight: 700; color: #1f2937; font-size: 14px; line-height: 1.2; }
    .profile-role { color: #6b7280; font-size: 12px; }
    
    .form-container { max-width: 600px; margin: 0 auto; }
    .form-card { background: var(--card); border-radius: 18px; padding: 32px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
    
    .form-title { font-size: 20px; font-weight: 700; margin-bottom: 24px; color: var(--text); }
    
    .form-group { margin-bottom: 20px; }
    
    .form-label {
        display: block; margin-bottom: 8px; font-weight: 500; color: var(--text);
        font-size: 14px;
    }
    
    .form-control {
        width: 100%; padding: 12px 16px; border: 1px solid var(--border-color);
        border-radius: var(--radius-md); font-size: 14px; transition: all 0.2s ease;
    }
    
    .form-control:focus {
        outline: none; border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(183, 154, 130, 0.1);
    }
    
    .btn-container { display: flex; gap: 12px; margin-top: 24px; }
    
    .btn-back { background: var(--muted); color: white; }
    .btn-submit { background: var(--primary-color); color: white; }
    
    .report-stats {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;
    }
    
    .stat-card {
        background: var(--card); border-radius: var(--radius-lg); padding: 20px;
        box-shadow: var(--shadow-md); text-align: center;
    }
    
    .stat-number {
        font-size: 32px; font-weight: 800; color: var(--primary-color); margin-bottom: 8px;
    }
    
    .stat-label {
        font-size: 14px; color: var(--muted); font-weight: 500;
    }
  </style>
</head>
<body>
  <div class="layout">
    <aside class="sidebar">
      <div>
        <div class="brand">
          <div class="brand-badge"><img src="Gambar/logo_sekolah-removebg-preview.png" alt="Logo"></div>
          <div>
            <div style="font-size:10px; opacity:.8; text-transform:uppercase;">ASMS System</div>
            <div style="font-weight:700">Admin Panel</div>
          </div>
        </div>

        <div class="nav-label">Utama</div>
        <nav class="nav">
          <a href="admindashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
        </nav>

        <div class="nav-label">Pengurusan Guru</div>
        <nav class="nav">
          <a href="adminurusbiodataguru.php"><i class="fa-solid fa-users"></i> Urus Biodata Guru</a>
          <a href="adminlaporankehadiran.php"><i class="fa-solid fa-clipboard-check"></i> Laporan Kehadiran</a>
        </nav>

        <div class="nav-label">Pentadbir Sekolah</div>
        <nav class="nav">
          <a href="adminurusbiodatapentadbir.php"><i class="fa-solid fa-user-shield"></i> Urus Biodata Pentadbir</a>
          <a href="urustakwim.php"><i class="fa-solid fa-calendar-days"></i> Urus Takwim</a>
        </nav>
      </div>
      <div class="nav" style="margin-bottom: 20px;">
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Keluar</a>
      </div>
    </aside>

    <main class="main">
      <div class="topbar">
        <div class="heading">Masukkan Data Laporan</div>
        <div class="profile">
          <div class="avatar"><?php echo strtoupper(substr($_SESSION['nama'], 0, 2)); ?></div>
          <div>
            <div class="profile-name"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
            <div class="profile-role"><?php echo ucfirst($_SESSION['jawatan']); ?></div>
          </div>
        </div>
      </div>

      <div class="form-container">
        <div class="form-card">
          <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
          <?php endif; ?>
          
          <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <!-- Report Statistics -->
          <?php
          try {
              $stmt = $pdo->query("SELECT jenis_laporan, COUNT(*) as count FROM laporan GROUP BY jenis_laporan");
              $report_stats = $stmt->fetchAll();
          } catch (PDOException $e) {
              $report_stats = [];
          }
          ?>
          
          <?php if (!empty($report_stats)): ?>
          <div class="report-stats">
            <?php foreach ($report_stats as $stat): ?>
              <div class="stat-card">
                <div class="stat-number"><?php echo $stat['count']; ?></div>
                <div class="stat-label"><?php echo $stat['jenis_laporan']; ?></div>
              </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <form method="POST" action="">
            <div class="form-group">
              <label class="form-label" for="report_type">Jenis Laporan *</label>
              <select id="report_type" name="report_type" class="form-control form-select" required>
                <option value="">Sila pilih jenis laporan</option>
                <option value="RPH" <?php echo (isset($report_type) && $report_type === 'RPH') ? 'selected' : ''; ?>>RPH (Rancangan Pengajaran Harian)</option>
                <option value="Kehadiran" <?php echo (isset($report_type) && $report_type === 'Kehadiran') ? 'selected' : ''; ?>>Kehadiran</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="user_id">Pengguna *</label>
              <select id="user_id" name="user_id" class="form-control form-select" required>
                <option value="">Sila pilih pengguna</option>
                <?php foreach ($users as $user): ?>
                  <option value="<?php echo $user['id']; ?>" 
                          <?php echo (isset($user_id) && $user_id == $user_id) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($user['nama']); ?> (<?php echo ucfirst($user['jawatan']); ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="tarikh">Tarikh Laporan *</label>
              <input type="date" id="tarikh" name="tarikh" class="form-control" 
                     value="<?php echo htmlspecialchars($tarikh ?? ''); ?>" required>
            </div>

            <div class="form-group">
              <label class="form-label" for="keterangan">Keterangan</label>
              <textarea id="keterangan" name="keterangan" class="form-control" rows="4" 
                        placeholder="Masukkan keterangan laporan (jika ada)"><?php echo htmlspecialchars($keterangan ?? ''); ?></textarea>
            </div>

            <div class="btn-container">
              <a href="admindashboard.php" class="btn btn-secondary btn-back">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
              </a>
              <button type="submit" class="btn btn-primary btn-submit">
                <i class="fa-solid fa-save"></i> Simpan Laporan
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
</body>
</html>

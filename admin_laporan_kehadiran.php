<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir']);

// 1. Ambil Data Kehadiran GURU
try {
    $stmt = $pdo->query("
        SELECT k.*, u.nama as nama_staf, u.jawatan 
        FROM kehadiran k 
        JOIN users u ON k.guru_id = u.id 
        WHERE u.jawatan = 'guru'
        ORDER BY k.tarikh DESC, k.created_at DESC
    ");
    $guru_records = $stmt->fetchAll();
} catch (PDOException $e) {
    $guru_records = [];
}

// 2. Ambil Data Kehadiran PENTADBIR
try {
    $stmt = $pdo->query("
        SELECT k.*, u.nama as nama_staf, u.jawatan 
        FROM kehadiran k 
        JOIN users u ON k.guru_id = u.id 
        WHERE u.jawatan = 'pentadbir'
        ORDER BY k.tarikh DESC, k.created_at DESC
    ");
    $pentadbir_records = $stmt->fetchAll();
} catch (PDOException $e) {
    $pentadbir_records = [];
}

// 3. Statistik Keseluruhan (Gabungan)
try {
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM kehadiran GROUP BY status");
    $raw_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $stats = [
        'total' => array_sum($raw_stats),
        'hadir' => $raw_stats['Hadir'] ?? 0,
        'tidak_hadir' => $raw_stats['Tidak Hadir'] ?? 0,
        'sakit' => $raw_stats['Sakit'] ?? 0,
        'cuti' => $raw_stats['Cuti'] ?? 0
    ];
} catch (PDOException $e) {
    $stats = ['total'=>0, 'hadir'=>0, 'tidak_hadir'=>0, 'sakit'=>0, 'cuti'=>0];
}
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <title>ASMS | Laporan Kehadiran Bersepadu</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    :root {
      --sidebar: #b79a82; --sidebar-dark: #a08268;
      --accent: #e74c3c; --bg: #f3f4f6; --card: #ffffff;
      --text: #1f2937; --muted: #6b7280;
    }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); }
    
    .layout { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
    
    /* Sidebar Styles (Sama seperti Dashboard) */
    .sidebar {
        background: linear-gradient(180deg, var(--sidebar), var(--sidebar-dark));
        padding: 16px; position: fixed; width: 240px; height: 100vh;
        display: flex; flex-direction: column; justify-content: space-between; color: #fff; z-index: 10;
    }
    .brand { 
        display: flex; 
        align-items: center; 
        gap: 15px; 
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 1px solid rgba(255,255,255,0.1); /* Garis halus pemisah */
    }

    .brand-logos { 
        display: flex; 
        gap: 8px; 
        align-items: center;
    }

    .brand-logos img { 
        width: 45px; /* Kawal saiz logo supaya seragam */
        height: auto; 
        object-fit: contain;
    }

    .brand-text {
        display: flex;
        flex-direction: column;
        line-height: 1.2;
    }

    .brand-text .system-label {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        opacity: 0.8;
        font-weight: 500;
    }

    .brand-text .app-name {
        font-size: 16px;
        font-weight: 700;
        color: #ffffff;
    }
    .nav-label { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; margin: 15px 0 5px 12px; opacity: 0.7; }
    .nav a { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 12px; color: #fff; text-decoration: none; font-size: 14px; transition: .2s; }
    .nav a:hover { background: rgba(255,255,255,0.1); }
    .nav a.active { background: var(--accent); font-weight: 600; }

    .main { grid-column: 2 / 3; padding: 24px; }
    
    /* Stats Card (Sama seperti Dashboard) */
    .kpi-grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); margin-bottom: 24px; }
    .card { background: var(--card); border-radius: 18px; padding: 18px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid rgba(0,0,0,.05); }
    .kpi { display: flex; align-items: center; justify-content: space-between; }
    .kpi .value { font-size: 24px; font-weight: 800; }
    
    /* Tabs System */
    .tabs-container { margin-top: 20px; }
    .tabs-header { display: flex; gap: 10px; margin-bottom: 15px; border-bottom: 2px solid #e5e7eb; }
    .tab-btn { padding: 10px 20px; border: none; background: none; cursor: pointer; font-weight: 600; color: var(--muted); border-bottom: 3px solid transparent; }
    .tab-btn.active { color: var(--accent); border-bottom-color: var(--accent); }
    .tab-content { display: none; }
    .tab-content.active { display: block; }

    /* Table Styles */
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { text-align: left; padding: 12px; border-bottom: 2px solid #eee; font-size: 13px; color: var(--muted); }
    td { padding: 12px; border-bottom: 1px solid #eee; font-size: 13px; }
    .badge { padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
    .status-hadir { background: #dcfce7; color: #166534; }
    .status-tidak { background: #fee2e2; color: #991b1b; }
  </style>
</head>
<body>
  <div class="layout">
    <aside class="sidebar">
      <div>
        <div class="brand">
          <div class="brand-logos">
            <img src="Gambar/logo_sekolah-removebg-preview.png" alt="Logo">
            <img src="Gambar/logo_asms-removebg-preview.png" alt="Logo">

          </div>
          <div class="brand-text">
            <div class="system-label">SISTEM</div>
            <div class="app-name">Pengurusan Sekolah</div>
          </div>
        </div>
        <div class="nav-label">Utama</div>
        <nav class="nav">
          <a href="admindashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
          <a href="adminlaporankehadiran.php" class="active"><i class="fa-solid fa-clipboard-check"></i> Laporan Kehadiran</a>
        </nav>
      </div>
      <nav class="nav"><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Keluar</a></nav>
    </aside>

    <main class="main">
      <div class="heading" style="margin-bottom: 20px; font-size: 24px; font-weight: 800;">Laporan Kehadiran</div>

      <div class="kpi-grid">
        <div class="card kpi">
          <div><div style="color:var(--muted); font-size:11px;">JUMLAH</div><div class="value"><?= $stats['total'] ?></div></div>
          <i class="fa-solid fa-users" style="color:var(--sidebar)"></i>
        </div>
        <div class="card kpi">
          <div><div style="color:var(--muted); font-size:11px;">HADIR</div><div class="value"><?= $stats['hadir'] ?></div></div>
          <i class="fa-solid fa-check-circle" style="color:#166534"></i>
        </div>
        <div class="card kpi">
          <div><div style="color:var(--muted); font-size:11px;">TIDAK HADIR</div><div class="value"><?= $stats['tidak_hadir'] ?></div></div>
          <i class="fa-solid fa-times-circle" style="color:var(--accent)"></i>
        </div>
      </div>

      <div class="card tabs-container">
        <div class="tabs-header">
          <button class="tab-btn active" onclick="openTab(event, 'guruTab')">Laporan Guru</button>
          <button class="tab-btn" onclick="openTab(event, 'pentadbirTab')">Laporan Pentadbir</button>
        </div>

        <div id="guruTab" class="tab-content active">
          <table>
            <thead>
              <tr><th>Tarikh</th><th>Nama Guru</th><th>Status</th><th>Catatan</th></tr>
            </thead>
            <tbody>
              <?php foreach ($guru_records as $r): ?>
                <tr>
                  <td><?= date('d/m/Y', strtotime($r['tarikh'])) ?></td>
                  <td><?= htmlspecialchars($r['nama_staf']) ?></td>
                  <td><span class="badge <?= $r['status'] == 'Hadir' ? 'status-hadir' : 'status-tidak' ?>"><?= $r['status'] ?></span></td>
                  <td><?= htmlspecialchars($r['catatan'] ?? '-') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div id="pentadbirTab" class="tab-content">
          <table>
            <thead>
              <tr><th>Tarikh</th><th>Nama Pentadbir</th><th>Status</th><th>Catatan</th></tr>
            </thead>
            <tbody>
              <?php foreach ($pentadbir_records as $r): ?>
                <tr>
                  <td><?= date('d/m/Y', strtotime($r['tarikh'])) ?></td>
                  <td><?= htmlspecialchars($r['nama_staf']) ?></td>
                  <td><span class="badge <?= $r['status'] == 'Hadir' ? 'status-hadir' : 'status-tidak' ?>"><?= $r['status'] ?></span></td>
                  <td><?= htmlspecialchars($r['catatan'] ?? '-') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>

  <script>
    function openTab(evt, tabName) {
      var i, tabcontent, tablinks;
      tabcontent = document.getElementsByClassName("tab-content");
      for (i = 0; i < tabcontent.length; i++) tabcontent[i].style.display = "none";
      tablinks = document.getElementsByClassName("tab-btn");
      for (i = 0; i < tablinks.length; i++) tablinks[i].className = tablinks[i].className.replace(" active", "");
      document.getElementById(tabName).style.display = "block";
      evt.currentTarget.className += " active";
    }
  </script>
</body>
</html>
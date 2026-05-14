<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir']);

// Get attendance records for viewing only (no create/update/delete)
try {
    $stmt = $pdo->query("
        SELECT k.*, u.nama as guru_nama 
        FROM kehadiran k 
        JOIN users u ON k.guru_id = u.id 
        ORDER BY k.tarikh DESC, k.created_at DESC
        LIMIT 50
    ");
    $attendance_records = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Get attendance error: " . $e->getMessage());
    $attendance_records = [];
}

// Get attendance statistics
try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN status = 'Hadir' THEN 1 END) as hadir,
            COUNT(CASE WHEN status = 'Tidak Hadir' THEN 1 END) as tidak_hadir,
            COUNT(CASE WHEN status = 'Sakit' THEN 1 END) as sakit,
            COUNT(CASE WHEN status = 'Cuti' THEN 1 END) as cuti
        FROM kehadiran
    ");
    $stats = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Get attendance stats error: " . $e->getMessage());
    $stats = [
        'total' => 0,
        'hadir' => 0,
        'tidak_hadir' => 0,
        'sakit' => 0,
        'cuti' => 0
    ];
}
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ASMS | Laporan Kehadiran</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
        background: white; border-radius: 16px; padding: 25px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat-item {
        background: white; 
        padding: 20px; 
        border-radius: 12px;
        border-left: 5px solid var(--sidebar);
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        text-align: center;
    }
    .stat-number {
        font-size: 32px;
        font-weight: 800;
        color: var(--text);
        margin-bottom:5px;
    }
    .stat-label {
        font-size: 14px;
        color: var(--muted);
        font-weight: 600;
    }
    .attendance-table { 
        width: 100%; 
        border-collapse: collapse; 
        margin-top: 20px; 
    }
    .attendance-table th {
        background: #f8fafc; 
        text-align: left; 
        padding: 12px 15px;
        font-size: 13px; 
        color: var(--muted); 
        border-bottom: 2px solid #edf2f7;
    }
    .attendance-table td { 
        padding: 15px; 
        border-bottom: 1px solid #edf2f7; 
        font-size: 14px; 
    }
    .status-badge { 
        padding: 5px 12px; 
        border-radius: 20px; 
        font-size: 11px; 
        font-weight: 700; 
        text-transform: uppercase; 
    }
    .status-hadir { 
        background: #dcfce7; 
        color: #166534; 
    }
    .status-tidak { 
        background: #fee2e2; 
        color: #991b1b; 
    }
    .status-sakit { 
        background: #fef3c7; 
        color: #92400e; 
    }
    .status-cuti { 
        background: #e0f2fe; 
        color: #1e40af; 
    }
    .filter-bar {
        display: flex; 
        gap: 15px; 
        margin-bottom: 20px; 
        align-items: center;
    }
    .filter-bar select, .filter-bar input {
        padding: 10px; 
        border: 1px solid #ddd; 
        border-radius: 6px; 
        font-size: 14px;
    }
    .chart-container {
        background: white; 
        border-radius: 16px; 
        padding: 25px; 
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        margin-top: 20px;
    }
    .note-box {
        background: #fef3c7;
        border: 1px solid #f871a;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 20px;
        text-align: center;
    }
    .note-box p {
        margin: 0;
        color: #92400e;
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
          <a href="adminlaporankehadiran.php" class="active"><i class="fa-solid fa-clipboard-check"></i> Laporan Kehadiran</a>
        </nav>
        
        <div class="nav-label">PENTADBIR SEKOLAH</div>
        <nav class="nav">
          <a href="adminurusbiodatapentadbir.php"><i class="fa-solid fa-user-shield"></i> Urus Biodata Pentadbir</a>
          <a href="urustakwim.php"><i class="fa-solid fa-calendar-days"></i> Urus Takwim</a>
          <a href="admin_laporan_rph.php"><i class="fa-regular fa-file-lines"></i> Laporan RPH</a>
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
        <div class="heading">Laporan Kehadiran</div>
        <div class="profile" aria-label="Profil Admin">
          <div class="avatar"><?php echo strtoupper(substr($_SESSION['nama'], 0, 2)); ?></div>
          <div>
            <div style="font-weight:700; font-size:14px;"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
            <div class="muted" style="font-size:12px;"><?php echo ucfirst($_SESSION['jawatan']); ?></div>
          </div>
        </div>
      </div>

      <!-- Note for Pentadbir -->
      <div class="note-box">
        <p><i class="fa-solid fa-info-circle"></i> <strong>Perhatian:</strong> Pentadbir hanya boleh melihat laporan kehadiran yang telah diuruskan oleh admin. Tidak boleh membuat, mengubah, atau memadam rekod kehadiran.</p>
      </div>

      <!-- Statistics Cards -->
      <div class="stats-grid">
        <div class="stat-item">
          <div class="stat-number"><?php echo number_format($stats['total']); ?></div>
          <div class="stat-label">Jumlah Kehadiran</div>
        </div>
        <div class="stat-item">
          <div class="stat-number"><?php echo number_format($stats['hadir']); ?></div>
          <div class="stat-label">Hadir</div>
        </div>
        <div class="stat-item">
          <div class="stat-number"><?php echo number_format($stats['tidak_hadir']); ?></div>
          <div class="stat-label">Tidak Hadir</div>
        </div>
        <div class="stat-item">
          <div class="stat-number"><?php echo number_format($stats['sakit']); ?></div>
          <div class="stat-label">Sakit</div>
        </div>
        <div class="stat-item">
          <div class="stat-number"><?php echo number_format($stats['cuti']); ?></div>
          <div class="stat-label">Cuti</div>
        </div>
      </div>

      <!-- Chart -->
      <div class="chart-container">
        <h3 style="margin: 0 0 20px 0;">Graf Kehadiran</h3>
        <canvas id="attendanceChart" height="300"></canvas>
      </div>

      <!-- Attendance Table -->
      <div class="content-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
          <h2 style="margin: 0; font-size: 20px;">Rekod Kehadiran Terkini</h2>
          <div class="filter-bar">
            <select id="statusFilter" onchange="filterAttendance()">
              <option value="">Semua Status</option>
              <option value="Hadir">Hadir</option>
              <option value="Tidak Hadir">Tidak Hadir</option>
              <option value="Sakit">Sakit</option>
              <option value="Cuti">Cuti</option>
            </select>
            <input type="text" id="searchFilter" placeholder="Cari guru..." onkeyup="filterAttendance()">
            <button class="btn btn-accent" onclick="exportAttendance()">
              <i class="fa-solid fa-download"></i> Export CSV
            </button>
          </div>
        </div>

        <table class="attendance-table">
          <thead>
            <tr>
              <th>Tarikh</th>
              <th>Guru</th>
              <th>Kelas</th>
              <th>Status</th>
              <th>Catatan</th>
            </tr>
          </thead>
          <tbody id="attendanceTableBody">
            <?php foreach ($attendance_records as $attendance): ?>
            <tr data-status="<?php echo htmlspecialchars($attendance['status']); ?>" data-guru="<?php echo htmlspecialchars($attendance['guru_nama']); ?>">
              <td><?php echo date('d/m/Y', strtotime($attendance['tarikh'])); ?></td>
              <td><?php echo htmlspecialchars($attendance['guru_nama']); ?></td>
              <td><?php echo htmlspecialchars($attendance['kelas']); ?></td>
              <td>
                <span class="status-badge <?php 
                  echo match($attendance['status']) {
                      'Hadir' => 'status-hadir',
                      'Tidak Hadir' => 'status-tidak', 
                      'Sakit' => 'status-sakit',
                      'Cuti' => 'status-cuti',
                      default => 'status-hadir'
                  };
                ?>">
                  <?php echo htmlspecialchars($attendance['status']); ?>
                </span>
              </td>
              <td><?php echo htmlspecialchars($attendance['catatan'] ?? '-'); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <script>
    // Chart.js configuration
    const ctx = document.getElementById('attendanceChart');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: ['Hadir', 'Tidak Hadir', 'Sakit', 'Cuti'],
        datasets: [{
          label: 'Jumlah Kehadiran',
          data: [
            <?php echo $stats['hadir']; ?>,
            <?php echo $stats['tidak_hadir']; ?>,
            <?php echo $stats['sakit']; ?>,
            <?php echo $stats['cuti']; ?>
          ],
          backgroundColor: [
            '#dcfce7',
            '#fee2e2', 
            '#fef3c7', 
            '#e0f2fe'
          ],
          borderColor: [
            '#bbf7d0',
            '#fecaca', 
            '#fde68a', 
            '#bfdbfe'
          ],
          borderWidth: 1,
          borderRadius: 8
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            display: false
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              stepSize: 1
            }
          }
        }
      }
    });

    function filterAttendance() {
      const statusFilter = document.getElementById('statusFilter').value.toLowerCase();
      const searchFilter = document.getElementById('searchFilter').value.toLowerCase();
      const rows = document.querySelectorAll('#attendanceTableBody tr');
      
      rows.forEach(row => {
        const status = row.dataset.status.toLowerCase();
        const guru = row.dataset.guru.toLowerCase();
        
        const matchesStatus = !statusFilter || status.includes(statusFilter);
        const matchesSearch = !searchFilter || guru.includes(searchFilter);
        
        row.style.display = matchesStatus && matchesSearch ? '' : 'none';
      });
    }

    function exportAttendance() {
      const rows = document.querySelectorAll('#attendanceTableBody tr');
      let csv = 'Tarikh,Guru,Kelas,Status,Catatan\n';
      
      rows.forEach(row => {
        if (row.style.display !== 'none') {
          const cells = row.querySelectorAll('td');
          const rowData = Array.from(cells).map(cell => {
            return '"' + cell.textContent.replace(/"/g, '""') + '"';
          }).join(',');
          csv += rowData + '\n';
        }
      });
      
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const link = document.createElement('a');
      const url = URL.createObjectURL(blob);
      link.setAttribute('href', url);
      link.setAttribute('download', 'laporan_kehadiran_' + new Date().toISOString().split('T')[0] + '.csv');
      link.style.visibility = 'hidden';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }
  </script>
</body>
</html>

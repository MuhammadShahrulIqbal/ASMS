<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir']);

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success']);
unset($_SESSION['error']);

// Get RPH records based on user role
$rph_records = [];
try {
    if ($_SESSION['jawatan'] === 'admin') {
        // Admin can see all RPH
        $stmt = $pdo->query("
            SELECT r.*, u.nama as guru_nama, p.nama as pengesah_nama, r.tarikh_pengesahan
            FROM rph r 
            JOIN users u ON r.guru_id = u.id 
            LEFT JOIN users p ON r.pengesah_id = p.id
            ORDER BY r.tarikh DESC, r.created_at DESC
        ");
        $rph_records = $stmt->fetchAll();
    } else {
        // Pentadbir only sees RPH assigned to them
        $current_user_id = $_SESSION['user_id'];
        $stmt = $pdo->prepare("
            SELECT r.*, u.nama as guru_nama, p.nama as pengesah_nama, r.tarikh_pengesahan
            FROM rph r 
            JOIN users u ON r.guru_id = u.id 
            LEFT JOIN users p ON r.pengesah_id = p.id
            WHERE r.pengesah_id = ? OR r.pengesah_id IS NULL OR r.pengesah_id = ''
            ORDER BY r.tarikh DESC, r.created_at DESC
        ");
        $stmt->execute([$current_user_id]);
        $rph_records = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log("Get RPH error: " . $e->getMessage());
    $rph_records = [];
}
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ASMS | Laporan RPH</title>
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
    .rph-table { 
        width: 100%; 
        border-collapse: collapse; 
        margin-top: 20px; 
    }
    .rph-table th {
        background: #f8fafc; 
        text-align: left; 
        padding: 12px 15px;
        font-size: 13px; 
        color: var(--muted); 
        border-bottom: 2px solid #edf2f7;
    }
    .rph-table td { 
        padding: 15px; 
        border-bottom: 1px solid #edf2f7; 
        font-size: 14px; 
    }
    .badge { 
        padding: 5px 12px; 
        border-radius: 20px; 
        font-size: 11px; 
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
    .btn {
        padding: 8px 16px; 
        border-radius: 8px; 
        cursor: pointer;
        font-weight: 600; 
        border: none; 
        transition: 0.3s;
        font-size: 13px; 
        display: inline-flex; 
        align-items: center; 
        gap: 8px;
        text-decoration: none;
    }
    .btn-accent { 
        background: var(--accent); 
        color: white; 
    }
    .btn-outline { 
        border: 1px solid #ddd; 
        background: white; 
        color: var(--text); 
    }
    .btn-outline:hover { 
        background: #f9f9f9; 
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
    
    /* Alert Messages */
    .alert {
        padding: 15px 20px;
        margin-bottom: 20px;
        border-radius: 8px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .alert-success {
        background: linear-gradient(135deg, #d4edda, #c3e6cb);
        color: #155724;
        border-left: 5px solid #28a745;
    }
    
    .alert-error {
        background: linear-gradient(135deg, #f8d7da, #f5c6cb);
        color: #721c24;
        border-left: 5px solid #dc3545;
    }
    
    .alert i {
        font-size: 18px;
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
          <a href="admindashboard.php"><i class="fa-solid fa-chart-simple"></i> Dashboard</a>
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
        <div class="heading">Laporan RPH</div>
        <div class="profile" aria-label="Profil Admin">
          <div class="avatar"><?php echo strtoupper(substr($_SESSION['nama'], 0, 2)); ?></div>
          <div>
            <div style="font-weight:700"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
            <div class="muted" style="font-size:12px"><?php echo ucfirst($_SESSION['jawatan']); ?></div>
          </div>
        </div>
      </div>

      <?php if($success): ?> <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?php echo $success; ?></div> <?php endif; ?>
      <?php if($error): ?> <div class="alert alert-error"><i class="fa-solid fa-exclamation-triangle"></i> <?php echo $error; ?></div> <?php endif; ?>

      <div class="content-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
          <h2 style="margin:0; font-size: 20px;">Semua Laporan RPH</h2>
          <div class="filter-bar">
            <select id="statusFilter" onchange="filterRPH()">
              <option value="">Semua Status</option>
              <option value="Draf">Draf</option>
              <option value="Menunggu">Menunggu</option>
              <option value="Disahkan">Disahkan</option>
              <option value="Ditolak">Ditolak</option>
            </select>
            <input type="text" id="searchFilter" placeholder="Cari guru atau subjek..." onkeyup="filterRPH()">
          </div>
        </div>

        <table class="rph-table">
          <thead>
            <tr>
              <th>Guru</th>
              <th>Tarikh</th>
              <th>Subjek / Kelas</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="rphTableBody">
            <?php foreach ($rph_records as $rph): ?>
            <tr data-status="<?php echo htmlspecialchars($rph['status']); ?>" data-guru="<?php echo htmlspecialchars($rph['guru_nama']); ?>" data-subjek="<?php echo htmlspecialchars($rph['subjek']); ?>">
              <td><?php echo htmlspecialchars($rph['guru_nama']); ?></td>
              <td><?php echo date('d/m/Y', strtotime($rph['tarikh'])); ?></td>
              <td><?php echo htmlspecialchars($rph['subjek'] . ' - ' . $rph['kelas']); ?></td>
              <td>
                <span class="badge <?php 
                  echo match($rph['status']) {
                      'Draf' => 'badge-warning',
                      'Menunggu' => 'badge-warning', 
                      'Disahkan' => 'badge-success',
                      'Ditolak' => 'badge-danger',
                      default => 'badge-warning'
                  };
                ?>">
                  <?php echo htmlspecialchars($rph['status']); ?>
                </span>
              </td>
              <td>
                <button class="btn btn-outline" onclick="viewRph(<?php echo $rph['id']; ?>)" style="padding: 5px 10px; font-size: 12px;">
                  <i class="fa-solid fa-eye"></i> Lihat
                </button>
                <?php if ($rph['status'] === 'Draf' || $rph['status'] === 'Menunggu'): ?>
                  <button class="btn btn-outline" onclick="approveRph(<?php echo $rph['id']; ?>)" style="padding: 5px 10px; font-size: 12px; background: #dcfce7; color: #166534; border-color: #bbf7d0;">
                    <i class="fa-solid fa-check"></i> Sahkan
                  </button>
                  <button class="btn btn-outline" onclick="rejectRph(<?php echo $rph['id']; ?>)" style="padding: 5px 10px; font-size: 12px; background: #fee2e2; color: #991b1b; border-color: #fecaca;">
                    <i class="fa-solid fa-times"></i> Tolak
                  </button>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <!-- RPH View Modal -->
  <div id="rphModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); max-width: 800px; width: 90%; max-height: 80vh; overflow-y: auto;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 15px;">
        <h3 style="margin: 0; color: var(--text);">Paparan RPH</h3>
        <button onclick="document.getElementById('rphModal').style.display='none'" style="background: none; border: none; font-size: 24px; cursor: pointer; color: var(--muted);">&times;</button>
      </div>
      
      <div id="rphDetails"></div>
    </div>
  </div>

  <script>
    function viewRph(rphId) {
      fetch('get_rph_details.php?id=' + rphId)
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            const rph = data.data;
            const details = `
              <div style="margin-bottom: 20px;">
                <h4 style="margin: 0; color: var(--text); margin-bottom: 15px;">${rph.subjek}</h4>
                <div style="display: grid; grid-template-columns: 120px 1fr; gap: 15px; margin-bottom: 10px;">
                  <div style="font-weight: 600; color: var(--muted);">Guru:</div>
                  <div>${rph.guru_nama}</div>
                </div>
                <div style="display: grid; grid-template-columns: 120px 1fr; gap: 15px; margin-bottom: 10px;">
                  <div style="font-weight: 600; color: var(--muted);">Tarikh:</div>
                  <div>${rph.tarikh}</div>
                </div>
                <div style="display: grid; grid-template-columns: 120px 1fr; gap: 15px; margin-bottom: 10px;">
                  <div style="font-weight: 600; color: var(--muted);">Kelas:</div>
                  <div>${rph.kelas}</div>
                </div>
                <div style="display: grid; grid-template-columns: 120px 1fr; gap: 15px; margin-bottom: 10px;">
                  <div style="font-weight: 600; color: var(--muted);">Masa:</div>
                  <div>${rph.masa}</div>
                </div>
                <div style="display: grid; grid-template-columns: 120px 1fr; gap: 15px; margin-bottom: 10px;">
                  <div style="font-weight: 600; color: var(--muted);">Status:</div>
                  <div>
                    <span class="badge ${rph.status === 'Disahkan' ? 'badge-success' : rph.status === 'Ditolak' ? 'badge-danger' : 'badge-warning'}">
                      ${rph.status}
                    </span>
                  </div>
                </div>
              </div>
              
              <div style="margin-bottom: 15px;">
                <h5 style="margin: 0 0 10px 0; color: var(--text);">Objektif Pembelajaran:</h5>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                  ${rph.objektif || 'Tiada objektif'}
                </div>
              </div>
              
              <div style="margin-bottom: 15px;">
                <h5 style="margin: 0 0 10px 0; color: var(--text);">Aktiviti PdP:</h5>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                  ${rph.aktiviti_pdp || 'Tiada aktiviti PdP'}
                </div>
              </div>
              
              <div style="margin-bottom: 15px;">
                <h5 style="margin: 0 0 10px 0; color: var(--text);">Aktiviti Pemikiran:</h5>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                  ${rph.aktiviti_pemikiran || 'Tiada aktiviti pemikiran'}
                </div>
              </div>
              
              <div style="margin-bottom: 15px;">
                <h5 style="margin: 0 0 10px 0; color: var(--text);">ABM:</h5>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                  ${rph.abm || 'Tiada ABM'}
                </div>
              </div>
              
              <div style="margin-bottom: 15px;">
                <h5 style="margin: 0 0 10px 0; color: var(--text);">Refleksi:</h5>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                  ${rph.refleksi || 'Tiada refleksi'}
                </div>
              </div>
              
              ${rph.sebab_penolakan ? `
                <div style="margin-bottom: 15px;">
                  <h5 style="margin: 0 0 10px 0; color: var(--text);">Sebab Penolakan:</h5>
                  <div style="background: #fee2e2; padding: 15px; border-radius: 8px; color: #991b1b;">
                    ${rph.sebab_penolakan}
                  </div>
                </div>
              ` : ''}
            `;
            document.getElementById('rphDetails').innerHTML = details;
            document.getElementById('rphModal').style.display = 'flex';
          } else {
            alert('Gagal memuatkan maklumat RPH: ' + data.message);
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert('Gagal memuatkan maklumat RPH');
        });
    }
    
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
            // Show success message
            const successDiv = document.createElement('div');
            successDiv.className = 'alert alert-success';
            successDiv.innerHTML = '<i class="fa-solid fa-check-circle"></i> ' + data.message;
            
            // Insert after the topbar
            const topbar = document.querySelector('.topbar');
            topbar.parentNode.insertBefore(successDiv, topbar.nextSibling);
            
            // Remove the message after 3 seconds
            setTimeout(() => {
              successDiv.remove();
            }, 3000);
            
            // Reload the page after a short delay
            setTimeout(() => {
              location.reload();
            }, 1500);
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
            // Show success message
            const successDiv = document.createElement('div');
            successDiv.className = 'alert alert-success';
            successDiv.innerHTML = '<i class="fa-solid fa-check-circle"></i> ' + data.message;
            
            // Insert after the topbar
            const topbar = document.querySelector('.topbar');
            topbar.parentNode.insertBefore(successDiv, topbar.nextSibling);
            
            // Remove the message after 3 seconds
            setTimeout(() => {
              successDiv.remove();
            }, 3000);
            
            // Reload page after a short delay
            setTimeout(() => {
              location.reload();
            }, 1500);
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
    
    function filterRPH() {
      const statusFilter = document.getElementById('statusFilter').value.toLowerCase();
      const searchFilter = document.getElementById('searchFilter').value.toLowerCase();
      const rows = document.querySelectorAll('#rphTableBody tr');
      
      rows.forEach(row => {
        const status = row.dataset.status.toLowerCase();
        const guru = row.dataset.guru.toLowerCase();
        const subjek = row.dataset.subjek.toLowerCase();
        
        const matchesStatus = !statusFilter || status.includes(statusFilter);
        const matchesSearch = !searchFilter || guru.includes(searchFilter) || subjek.includes(searchFilter);
        
        row.style.display = matchesStatus && matchesSearch ? '' : 'none';
      });
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
      const modal = document.getElementById('rphModal');
      if (event.target == modal) {
        modal.style.display = 'none';
      }
    }
  </script>
</body>
</html>

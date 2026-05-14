<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_role('guru');

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_rph') {
        $tarikh = $_POST['tarikh'] ?? '';
        $subjek = trim($_POST['subjek'] ?? '');
        $kelas_lengkap = "TAHUN " . ($_POST['tahun'] ?? '') . " " . ($_POST['nama_kelas'] ?? '');
        $masa_terpilih = isset($_POST['masa']) ? implode(", ", $_POST['masa']) : '';
        $tema_tajuk = trim($_POST['tema_tajuk'] ?? '');
        $dskp_sk_sp = trim($_POST['dskp_sk_sp'] ?? '');
        $objektif = trim($_POST['objektif'] ?? '');
        $kriteria_pencapaian_rph = trim($_POST['kriteria_pencapaian'] ?? ''); // Fix variable name typo
        $aktiviti = trim($_POST['aktiviti'] ?? '');
        $kemahiran_tmk = trim($_POST['kemahiran_tmk'] ?? '');
        $pk_kbat = trim($_POST['pk_kbat'] ?? '');
        $abm = trim($_POST['abm'] ?? '');
        $refleksi = trim($_POST['refleksi'] ?? '');
        $pengesah_id = $_POST['pengesah_id'] ?? '';
        $status_submit = $_POST['status_submit'] ?? 'Draf';
        
        if (empty($tarikh) || empty($subjek) || empty($kelas_lengkap) || empty($masa_terpilih)) {
            $error = 'Sila isi semua medan wajib';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO rph (guru_id, tarikh, subjek, kelas, masa, tema_tajuk, dskp_sk_sp, objektif, kriteria_pencapaian, aktiviti, kemahiran_tmk, pk_kbat, abm, refleksi, pengesah_id, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $_SESSION['user_id'], $tarikh, $subjek, $kelas_lengkap, $masa_terpilih, 
                    $tema_tajuk, $dskp_sk_sp, $objektif, $kriteria_pencapaian, $aktiviti, $kemahiran_tmk, $pk_kbat, $abm, $refleksi, $pengesah_id, $status_submit
                ]);
                
                $success = ($status_submit === 'Dihantar') ? 'RPH Berjaya Dihantar untuk Pengesahan!' : 'RPH Berjaya Disimpan sebagai Draf!';
                header('Location: laporanRPHguru.php?success=1');
                exit();
            } catch (PDOException $e) {
                error_log("Add RPH error: " . $e->getMessage());
                $error = 'Ralat sistem. Sila cuba lagi.';
            }
        }
    }
}

// Get RPH records for current teacher
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.nama as guru_nama, p.nama as pengesah_nama, r.tarikh_pengesahan, r.sebab_penolakan
        FROM rph r 
        JOIN users u ON r.guru_id = u.id 
        LEFT JOIN users p ON r.pengesah_id = p.id
        WHERE r.guru_id = ? AND YEAR(r.tarikh) = 2026
        ORDER BY r.tarikh DESC, r.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $rph_records = $stmt->fetchAll();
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
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha512-p6S1Oq2F0mN5Yq8Gm3x+8mTq1m5m8W3cQb8hQ8J8tC4Xx2Q2Q7tQFQmC0B7fGmR8P7f8m0wQh8cQm2t2XQ7qYg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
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
    .table{
        width:100%;
        border-collapse:collapse;
    }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 25px;
      }
    .stat-item {
        background: white; padding: 20px; border-radius: 12px;
        border-left: 5px solid var(--sidebar);
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
      }
    .content-card {
        background: white; border-radius: 16px; padding: 25px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
      }
    .rph-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    .rph-table th {
        background: #f8fafc; text-align: left; padding: 12px 15px;
        font-size: 13px; color: var(--muted); border-bottom: 2px solid #edf2f7;
      }
    .rph-table td { padding: 15px; border-bottom: 1px solid #edf2f7; font-size: 14px; }

    .badge { padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
    .badge-success { background: #dcfce7; color: #166534; }
    .badge-warning { background: #fef9c3; color: #854d0e; }
    .badge-danger { background: #fee2e2; color: #991b1b; }

    .btn {
        padding: 8px 16px; border-radius: 8px; cursor: pointer;
        font-weight: 600; border: none; transition: 0.3s;
        font-size: 13px; display: inline-flex; align-items: center; gap: 8px;
        text-decoration: none;
      }
    .btn-accent { background: var(--accent); color: white; }
    .btn-outline { border: 1px solid #ddd; background: white; color: var(--text); }
    .btn-outline:hover { background: #f9f9f9; }

  </style>
</head>
<body>
  <div class="layout">
    <!-- Sidebar -->
    <aside class="sidebar">
      <div>
        <div class="brand">
          <div class="brand-badge">
          <img src="Gambar/logo_sekolah-removebg-preview.png" alt="Logo Sekolah">
          <img src="Gambar/logo_asms-removebg-preview.png" alt="Logo ASMS">
          </div>
          <div>
            <div style="font-size:11px;opacity:.8;text-transform:uppercase;letter-spacing:.1em">Sistem</div>
            <div style="font-weight:700">Pengurusan Sekolah</div>
          </div>
        </div>
        <nav class="nav">
          <a href="teacherdashboard.php"><i class="fa-solid fa-chart-simple"></i> Dashboard</a>
          <a href="urusbiodataguru.php"><i class="fa-solid fa-id-card"></i> Urus Biodata</a>
          <a href="laporanRPHguru.php"class="active"><i class="fa-regular fa-file-lines"></i> Laporan RPH</a>
        </nav>
        </div>
        <div class="footer-nav">
          <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Keluar</a>
        </div>
      </aside>

    <!-- Main content -->
    <main class="main">
      <div class="topbar">
        <div class="heading">Selamat Datang, <span style="color:var(--accent)"><?php echo htmlspecialchars($_SESSION['nama']); ?></span></div>
        <div class="profile" aria-label="Profil Guru">
          <div class="avatar">
            <?php 
            $stmt = $pdo->prepare("SELECT up.gambar_path FROM user_profiles up WHERE up.user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $profile = $stmt->fetch();
            
            if ($profile && !empty($profile['gambar_path'])) {
                echo '<img src="' . htmlspecialchars($profile['gambar_path']) . '" alt="Profile" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">';
            } else {
                echo strtoupper(substr($_SESSION['nama'], 0, 2));
            }
            ?>
          </div>
          <div>
            <div style="font-weight:700"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
            <div class="muted" style="font-size:12px"><?php echo ucfirst($_SESSION['jawatan']); ?></div>
          </div>
        </div>
      </div>

      <?php if (isset($_GET['success'])): ?>
        <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
          RPH berjaya ditambah!
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
          <?php echo htmlspecialchars($success); ?>
        </div>
      <?php endif; ?>
      
      <?php if ($error): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
          <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <div class="stats-grid">
        
        <div class="stat-item" style="border-left-color: #22c55e;">
          <div style="font-size: 11px; color: var(--muted); text-transform: uppercase;">Sudah Disediakan dan disahkan</div>
          <div style="font-size: 24px; font-weight: 800; color: #22c55e;">
            <?php 
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rph WHERE guru_id = ? AND status = 'Disahkan'");
            $stmt->execute([$_SESSION['user_id']]);
            echo $stmt->fetch()['count'];
            ?>
          </div>
        </div>
        <div class="stat-item" style="border-left-color: #eab308;">
          <div style="font-size: 11px; color: var(--muted); text-transform: uppercase;">Sedang Disediakan / Draf</div>
          <div style="font-size: 24px; font-weight: 800; color: #eab308;">
            <?php 
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rph WHERE guru_id = ? AND status = 'Draf'");
            $stmt->execute([$_SESSION['user_id']]);
            echo $stmt->fetch()['count'];
            ?>
          </div>
        </div>
        <div class="stat-item" style="border-left-color: var(--accent);">
          <div style="font-size: 11px; color: var(--muted); text-transform: uppercase;">Belum Disahkan</div>
          <div style="font-size: 24px; font-weight: 800; color: var(--accent);">
            <?php 
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rph WHERE guru_id = ? AND status IN ('Draf', 'Menunggu')");
            $stmt->execute([$_SESSION['user_id']]);
            echo $stmt->fetch()['count'];
            ?>
          </div>
        </div>
      
      </div>

      <div class="content-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
          <h2 style="margin:0; font-size: 18px;">Rekod Penghantaran RPH</h2>
          <a href="tambah_rph.php" class="btn btn-accent">
            <i class="fa-solid fa-plus"></i> Tambah RPH
          </a>
        </div>

        <table class="rph-table">
          <thead>
            <tr>
              <th>Minggu</th>
              <th>Tarikh</th>
              <th>Subjek / Kelas</th>
              <th>Tajuk Pembelajaran</th>
              <th>Status</th>
              <th>Pengesah</th>
              <th>Tarikh Pengesahan</th>
              <th>Sebab Penolakan</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rph_records as $rph): ?>
            <tr>
              <td><?php echo date('d M', strtotime($rph['tarikh'])); ?></td>
              <td><?php echo date('d/m/Y', strtotime($rph['tarikh'])); ?></td>
              <td><?php echo htmlspecialchars($rph['subjek'] . ' - ' . $rph['kelas']); ?></td>
              <td><?php echo htmlspecialchars($rph['tema_tajuk']); ?></td>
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
                <?php 
                if (!empty($rph['pengesah_nama'])) {
                    echo htmlspecialchars($rph['pengesah_nama']);
                } else {
                    echo '<span class="muted">Belum disahkan</span>';
                }
                ?>
              </td>
              <td>
                <?php 
                if (!empty($rph['tarikh_pengesahan'])) {
                    echo date('d/m/Y H:i:s', strtotime($rph['tarikh_pengesahan']));
                } else {
                    echo '<span class="muted">-</span>';
                }
                ?>
              </td>
              <td style="color:#ef4444; font-size:13px; font-style:italic;">
                <?php echo ($rph['status'] == 'Ditolak' && !empty($rph['sebab_penolakan'])) ? htmlspecialchars($rph['sebab_penolakan']) : '-'; ?>
              </td>
              <td>
                <a href="#" onclick="viewRph(<?php echo $rph['id']; ?>)" class="btn btn-outline" style="padding: 5px 10px; font-size: 12px;">
                  <i class="fa-solid fa-eye"></i>
                </a>
                <?php if ($rph['status'] === 'Draf' || $rph['status'] === 'Ditolak'): ?>
                  <a href="edit_rph.php?id=<?php echo $rph['id']; ?>" class="btn btn-outline" style="padding: 5px 10px; font-size: 12px; margin-left: 5px;">
                    <i class="fa-solid fa-edit"></i>
                  </a>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <script>
    function viewRph(rphId) {
      // Fetch RPH details via AJAX
      fetch('get_rph_details.php?id=' + rphId)
        .then(response => response.json())
        .then(data => {
          const details = `
            <div style="margin-bottom: 20px;">
              <h4 style="margin: 0; color: var(--text);">${data.subjek}</h4>
              <p><strong>Tarikh:</strong> ${data.tarikh}</p>
              <p><strong>Kelas:</strong> ${data.kelas}</p>
              <p><strong>Masa:</strong> ${data.masa}</p>
              <p><strong>Objektif:</strong></p>
              <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                ${data.objektif}
              </div>
              <p><strong>Aktiviti PdP:</strong></p>
              <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                ${data.aktiviti}
              </div>
              <p><strong>ABM:</strong></p>
              <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                ${data.abm}
              </div>
              <p><strong>Refleksi:</strong></p>
              <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                ${data.refleksi || 'Tiada refleksi'}
              </div>
              <p><strong>Status:</strong> 
                <span class="badge ${data.status === 'Disahkan' ? 'badge-success' : data.status === 'Ditolak' ? 'badge-danger' : 'badge-warning'}">
                  ${data.status}
                </span>
              </p>
            </div>
          `;
          document.getElementById('rphDetails').innerHTML = details;
          document.getElementById('rphModal').style.display = 'flex';
        })
        .catch(error => {
          console.error('Error:', error);
          alert('Gagal memuatkan maklumat RPH');
        });
    }
  </script>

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

</body>
</html>
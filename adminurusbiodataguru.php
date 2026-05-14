<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir']);

$success = '';
$error = '';

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $teacher_id = $_POST['teacher_id'] ?? '';
    
    if (!empty($teacher_id)) {
        try {
            // Delete from guru table first (due to foreign key)
            $stmt = $pdo->prepare("DELETE FROM guru WHERE user_id = ?");
            $stmt->execute([$teacher_id]);
            
            // Then delete from users table
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$teacher_id]);
            
            $success = 'Guru berjaya dipadam!';
        } catch (PDOException $e) {
            error_log("Delete teacher error: " . $e->getMessage());
            $error = 'Ralat sistem. Sila cuba lagi.';
        }
    }
}

// Get search term
$search = $_GET['search'] ?? '';

// Get teachers from database
$teachers = [];
try {
    if (!empty($search)) {
        // Search by name or IC
        $stmt = $pdo->prepare("
            SELECT u.id, u.nama, u.ic, u.email, u.status, u.jawatan,
                   g.jawatan as jawatan_guru, g.id as guru_id,
                   up.no_telefon, up.alamat
            FROM users u 
            LEFT JOIN guru g ON u.id = g.user_id
            LEFT JOIN user_profiles up ON u.id = up.user_id
            WHERE u.jawatan = 'guru' 
            AND (u.nama LIKE ? OR u.ic LIKE ?)
            ORDER BY u.nama
        ");
        $searchParam = '%' . $search . '%';
        $stmt->execute([$searchParam, $searchParam]);
    } else {
        // Get all teachers
        $stmt = $pdo->query("
            SELECT u.id, u.nama, u.ic, u.email, u.status, u.jawatan,
                   g.jawatan as jawatan_guru, g.id as guru_id,
                   up.no_telefon, up.alamat
            FROM users u 
            LEFT JOIN guru g ON u.id = g.user_id
            LEFT JOIN user_profiles up ON u.id = up.user_id
            WHERE u.jawatan = 'guru' 
            ORDER BY u.nama
        ");
    }
    $teachers = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching teachers: " . $e->getMessage());
    $teachers = [];
}
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ASMS | Urus Biodata Guru</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  
  <style>
    :root {
      --sidebar: #b79a82; --sidebar-dark: #a08268;
      --accent: #e74c3c; --bg: #f3f4f6; --card: #ffffff;
      --text: #1f2937; --muted: #6b7280; --info: #3498db;
    }
    *{box-sizing:border-box}
    body{ margin:0; font-family:Inter, sans-serif; background:var(--bg); color:var(--text); }
    .layout{ display:grid; grid-template-columns:240px 1fr; min-height:100vh; }
    
    /* Sidebar (Kekal Sama) */
    .sidebar{
        background:linear-gradient(180deg,var(--sidebar),var(--sidebar-dark));
        padding:16px; position: fixed; top:0; left:0; width: 240px; height:100vh;
        display:flex; flex-direction:column; justify-content:space-between; color:#fff; z-index: 10;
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

    /* Kotak Profil (Kanan Atas) */
.profile {
    display: flex;
    align-items: center;
    gap: 15px;
    background: #ffffff; /* Kotak putih */
    padding: 10px 25px;
    border-radius: 20px; /* Melengkung seperti dalam gambar */
    box-shadow: 0 4px 6px rgba(0,0,0,0.05); /* Bayang halus */
}

/* Bulatan Merah Initials */
.avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background-color: #e74c3c; /* Warna merah */
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-weight: 800;
    font-size: 16px;
    flex-shrink: 0;
}

/* Teks Nama & Role */
.profile-info {
    display: flex;
    flex-direction: column;
}

.profile-name {
    font-weight: 700;
    color: #1f2937;
    font-size: 15px;
    line-height: 1.2;
}

.profile-role {
    color: #6b7280;
    font-size: 13px;
}
    /* Table & Content Styling */
    .content-card { background: var(--card); border-radius: 18px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
    .table-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    
    .search-box { position: relative; width: 300px; }
    .search-box input {
        width: 100%; padding: 10px 15px 10px 40px; border-radius: 10px;
        border: 1px solid #ddd; outline: none; font-size: 14px;
    }
    .search-box i { position: absolute; left: 15px; top: 12px; color: var(--muted); }

    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; padding: 12px; background: #f8fafc; color: var(--muted); font-size: 12px; text-transform: uppercase; border-bottom: 2px solid #edf2f7; }
    td { padding: 15px 12px; border-bottom: 1px solid #edf2f7; font-size: 14px; }
    tr:hover { background-color: #f9fafb; }

    /* Badge Status */
    .badge { padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
    .badge-aktif { background: #dcfce7; color: #166534; }
    .badge-cuti { background: #fef9c3; color: #854d0e; }
    .badge-tidak-aktif { background: #fee2e2; color: #991b1b; }

    /* Action Buttons */
    .btn { padding: 8px 15px; border-radius: 8px; border: none; cursor: pointer; font-size: 13px; font-weight: 600; transition: 0.2s; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
    .btn-add { background: var(--sidebar); color: white; }
    .btn-edit { background: #e0f2fe; color: #0369a1; }
    .btn-delete { background: #fee2e2; color: #991b1b; }
    .btn:hover { opacity: 0.8; }
    
    /* Modal Styles */
    .modal {
        display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.5); z-index: 1000;
        align-items: center; justify-content: center;
    }
    
    .modal-content {
        background: white; padding: 30px; border-radius: 15px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto;
    }
    
    .modal-header {
        display: flex; justify-content: space-between; align-items: center;
        margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 15px;
    }
    
    .modal-header h3 {
        margin: 0; color: var(--text); font-size: 20px;
    }
    
    .btn-close {
        background: none; border: none; font-size: 24px;
        cursor: pointer; color: var(--muted); padding: 0;
    }
    
    .detail-grid {
        display: grid; grid-template-columns: 120px 1fr; gap: 15px;
        margin-bottom: 15px;
    }
    
    .detail-label {
        font-weight: 600; color: var(--muted); font-size: 14px;
    }
    
    .detail-value {
        font-size: 14px; color: var(--text);
    }
    
    .alert {
        padding: 12px 15px; border-radius: 8px; margin-bottom: 20px;
        font-size: 14px; font-weight: 500;
    }
    
    .alert-success {
        background: #dcfce7; color: #166534; border: 1px solid #bbf7d0;
    }
    
    .alert-danger {
        background: #fee2e2; color: #991b1b; border: 1px solid #fecaca;
    }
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
        </nav>

        <div class="nav-label">Pengurusan Guru</div>
        <nav class="nav">
          <a href="adminurusbiodataguru.php" class="active"><i class="fa-solid fa-users"></i> Urus Biodata Guru</a>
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
        <div class="heading">Urus Biodata Guru</div>
        <div class="profile" aria-label="Profil Admin">
    <div class="avatar"><?php echo strtoupper(substr($_SESSION['nama'], 0, 2)); ?></div>
    
    <div class="profile-info">
        <div class="profile-name"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
        <div class="profile-role"><?php echo ucfirst($_SESSION['jawatan']); ?></div>
    </div>
</div>
      </div>

      <div class="content-card">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="table-header">
            <h2 style="margin: 0;">Senarai Guru</h2>
            <div class="search-box">
                <form method="GET" action="">
                    <i class="fa-solid fa-search"></i>
                    <input type="text" name="search" placeholder="Cari nama atau no IC..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
            </div>
        </div>
        
        <a href="tambah_guru.php" class="btn btn-add"><i class="fa-solid fa-user-plus"></i> Tambah Guru Baru</a>
        
        <table>
            <thead>
                <tr>
                    <th>Nama Guru</th>
                    <th>No. Kad Pengenalan</th>
                    <th>E-mel</th>
                    <th>Status</th>
                    <th>Tindakan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($teachers as $teacher): ?>
                <tr>
                    <td><strong><?php echo $teacher['nama']; ?></strong></td>
                    <td><?php echo $teacher['ic']; ?></td>
                    <td><?php echo $teacher['email']; ?></td>
                    <td>
                        <span class="badge <?php echo ($teacher['status'] == 'Aktif') ? 'badge-aktif' : 'badge-cuti'; ?>">
                            <?php echo $teacher['status']; ?>
                        </span>
                    </td>
                    <td>
                        <div style="display: flex; gap: 8px;">
                            <button class="btn btn-edit" onclick="viewTeacher(<?php echo $teacher['id']; ?>)" title="Lihat">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="teacher_id" value="<?php echo $teacher['id']; ?>">
                                <button type="submit" class="btn btn-delete" title="Padam" onclick="return confirm('Adakah anda pasti ingin memadam guru ini?')">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
      </div>

      <!-- View Teacher Modal -->
      <div id="viewModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Maklumat Guru</h3>
                <button class="btn-close" onclick="closeModal('viewModal')">&times;</button>
            </div>
            <div id="teacherDetails"></div>
        </div>
      </div>
    </main>
  </div>

  <script>
    const teachers = <?php echo json_encode($teachers); ?>;
    
    function viewTeacher(teacherId) {
        const teacher = teachers.find(t => t.id == teacherId);
        if (teacher) {
            const details = `
                <div class="detail-grid">
                    <div class="detail-label">Nama Penuh</div>
                    <div class="detail-value">${teacher.nama}</div>
                    
                    <div class="detail-label">No. Kad Pengenalan</div>
                    <div class="detail-value">${teacher.ic}</div>
                    
                    <div class="detail-label">E-mel</div>
                    <div class="detail-value">${teacher.email}</div>
                    
                    <div class="detail-label">Jawatan</div>
                    <div class="detail-value">${teacher.jawatan_guru || 'Guru'}</div>
                    
                    <div class="detail-label">No. Telefon</div>
                    <div class="detail-value">${teacher.no_telefon || '-'}</div>
                    
                    <div class="detail-label">Alamat</div>
                    <div class="detail-value">${teacher.alamat || '-'}</div>
                    
                    <div class="detail-label">Status</div>
                    <div class="detail-value">
                        <span class="badge ${teacher.status == 'Aktif' ? 'badge-aktif' : 'badge-cuti'}">
                            ${teacher.status}
                        </span>
                    </div>
                </div>
            `;
            document.getElementById('teacherDetails').innerHTML = details;
            document.getElementById('viewModal').style.display = 'flex';
        }
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('viewModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
  </script>
</body>
</html>
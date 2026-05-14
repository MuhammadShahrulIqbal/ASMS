<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir']);

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $ic = trim($_POST['ic'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $kata_laluan = $_POST['kata_laluan'] ?? '';
    $status = $_POST['status'] ?? 'Aktif';
    
    // Validation
    if (empty($nama) || empty($ic) || empty($email) || empty($kata_laluan)) {
        $error = 'Sila isi semua medan wajib';
    } elseif (!validate_email($email)) {
        $error = 'Format email tidak sah';
    } elseif (!validate_ic($ic)) {
        $error = 'Format No. Kad Pengenalan tidak sah (XXXXXX-XX-XXXX)';
    } elseif (strlen($kata_laluan) < 6) {
        $error = 'Kata laluan mesti sekurang-kurangnya 6 karakter';
    } else {
        try {
            // Check if email or IC already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR ic = ?");
            $stmt->execute([$email, $ic]);
            
            if ($stmt->fetch()) {
                $error = 'Email atau No. Kad Pengenalan sudah wujud';
            } else {
                // Hash password
                $hashed_password = password_hash($kata_laluan, PASSWORD_DEFAULT);
                
                // Insert into users table
                $stmt = $pdo->prepare("
                    INSERT INTO users (nama, email, kata_laluan, ic, jawatan, status) 
                    VALUES (?, ?, ?, ?, 'guru', ?)
                ");
                $stmt->execute([$nama, $email, $hashed_password, $ic, $status]);
                
                // Get the user ID
                $user_id = $pdo->lastInsertId();
                
                // Insert into guru table
                $stmt = $pdo->prepare("
                    INSERT INTO guru (user_id, nama, ic, email, status) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$user_id, $nama, $ic, $email, $status]);
                
                $success = 'Guru baharu berjaya ditambah!';
                
                // Clear form
                $nama = $ic = $email = $kata_laluan = '';
            }
        } catch (PDOException $e) {
            error_log("Add teacher error: " . $e->getMessage());
            $error = 'Ralat sistem. Sila cuba lagi.';
        }
    }
}
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ASMS | Tambah Guru Baharu</title>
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
    
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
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
    
    @media (max-width: 768px) {
        .form-row { grid-template-columns: 1fr; }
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
        <div class="heading">Tambah Guru Baharu</div>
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

          <form method="POST" action="">
            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="nama">Nama Penuh *</label>
                <input type="text" id="nama" name="nama" class="form-control" 
                       value="<?php echo htmlspecialchars($nama ?? ''); ?>" required>
              </div>
              
              <div class="form-group">
                <label class="form-label" for="ic">No. Kad Pengenalan *</label>
                <input type="text" id="ic" name="ic" class="form-control" 
                       placeholder="XXXXXX-XX-XXXX" 
                       value="<?php echo htmlspecialchars($ic ?? ''); ?>" required>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="email">Email *</label>
              <input type="email" id="email" name="email" class="form-control" 
                     value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
            </div>

            <div class="form-group">
              <label class="form-label" for="kata_laluan">Kata Laluan *</label>
              <input type="password" id="kata_laluan" name="kata_laluan" class="form-control" 
                     placeholder="Minimum 6 karakter" required>
            </div>

            <div class="form-group">
              <label class="form-label" for="status">Status</label>
              <select id="status" name="status" class="form-control form-select">
                <option value="Aktif" <?php echo (isset($status) && $status === 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                <option value="Cuti" <?php echo (isset($status) && $status === 'Cuti') ? 'selected' : ''; ?>>Cuti</option>
                <option value="Tidak Aktif" <?php echo (isset($status) && $status === 'Tidak Aktif') ? 'selected' : ''; ?>>Tidak Aktif</option>
              </select>
            </div>

            <div class="btn-container">
              <a href="adminurusbiodataguru.php" class="btn btn-secondary btn-back">
                <i class="fa-solid fa-arrow-left"></i> Kembali
              </a>
              <button type="submit" class="btn btn-primary btn-submit">
                <i class="fa-solid fa-save"></i> Simpan Guru
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
</body>
</html>

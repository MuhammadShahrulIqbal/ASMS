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
    
    if ($action === 'update_profile') {
        $nama = trim($_POST['nama'] ?? '');
        $ic = trim($_POST['ic'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $no_telefon = trim($_POST['no_telefon'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        
        if (empty($nama) || empty($ic) || empty($email)) {
            $error = 'Sila isi semua medan wajib';
        } else {
            try {
                // Update users table
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET nama = ?, ic = ?, email = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$nama, $ic, $email, $_SESSION['user_id']]);
                
                // Update or insert user_profiles table
                $stmt = $pdo->prepare("
                    INSERT INTO user_profiles (user_id, no_telefon, alamat) 
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                    no_telefon = VALUES(no_telefon), 
                    alamat = VALUES(alamat)
                ");
                $stmt->execute([$_SESSION['user_id'], $no_telefon, $alamat]);
                
                // Update session name
                $_SESSION['nama'] = $nama;
                
                $success = 'Maklumat berjaya dikemaskini!';
            } catch (PDOException $e) {
                error_log("Update profile error: " . $e->getMessage());
                $error = 'Ralat sistem. Sila cuba lagi.';
            }
        }
    } elseif ($action === 'upload_image' && isset($_FILES['profile_image'])) {
        if ($_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            $file_info = finfo_open(FILEINFO_MIME_TYPE);
            $file_type = finfo_file($file_info, $_FILES['profile_image']['tmp_name']);
            finfo_close($file_info);
            
            if (in_array($file_type, $allowed_types) && $_FILES['profile_image']['size'] <= $max_size) {
                $upload_dir = 'uploads/profiles/';
                
                // Create directory if it doesn't exist
                if (!file_exists($upload_dir)) {
                    if (!mkdir($upload_dir, 0777, true)) {
                        error_log("Failed to create directory: " . $upload_dir);
                        $error = 'Gagal mencipta direktori muat naik.';
                        goto skip_upload;
                    }
                }
                
                // Check if directory is writable
                if (!is_writable($upload_dir)) {
                    error_log("Directory not writable: " . $upload_dir);
                    $error = 'Direktori muat naik tidak boleh ditulis.';
                    goto skip_upload;
                }
                
                $file_extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                $file_name = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                error_log("Attempting to upload file to: " . $file_path);
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $file_path)) {
                    error_log("File uploaded successfully to: " . $file_path);
                    
                    // Update database with image path
                    $stmt = $pdo->prepare("
                        INSERT INTO user_profiles (user_id, gambar_path) 
                        VALUES (?, ?)
                        ON DUPLICATE KEY UPDATE 
                        gambar_path = VALUES(gambar_path)
                    ");
                    if ($stmt->execute([$_SESSION['user_id'], $file_path])) {
                        $success = 'Gambar profil berjaya dimuat naik!';
                    } else {
                        error_log("Database update failed for user_id: " . $_SESSION['user_id']);
                        $error = 'Gagal mengemas kini pangkalan data.';
                    }
                } else {
                    error_log("move_uploaded_file failed. Error: " . $_FILES['profile_image']['error']);
                    $error = 'Gagal memuat naik gambar. Sila cuba lagi.';
                }
            } else {
                $error = 'Format atau saiz gambar tidak sah. Hanya JPEG, PNG, GIF dibenarkan (max 5MB).';
            }
        } else {
            $error = 'Sila pilih gambar untuk dimuat naik.';
        }
        
        skip_upload:
        // This label allows jumping to the end if there's an error
    }
}

// Get user profile data
try {
    $stmt = $pdo->prepare("
        SELECT u.nama, u.ic, u.email, up.no_telefon, up.alamat, up.gambar_path 
        FROM users u 
        LEFT JOIN user_profiles up ON u.id = up.user_id 
        WHERE u.id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Get profile error: " . $e->getMessage());
    $user_data = null;
}
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ASMS | Urus Biodata </title>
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
        margin:0;
        font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
        background:var(--bg);
        color:var(--text)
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
    .biodata-grid {
        display: grid;
        grid-template-columns: 300px 1fr; /* Kiri untuk gambar, kanan untuk data */
        gap: 24px;
        background: #fff;
        padding: 30px;
        border-radius: 16px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }

    .photo-section {
        text-align: center;
        border-right: 1px solid #eee;
        padding-right: 20px;
    }

    .profile-photo {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid var(--bg);
        margin-bottom: 15px;
    }

    .photo-container {
    width: 160px;
    height: 180px; /* Bentuk sedikit menegak (portrait) */
    background-color: #e5e7eb; /* Warna kelabu cair */
    border: 2px dashed #9ca3af; /* Garisan putus-putus sebagai penanda */
    border-radius: 12px;
    margin: 0 auto 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
    }

    .photo-container img {
    width: 100%;
    height: 100%;
    object-fit: cover; /* Mengekalkan ratio gambar tanpa penyet */
    }

    .photo-placeholder-icon {
    font-size: 50px;
    color: #9ca3af;
    }

    .data-group {
        margin-bottom: 25px;
    }

    .data-group h3 {
        font-size: 16px;
        color: var(--sidebar-dark);
        border-bottom: 2px solid var(--sidebar);
        padding-bottom: 8px;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .info-table {
        width: 100%;
        border-collapse: collapse;
    }

    .info-table td {
        padding: 10px 0;
        font-size: 14px;
        vertical-align: top;
    }

    .label {
        width: 180px;
        font-weight: 600;
        color: var(--muted);
    }

    .value {
        color: var(--text);
        font-weight: 500;
    }

    .btn-edit {
        background: var(--sidebar);
        color: white;
        border: none;
        padding: 8px 16px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 13px;
        transition: 0.3s;
    }

    .btn-edit:hover {
        background: var(--sidebar-dark);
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
          <a href="teacherdashboard.php"><i class="fa-solid fa-chart-simple"></i> Dashboard</a>
          <a href="urusbiodataguru.php"class="active"><i class="fa-solid fa-id-card"></i> Urus Biodata</a>
          <a href="laporanRPHguru.php"><i class="fa-regular fa-file-lines"></i> Laporan RPH</a>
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
            if ($user_data && !empty($user_data['gambar_path'])) {
                echo '<img src="' . htmlspecialchars($user_data['gambar_path']) . '" alt="Profile" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">';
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

      <div class="biodata-grid">
        <div class="photo-section">
          <div class="photo-container">
            <?php 
            if ($user_data && !empty($user_data['gambar_path'])) {
                echo '<img src="' . htmlspecialchars($user_data['gambar_path']) . '" alt="Profile" class="profile-photo">';
            } else {
                echo '<i class="fa-solid fa-user-tie photo-placeholder-icon"></i>';
            }
            ?>
          </div>

          <h2 style="margin: 10px 0 5px; font-size: 18px;"><?php echo htmlspecialchars($user_data['nama'] ?? $_SESSION['nama']); ?></h2>
          <p style="color: var(--muted); font-size: 13px; margin-bottom: 20px;"><?php echo htmlspecialchars($user_data['ic'] ?? ''); ?></p>
          
          <form method="POST" enctype="multipart/form-data" style="margin-top: 15px;">
            <input type="hidden" name="action" value="upload_image">
            <input type="file" name="profile_image" accept="image/*" style="display: none;" id="profile_image_input">
            <button type="button" class="btn-edit" style="width: 100%;" onclick="document.getElementById('profile_image_input').click()">
              <i class="fa-solid fa-camera"></i> Tukar Gambar Profil
            </button>
          </form>
        </div>

        <div class="details-section">
          <form method="POST" action="">
            <input type="hidden" name="action" value="update_profile">
            
            <div class="data-group">
              <h3><i class="fa-solid fa-user"></i> MAKLUMAT DIRI</h3>
              <table class="info-table">
                <tr>
                  <td class="label">Nama Penuh</td>
                  <td class="value">
                    <input type="text" name="nama" value="<?php echo htmlspecialchars($user_data['nama'] ?? ''); ?>" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                  </td>
                </tr>
                <tr>
                  <td class="label">No. Kad Pengenalan</td>
                  <td class="value">
                    <input type="text" name="ic" value="<?php echo htmlspecialchars($user_data['ic'] ?? ''); ?>" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                  </td>
                </tr>
                <tr>
                  <td class="label">E-mel</td>
                  <td class="value">
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                  </td>
                </tr>
                <tr>
                  <td class="label">No. Telefon</td>
                  <td class="value">
                    <input type="tel" name="no_telefon" value="<?php echo htmlspecialchars($user_data['no_telefon'] ?? ''); ?>" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                  </td>
                </tr>
                <tr>
                  <td class="label">Alamat</td>
                  <td class="value">
                    <textarea name="alamat" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; resize: vertical;"><?php echo htmlspecialchars($user_data['alamat'] ?? ''); ?></textarea>
                  </td>
                </tr>
              </table>
            </div>

            <div style="text-align: center; margin-top: 30px;">
              <button type="submit" class="btn-edit" style="padding: 12px 30px; font-size: 15px;">
                <i class="fa-solid fa-save"></i> Simpan Maklumat
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
  
  <script>
    // Auto-submit form when file is selected
    document.getElementById('profile_image_input').addEventListener('change', function() {
      if (this.files && this.files[0]) {
        // Show loading state
        const button = this.nextElementSibling;
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memuat naik...';
        button.disabled = true;
        
        // Submit form
        this.form.submit();
      }
    });
  </script>
</body>
</html>
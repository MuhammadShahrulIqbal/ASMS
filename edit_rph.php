<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir', 'guru']);

$rph_id = $_GET['id'] ?? '';
$error = '';
$success = '';

if (empty($rph_id)) {
    header('Location: laporanRPHguru.php');
    exit;
}

// Get RPH details for editing
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.nama as guru_nama 
        FROM rph r 
        JOIN users u ON r.guru_id = u.id 
        WHERE r.id = ? AND (r.guru_id = ? OR ? IN ('admin', 'pentadbir'))
    ");
    $stmt->execute([$rph_id, $_SESSION['user_id'], $_SESSION['jawatan']]);
    $rph = $stmt->fetch();
    
    if (!$rph) {
        $_SESSION['error'] = 'RPH tidak dijumpai atau anda tidak mempunyai kebenaran.';
        header('Location: laporanRPHguru.php');
        exit;
    }
    
    // Check if RPH can be edited (only Draf or Ditolak status)
    if ($rph['status'] !== 'Draf' && $rph['status'] !== 'Ditolak' && $_SESSION['jawatan'] === 'guru') {
        $_SESSION['error'] = 'RPH hanya boleh diedit jika status adalah Draf atau Ditolak.';
        header('Location: laporanRPHguru.php');
        exit;
    }
    
    
} catch (PDOException $e) {
    error_log("Get RPH error: " . $e->getMessage());
    $_SESSION['error'] = 'Ralat sistem. Sila cuba lagi.';
    header('Location: laporanRPHguru.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tarikh = $_POST['tarikh'] ?? '';
    $subjek = trim($_POST['subjek'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $masa = isset($_POST['masa']) ? implode(", ", $_POST['masa']) : '';
    $tema_tajuk = trim($_POST['tema_tajuk'] ?? '');
    $dskp_sk_sp = trim($_POST['dskp_sk_sp'] ?? '');
    $objektif = trim($_POST['objektif'] ?? '');
    $kriteria_pencapaian = trim($_POST['kriteria_pencapaian'] ?? '');
    $aktiviti = trim($_POST['aktiviti'] ?? '');
    $kemahiran_tmk = trim($_POST['kemahiran_tmk'] ?? '');
    $pk_kbat = trim($_POST['pk_kbat'] ?? '');
    $abm = trim($_POST['abm'] ?? '');
    $refleksi = trim($_POST['refleksi'] ?? '');
    $pengesah_id = $_POST['pengesah_id'] ?? '';
    $action_type = $_POST['action_type'] ?? 'save_draft';
    
    if (empty($tarikh) || empty($subjek) || empty($kelas) || empty($masa)) {
        $error = 'Sila isi semua medan wajib (*)';
    } else {
        try {
            // Determine status based on action
            $new_status = ($action_type === 'submit') ? 'Menunggu' : 'Draf';
            
            $stmt = $pdo->prepare("
                UPDATE rph 
                SET tarikh = ?, subjek = ?, kelas = ?, masa = ?, 
                    tema_tajuk = ?, dskp_sk_sp = ?, objektif = ?, 
                    kriteria_pencapaian = ?, aktiviti = ?, kemahiran_tmk = ?, 
                    pk_kbat = ?, abm = ?, refleksi = ?, pengesah_id = ?, 
                    status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            $stmt->execute([
                $tarikh, $subjek, $kelas, $masa, 
                $tema_tajuk, $dskp_sk_sp, $objektif, 
                $kriteria_pencapaian, $aktiviti, $kemahiran_tmk, 
                $pk_kbat, $abm, $refleksi, $pengesah_id, 
                $new_status, $rph_id
            ]);
            
            $success = ($new_status === 'Menunggu') ? 
                'RPH berjaya dikemaskini dan dihantar untuk pengesahan!' : 
                'RPH berjaya dikemaskini sebagai draf!';
                
            header('Location: laporanRPHguru.php?success=1');
            exit();
            
        } catch (PDOException $e) {
            error_log("Update RPH error: " . $e->getMessage());
            $error = 'Ralat sistem. Sila cuba lagi.';
        }
    }
}

// Get list of pentadbir for pengesah dropdown
$pentadbir_list = [];
try {
    $stmt = $pdo->query("
        SELECT id, nama, jawatan 
        FROM users 
        WHERE jawatan IN ('admin', 'pentadbir', 'guru besar', 'penolong kanan pentadbiran', 'penolong kanan hem') 
        AND status = 'aktif'
        ORDER BY 
            CASE 
                WHEN jawatan = 'guru besar' THEN 1
                WHEN jawatan = 'penolong kanan pentadbiran' THEN 2
                WHEN jawatan = 'penolong kanan hem' THEN 3
                WHEN jawatan = 'admin' THEN 4
                WHEN jawatan = 'pentadbir' THEN 5
                ELSE 6
            END,
            nama ASC
    ");
    $pentadbir_list = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching pentadbir list: " . $e->getMessage());
}

$list_kelas = ['Sinar', 'Gemilang', 'Bijak', 'Unggul', 'Lestari', 'Optimis'];
$list_subjek = ['Bahasa Melayu', 'Bahasa Inggeris', 'Sains', 'Matematik', 'Pendidikan Islam', 'Pendidikan Muzik', 'Pendidikan Jasmani', 'Pendidikan Kesihatan', 'Pendidikan Seni Visual', 'Bahasa Arab', 'Sejarah'];
$list_masa = ['08:00 AM - 09:00 AM', '09:00 AM - 10:00 AM', '10:00 AM - 11:00 AM', '11:00 AM - 12:00 PM', '12:00 PM - 01:00 PM', '01:00 PM - 02:00 PM'];
?>

<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ASMS | Edit RPH</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    :root {
      --sidebar: #b79a82; --sidebar-dark: #a08268;
      --accent: #e74c3c; --bg: #f3f4f6; --card: #ffffff;
      --text: #1f2937; --muted: #6b7280; 
    }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Inter, sans-serif; background: var(--bg); color: var(--text); }
    .layout { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
    
    .sidebar {
        background: linear-gradient(180deg, var(--sidebar), var(--sidebar-dark));
        padding: 16px; position: fixed; top: 0; left: 0; width: 240px; height: 100vh;
        display: flex; flex-direction: column; justify-content: space-between; color: #fff; z-index: 10;
    }
    .brand { display: flex; gap: 12px; align-items: center; margin-bottom: 24px; }
    .brand-badge img { width: 50px; height: auto; }
    .nav { display: flex; flex-direction: column; gap: 5px; }
    .nav a {
        display: flex; align-items: center; gap: 10px; padding: 10px 12px;
        border-radius: 12px; color: #fff; text-decoration: none; transition: .2s; font-size: 14px;
    }
    .nav a:hover { background: rgba(255,255,255,0.1); }
    .nav a.active { background: var(--accent); }

    .main { grid-column: 2 / 3; padding: 24px; }
    .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .profile { display: flex; gap: 10px; align-items: center; background: var(--card); padding: 8px 12px; border-radius: 16px; box-shadow: 0 1px 2px rgba(0,0,0,.06); }
    .avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--accent); display: grid; place-items: center; color: #fff; font-weight: 700; }

    .content-card { background: white; border-radius: 18px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    .heading { font-size: 24px; font-weight: 800; }

    .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 500; border-left: 5px solid; }
    .alert-success { background: #dcfce7; color: #166534; border-color: #22c55e; }
    .alert-danger { background: #fee2e2; color: #991b1b; border-color: #ef4444; }
    .alert-warning { background: #fffbeb; color: #92400e; border-color: #f59e0b; }

    .form-group { margin-bottom: 20px; }
    .form-label { display: block; margin-bottom: 8px; font-weight: 700; color: var(--text); font-size: 14px; }
    .form-control { 
        width: 100%; padding: 12px; border: 1px solid #e5e7eb; border-radius: 10px; 
        font-size: 14px; outline: none; transition: 0.2s; font-family: inherit;
    }
    .form-control:focus { border-color: var(--sidebar); box-shadow: 0 0 0 3px rgba(183, 154, 130, 0.1); }
    
    .btn { padding: 12px 24px; border-radius: 10px; font-weight: 700; cursor: pointer; border: none; transition: 0.2s; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; }
    .btn-primary { background: var(--sidebar); color: white; }
    .btn-primary:hover { background: var(--sidebar-dark); transform: translateY(-1px); }
    .btn-secondary { background: #f3f4f6; color: #4b5563; text-decoration: none; }
    .btn-success { background: #22c55e; color: white; }
    .btn-success:hover { background: #16a34a; transform: translateY(-1px); }
    
    .radio-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 25px;
    }
    .radio-toolbar input[type="checkbox"], 
    .radio-toolbar input[type="radio"] {
        display: none !important;
    }
    .radio-toolbar label {
        display: inline-block;
        background-color: #fff;
        padding: 10px 20px;
        font-size: 14px;
        border: 2px solid #ddd;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s;
        margin-bottom: 5px;
    }
    .radio-toolbar input[type="checkbox"]:checked + label,
    .radio-toolbar input[type="radio"]:checked + label {
        background-color: var(--sidebar);
        border-color: var(--sidebar);
        color: white;
        box-shadow: 0 4px 8px rgba(183,154,130,0.3);
    }
    .radio-toolbar label:hover {
        border-color: var(--sidebar);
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
            <div style="font-weight:700">Sistem Pengurusan Sekolah</div>
          </div>
        </div>

        <nav class="nav">
          <a href="teacherdashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
          <a href="laporanRPHguru.php"><i class="fa-regular fa-file-lines"></i> Laporan RPH</a>
        </nav>
      </div>
      <nav class="nav" style="margin-bottom: 20px;">
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Keluar</a>
      </nav>
    </aside>

    <main class="main">
      <div class="topbar">
        <div class="heading">Edit RPH</div>
        <div class="profile">
          <div class="avatar"><?php echo strtoupper(substr($_SESSION['nama'], 0, 2)); ?></div>
          <div>
            <div style="font-weight:700; font-size:13px;"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
            <div style="color:var(--muted); font-size:11px;"><?php echo ucfirst($_SESSION['jawatan']); ?></div>
          </div>
        </div>
      </div>

      <?php if ($success): ?> <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?php echo $success; ?></div> <?php endif; ?>
      <?php if ($error): ?> <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo $error; ?></div> <?php endif; ?>

      <?php if ($rph['status'] == 'Ditolak' && !empty($rph['sebab_penolakan'])): ?>
        <div class="alert alert-warning">
          <strong><i class="fa-solid fa-comment-dots"></i> Sebab Penolakan:</strong><br>
          <p style="margin: 8px 0 0 0; font-style: italic;">"<?php echo htmlspecialchars($rph['sebab_penolakan']); ?>"</p>
        </div>
      <?php endif; ?>

      <div class="content-card">
        <form method="POST" action="">
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
              <div class="form-group">
                <label class="form-label">Tarikh *</label>
                <input type="date" name="tarikh" class="form-control" value="<?php echo htmlspecialchars($rph['tarikh']); ?>" required>
              </div>
              <div class="form-group">
                <label class="form-label">Subjek *</label>
                <select name="subjek" class="form-control" required>
                  <option value="">-- Pilih Subjek --</option>
                  <?php foreach ($list_subjek as $subjek): ?>
                    <option value="<?php echo $subjek; ?>" <?php echo ($rph['subjek'] === $subjek) ? 'selected' : ''; ?>>
                      <?php echo $subjek; ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
          </div>

          <div class="form-group">
            <label class="form-label">Kelas *</label>
            <input type="text" name="kelas" class="form-control" value="<?php echo htmlspecialchars($rph['kelas']); ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label">Masa *</label>
            <div class="radio-toolbar">
              <?php 
              $selected_masa = explode(', ', $rph['masa']);
              foreach ($list_masa as $m): 
                $checked = in_array($m, $selected_masa) ? 'checked' : '';
                $id = 'm_' . md5($m);
              ?>
                <input type="checkbox" name="masa[]" value="<?php echo $m; ?>" id="<?php echo $id; ?>" <?php echo $checked; ?>>
                <label for="<?php echo $id; ?>"><?php echo $m; ?></label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Tema / Tajuk Pembelajaran</label>
            <input type="text" name="tema_tajuk" class="form-control" value="<?php echo htmlspecialchars($rph['tema_tajuk'] ?? ''); ?>">
          </div>

          <div class="form-group">
            <label class="form-label">DSKP - Standard Kandungan & Standard Pembelajaran</label>
            <textarea name="dskp_sk_sp" class="form-control" rows="3"><?php echo htmlspecialchars($rph['dskp_sk_sp'] ?? ''); ?></textarea>
          </div>

          <div class="form-group">
            <label class="form-label">Objektif Pembelajaran</label>
            <textarea name="objektif" class="form-control" rows="3"><?php echo htmlspecialchars($rph['objektif'] ?? ''); ?></textarea>
          </div>

          <div class="form-group">
            <label class="form-label">Kriteria Pencapaian</label>
            <textarea name="kriteria_pencapaian" class="form-control" rows="3"><?php echo htmlspecialchars($rph['kriteria_pencapaian'] ?? ''); ?></textarea>
          </div>

          <div class="form-group">
            <label class="form-label">Aktiviti PdP</label>
            <textarea name="aktiviti" class="form-control" rows="4"><?php echo htmlspecialchars($rph['aktiviti'] ?? ''); ?></textarea>
          </div>

          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
              <label class="form-label">Kemahiran TMK</label>
              <select name="kemahiran_tmk" class="form-control">
                <option value="">-- Pilih Kemahiran --</option>
                <option value="Pembelajaran Berasaskan Projek" <?php echo ($rph['kemahiran_tmk'] === 'Pembelajaran Berasaskan Projek') ? 'selected' : ''; ?>>Pembelajaran Berasaskan Projek</option>
                <option value="Pembelajaran Berasaskan Masalah" <?php echo ($rph['kemahiran_tmk'] === 'Pembelajaran Berasaskan Masalah') ? 'selected' : ''; ?>>Pembelajaran Berasaskan Masalah</option>
                <option value="Inkuiri Penemuan" <?php echo ($rph['kemahiran_tmk'] === 'Inkuiri Penemuan') ? 'selected' : ''; ?>>Inkuiri Penemuan</option>
                <option value="Pembelajaran Koperatif" <?php echo ($rph['kemahiran_tmk'] === 'Pembelajaran Koperatif') ? 'selected' : ''; ?>>Pembelajaran Koperatif</option>
                <option value="Kecerdasan Pelbagai" <?php echo ($rph['kemahiran_tmk'] === 'Kecerdasan Pelbagai') ? 'selected' : ''; ?>>Kecerdasan Pelbagai</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">KBAT / I-THINK</label>
              <select name="pk_kbat" class="form-control">
                <option value="">-- Pilih Aras Pemikiran --</option>
                <option value="Mengaplikasi" <?php echo ($rph['pk_kbat'] === 'Mengaplikasi') ? 'selected' : ''; ?>>Mengaplikasi</option>
                <option value="Menganalisis" <?php echo ($rph['pk_kbat'] === 'Menganalisis') ? 'selected' : ''; ?>>Menganalisis</option>
                <option value="Menilai" <?php echo ($rph['pk_kbat'] === 'Menilai') ? 'selected' : ''; ?>>Menilai</option>
                <option value="Mencipta" <?php echo ($rph['pk_kbat'] === 'Mencipta') ? 'selected' : ''; ?>>Mencipta</option>
                <option value="Peta Bulatan" <?php echo ($rph['pk_kbat'] === 'Peta Bulatan') ? 'selected' : ''; ?>>Peta Bulatan (I-Think)</option>
                <option value="Peta Buih" <?php echo ($rph['pk_kbat'] === 'Peta Buih') ? 'selected' : ''; ?>>Peta Buih (I-Think)</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Bahan Bantu Mengajar (ABM)</label>
            <input type="text" name="abm" class="form-control" value="<?php echo htmlspecialchars($rph['abm'] ?? ''); ?>">
          </div>

          <div class="form-group">
            <label class="form-label">Refleksi / Impak</label>
            <textarea name="refleksi" class="form-control" rows="3"><?php echo htmlspecialchars($rph['refleksi'] ?? ''); ?></textarea>
          </div>

          <div class="form-group">
            <label class="form-label"><i class="fa-solid fa-user-check"></i> PILIH PENGESAH RPH</label>
            <select name="pengesah_id" class="form-control" required>
                <option value="">-- Sila Pilih Pengesah --</option>
                <?php if (!empty($pentadbir_list)): ?>
                    <?php foreach ($pentadbir_list as $pentadbir): ?>
                        <option value="<?php echo $pentadbir['id']; ?>" <?php echo ($rph['pengesah_id'] == $pentadbir['id']) ? 'selected' : ''; ?>>
                            <?php 
                            echo htmlspecialchars(strtoupper($pentadbir['nama']));
                            if (!empty($pentadbir['jawatan'])) {
                                echo ' (' . htmlspecialchars(strtoupper($pentadbir['jawatan'])) . ')';
                            }
                            ?>
                        </option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option value="" disabled>Tiada pengesah tersedia</option>
                <?php endif; ?>
            </select>
          </div>

          <div style="display: flex; gap: 12px; margin-top: 10px;">
            <button type="submit" name="action_type" value="save_draft" class="btn btn-secondary">
              <i class="fa-solid fa-save"></i> Simpan Draf
            </button>
            <button type="submit" name="action_type" value="submit" class="btn btn-success">
              <i class="fa-solid fa-paper-plane"></i> Hantar untuk Pengesahan
            </button>
            <a href="laporanRPHguru.php" class="btn btn-secondary">Batal</a>
          </div>
        </form>
      </div>
    </main>
  </div>
</body>
</html>

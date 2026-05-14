<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_role('pentadbir');

$success = '';
$error = '';

// 1. Ambil Parameter Filter (Tarikh & Carian)
$search = $_GET['search'] ?? '';
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // Default awal bulan
$end_date = $_GET['end_date'] ?? date('Y-m-d');    // Default hari ini

// 2. Pengendalian Import Fail CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    if (isset($_FILES['attendance_file']) && $_FILES['attendance_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['attendance_file'];
        $handle = fopen($file['tmp_name'], 'r');
        $imported = 0; $skipped = 0;
        
        fgetcsv($handle); // Langkau baris header
        
        while (($data = fgetcsv($handle)) !== FALSE) {
            if (count($data) >= 4) {
                $nama = trim($data[0]);
                $tarikh = trim($data[1]);
                $masa_masuk = trim($data[2]);
                $status = trim($data[3]);
                
                // Guna nama untuk cari ID (Lebih baik guna No IC/ID Staf jika ada)
                $stmt = $pdo->prepare("SELECT id FROM users WHERE nama = ? AND jawatan IN ('guru', 'pentadbir')");
                $stmt->execute([$nama]);
                $user = $stmt->fetch();
                
                if ($user) {
                    try {
                        $stmt = $pdo->prepare("
                            INSERT INTO kehadiran (guru_id, tarikh, masa_masuk, status) 
                            VALUES (?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE masa_masuk = VALUES(masa_masuk), status = VALUES(status)
                        ");
                        $stmt->execute([$user['id'], $tarikh, $masa_masuk, $status]);
                        $imported++;
                    } catch (PDOException $e) { $skipped++; }
                } else { $skipped++; }
            }
        }
        fclose($handle);
        $success = "Proses selesai: $imported berjaya, $skipped gagal/langkau.";
    } else { $error = 'Sila pilih fail CSV yang sah.'; }
}

// 3. Pengambilan Data Statistik (Berdasarkan Filter Tarikh)
$stats = ['Hadir' => 0, 'Lewat' => 0, 'Tidak Hadir' => 0, 'Sakit' => 0, 'Cuti' => 0];
try {
    $stmt = $pdo->prepare("
        SELECT k.status, COUNT(*) as count 
        FROM kehadiran k 
        JOIN users u ON k.guru_id = u.id 
        WHERE k.tarikh BETWEEN ? AND ?
        GROUP BY k.status
    ");
    $stmt->execute([$start_date, $end_date]);
    while ($row = $stmt->fetch()) { $stats[$row['status']] = $row['count']; }
} catch (PDOException $e) { error_log($e->getMessage()); }

// 4. Pengambilan Senarai Kehadiran (Dengan Carian & Filter Tarikh)
$query = "
    SELECT u.nama, u.jawatan, k.tarikh, k.masa_masuk, k.status 
    FROM kehadiran k 
    JOIN users u ON k.guru_id = u.id 
    WHERE k.tarikh BETWEEN :start AND :end
";

if ($search) {
    $query .= " AND u.nama LIKE :search";
}

$query .= " ORDER BY k.tarikh DESC, k.masa_masuk DESC LIMIT 100";

$stmt = $pdo->prepare($query);
$params = ['start' => $start_date, 'end' => $end_date];
if ($search) $params['search'] = "%$search%";
$stmt->execute($params);
$attendance_list = $stmt->fetchAll();
?>
<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ASMS | Laporan Kehadiran Guru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        :root {
            --sidebar-bg: #b08d74; --sidebar-dark: #a08268;
            --accent: #e74c3c; --bg: #f3f4f6; --card: #ffffff;
            --text: #1f2937; --muted: #6b7280;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); display: flex; }
        
        /* Sidebar */
        .sidebar {
            background: linear-gradient(180deg, var(--sidebar-bg), var(--sidebar-dark));
            padding: 16px; position: fixed; width: 280px; height: 100vh;
            display: flex; flex-direction: column; justify-content: space-between; color: #fff; z-index: 10;
        }
        .brand { display: flex; align-items: center; gap: 15px; margin-bottom: 10px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .brand img { width: 45px; }
        .brand-text div:last-child { font-size: 18px; font-weight: 800; }
        .nav-label { font-size: 10px; text-transform: uppercase; letter-spacing: 1.5px; margin: 15px 0 5px 12px; opacity: 0.7; }
        .nav a { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 12px; color: #fff; text-decoration: none; font-size: 14px; transition: .2s; }
        .nav a:hover { background: rgba(255,255,255,0.1); }
        .nav a.active { background: var(--accent); font-weight: 600; }

        /* Main Content */
        .main { flex: 1; margin-left: 280px; padding: 30px; width: calc(100% - 280px); }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        /* Profile Pill */
        .profile-pill { display: flex; align-items: center; gap: 12px; background: white; padding: 6px 15px; border-radius: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .avatar-circle { width: 40px; height: 40px; background-color: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 800; }
        
        /* Stats */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 20px; border-radius: 18px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-left: 5px solid #ddd; }
        .stat-val { font-size: 24px; font-weight: 800; }

        /* Filter Box */
        .filter-card { background: white; padding: 20px; border-radius: 18px; margin-bottom: 20px; display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; gap: 5px; }
        .filter-group label { font-size: 11px; font-weight: 700; color: var(--muted); }
        .input-style { padding: 8px 12px; border-radius: 8px; border: 1px solid #ddd; outline: none; }

        /* Table */
        .content-card { background: white; border-radius: 18px; padding: 24px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; background: #f8fafc; font-size: 12px; color: var(--muted); border-bottom: 2px solid #eee; }
        td { padding: 12px; border-bottom: 1px solid #eee; font-size: 14px; }
        
        .badge { padding: 4px 10px; border-radius: 6px; font-weight: 700; font-size: 11px; }
        .status-hadir { background: #dcfce7; color: #166534; }
        .status-lewat { background: #fef3c7; color: #92400e; }
        .status-tidak { background: #fee2e2; color: #991b1b; }

        .btn { background: var(--sidebar-bg); color: white; border: none; padding: 10px 18px; border-radius: 10px; cursor: pointer; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; font-size: 13px; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 100; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 20px; width: 400px; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="brand">
            <img src="Gambar/logo_sekolah-removebg-preview.png" alt="Logo">
            <img src="Gambar/logo_asms-removebg-preview.png" alt="Logo">
            <div class="brand-text">
                <div>SISTEM</div>
                <div>PENGURUSAN SEKOLAH</div>
            </div>
        </div>
        <nav class="nav">
            <a href="schoolmanagementdashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
            <a href="s_laporanrph.php"><i class="fa-regular fa-file-lines"></i> Laporan RPH</a>
            <a href="s_laporankehadiran.php" class="active"><i class="fa-solid fa-clipboard-check"></i> Laporan Kehadiran</a>
        </nav>
        <div class="logout-section">
            <nav class="nav"><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Keluar</a></nav>
        </div>
    </aside>

    <main class="main">
        <div class="topbar">
            <div style="font-size: 22px; font-weight: 800;">Laporan Kehadiran</div>
            <div class="profile-pill">
                <div class="avatar-circle"><?= strtoupper(substr($_SESSION['nama'], 0, 2)) ?></div>
                <div class="profile-info">
                    <div style="font-weight: 800; font-size: 14px; line-height: 1;"><?= htmlspecialchars($_SESSION['nama']) ?></div>
                    <div style="font-size: 11px; color: #6b7280; font-weight: 500; margin-top: 4px;"><?= ucfirst($_SESSION['jawatan']) ?></div>
                </div>
            </div>
        </div>

        <div class="stats-grid">
            <?php 
            $colors = ['Hadir'=>'#2ecc71', 'Lewat'=>'#f1c40f', 'Tidak Hadir'=>'#e74c3c', 'Sakit'=>'#e67e22', 'Cuti'=>'#3498db'];
            foreach($stats as $label => $val): ?>
              <div class="stat-card" style="border-left-color: <?= $colors[$label] ?? '#ddd' ?>">
                <div style="font-size: 11px; font-weight: 700; color: var(--muted)"><?= strtoupper($label) ?></div>
                <div class="stat-val"><?= $val ?></div>
              </div>
            <?php endforeach; ?>
        </div>

        <form class="filter-card" method="GET">
            <div class="filter-group">
                <label>CARI NAMA</label>
                <input type="text" name="search" class="input-style" placeholder="Nama kakitangan..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="filter-group">
                <label>DARI TARIKH</label>
                <input type="date" name="start_date" class="input-style" value="<?= $start_date ?>">
            </div>
            <div class="filter-group">
                <label>HINGGA TARIKH</label>
                <input type="date" name="end_date" class="input-style" value="<?= $end_date ?>">
            </div>
            <button type="submit" class="btn"><i class="fa-solid fa-filter"></i> Tapis</button>
            <button type="button" class="btn" style="background:#6b7280" onclick="window.location.href='s_laporankehadiran.php'"><i class="fa-solid fa-rotate-left"></i> Reset</button>
        </form>


            <table>
                <thead>
                    <tr><th>Nama</th><th>Jawatan</th><th>Tarikh</th><th>Masa</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($attendance_list as $row): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                        <td style="text-transform:capitalize"><?= $row['jawatan'] ?></td>
                        <td><?= date('d/m/Y', strtotime($row['tarikh'])) ?></td>
                        <td><?= $row['masa_masuk'] ?></td>
                        <td>
                            <?php 
                              $c = ($row['status'] == 'Hadir') ? 'status-hadir' : (($row['status'] == 'Lewat') ? 'status-lewat' : 'status-tidak');
                            ?>
                            <span class="badge <?= $c ?>"><?= $row['status'] ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <div id="importModal" class="modal">
        <div class="modal-content">
            <h3>Import Data Kehadiran</h3>
            <p style="font-size:12px; color:red;">Format: Nama, Tarikh(YYYY-MM-DD), Masa, Status</p>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="import">
                <input type="file" name="attendance_file" accept=".csv" required style="margin:20px 0;">
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn" style="background:#ccc" onclick="document.getElementById('importModal').style.display='none'">Batal</button>
                    <button type="submit" class="btn">Mula Import</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function exportTableToCSV() {
            let csv = "Nama,Jawatan,Tarikh,Masa,Status\n";
            const rows = document.querySelectorAll("table tr");
            
            for (let i = 1; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll("td");
                for (let j = 0; j < cols.length; j++) row.push('"' + cols[j].innerText + '"');
                csv += row.join(",") + "\n";
            }

            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement("a");
            link.href = URL.createObjectURL(blob);
            link.download = "Laporan_ASMS_<?= date('Ymd') ?>.csv";
            link.click();
        }

        window.onclick = function(event) { 
            if (event.target == document.getElementById('importModal')) { 
                document.getElementById('importModal').style.display = "none"; 
            } 
        }
    </script>

</body>
</html>
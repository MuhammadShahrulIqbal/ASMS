<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

// Pastikan hanya admin dan pentadbir boleh akses
require_any_role(['admin', 'pentadbir']);

// Ambil data sebenar dari pangkalan data
try {
    // 1. Ambil jumlah guru (Gunakan fetchColumn untuk terus dapat angka)
    $teachersCount = $pdo->query("SELECT COUNT(*) FROM users WHERE jawatan = 'guru'")->fetchColumn();
    
    // 2. Ambil jumlah pentadbir
    $adminsCount = $pdo->query("SELECT COUNT(*) FROM users WHERE jawatan = 'pentadbir'")->fetchColumn();
    
    // 3. Ambil data ACARA dari pangkalan data (PENTING: untuk kalendar & list)
    $stmt = $pdo->query("SELECT * FROM acara ORDER BY tarikh_mula ASC LIMIT 10");
    $events_data = $stmt->fetchAll();
    
    $events = [];
    foreach ($events_data as $event) {
        $events[] = [
            "title" => $event['tajuk'],
            "detail" => date('d M Y', strtotime($event['tarikh_mula'])) . ' | ' . $event['lokasi'],
            "start" => $event['tarikh_mula'],  // Indeks wajib untuk kalendar
            "end" => $event['tarikh_akhir']    // Indeks wajib untuk kalendar
        ];
    }
    
} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $teachersCount = 0;
    $adminsCount = 0;
    $events = [];
}

// ====== Konfigurasi Kalendar ======
$month = isset($_GET['month']) ? max(1, min(12, (int)$_GET['month'])) : (int)date('n'); 
$year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$monthNamesMs = [1=>"Januari","Februari","Mac","April","Mei","Jun","Julai","Ogos","September","Oktober","November","Disember"];

function firstWeekdayOfMonth(int $month, int $year): int { 
    return (int)date('w', strtotime("$year-$month-01")); 
}

function daysInMonthMs(int $month, int $year): int { 
    return (int)date('t', strtotime("$year-$month-01")); 
}

// Fungsi untuk memproses titik biru (dot) pada kalendar berdasarkan tarikh acara
function eventDaysForMonth(array $events, int $month, int $year): array {
    $bucket = [];
    foreach ($events as $e) {
        if (empty($e['start']) || empty($e['end'])) continue;

        try {
            $start = new DateTime($e['start']);
            $end   = new DateTime($e['end']);
            
            $start->setTime(0,0);
            $end->setTime(0,0);
            $end->modify('+1 day'); // Supaya tarikh akhir termasuk dalam pusingan

            $period = new DatePeriod($start, new DateInterval('P1D'), $end);
            foreach ($period as $d) {
                if ((int)$d->format('n') === $month && (int)$d->format('Y') === $year) {
                    $bucket[(int)$d->format('j')] = true;
                }
            }
        } catch (Exception $ex) {
            continue;
        }
    }
    return $bucket;
}

$eventDays = eventDaysForMonth($events, $month, $year);
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ASMS | Dashboard Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
    .brand { display: flex; gap: 15px; align-items: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
    .brand-badge img { width: 45px; height: auto; object-fit: contain; }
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
    .profile{ display:flex; gap:10px; align-items:center; background:var(--card); padding:8px 12px; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,.06) }
    .avatar{ width:40px; height:40px; border-radius:50%; background:var(--accent); display:grid; place-items:center; color:#fff; font-weight: 700; }
    
    /* Pastikan grid utama dibahagi kepada dua kolum (2:1) */
    .grid { 
        display: grid; 
        gap: 20px; 
        grid-template-columns: 2fr 1fr; /* Kiri lebar, Kanan sempit */
        align-items: start;
    }

    /* Bahagian kiri: Memanjang ke bawah */
    .left-column {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    /* Bahagian kanan: Melekat (sticky) jika skrin panjang */
    .right-column {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    /* Table styling fixes */
    .table-container table { width: 100%; border-collapse: collapse; }
    .table-container th { text-align: left; padding: 12px; border-bottom: 2px solid #eee; font-size: 13px; }
    .table-container td { padding: 12px; border-bottom: 1px solid #eee; font-size: 13px; }
    
    .badge { padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; }
    .badge-warning { background: #fef3c7; color: #92400e; }
    .badge-success { background: #dcfce7; color: #166534; }
    .badge-danger { background: #fee2e2; color: #991b1b; }
    @media(min-width:1200px){ .grid{grid-template-columns:2fr 1fr} }

    .kpi-grid{ display:grid; gap:16px; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
    .card{ background:var(--card); border-radius:18px; padding:18px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border:1px solid rgba(0,0,0,.05); }
    .kpi { display: flex; align-items: center; justify-content: space-between; }
    .kpi .value{ font-size:30px; font-weight:800; margin-top:2px }
    .kpi-icon { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; }

    .action-bar { display: flex; gap: 12px; margin-bottom: 20px; }
    .btn-action { 
        padding: 10px 18px; border-radius: 12px; border: none; cursor: pointer; 
        font-weight: 600; font-size: 13px; display: flex; align-items: center; gap: 8px; transition: 0.2s;
    }
    .btn-primary { background: var(--sidebar); color: white; }
    .btn-secondary { background: white; border: 1px solid #ddd; color: var(--text); }

    .calendar .head{ display:grid; grid-template-columns:repeat(7,1fr); gap:6px; text-align:center; color:var(--muted); font-size:12px; font-weight:600 }
    .calendar .grid{ display:grid; grid-template-columns:repeat(7,1fr); gap:6px; margin-top:6px }
    .calendar .cell{ aspect-ratio:1/1; background:#f9fafb; border-radius:10px; display:grid; place-items:center; position:relative; font-size: 13px; }
    .calendar .dot{ position:absolute; bottom:6px; left:50%; transform:translateX(-50%); width:5px; height:5px; border-radius:50%; background:var(--info) }
    
    .review-list { display: flex; flex-direction: column; gap: 12px; margin-top: 15px; }
    .review-item { 
        display: flex; justify-content: space-between; align-items: center; 
        padding: 12px; border-radius: 12px; background: #f8fafc; border-left: 4px solid var(--accent);
    }

    .events { display:flex; flex-direction:column; gap:10px; margin-top: 15px; }
    .event-item { display:flex; justify-content:space-between; align-items:center; border:1px solid #e5e7eb; border-radius:14px; padding:12px }
    .heading{ font-size:24px; font-weight:800 }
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
          <a href="admindashboard.php" class="active"><i class="fa-solid fa-house"></i> Dashboard</a>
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
        <div class="heading">Selamat Datang, <span style="color:var(--accent)"><?php echo $_SESSION['nama']; ?></span></div>
        <div class="profile">
            <div class="avatar"><?php echo strtoupper(substr($_SESSION['nama'], 0, 2)); ?></div>
            <div>
                <div style="font-weight:700; font-size:14px;"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
                <div style="color:var(--muted); font-size:12px"><?php echo ucfirst($_SESSION['jawatan']); ?></div>
            </div>
        </div>
    </div>

    <div class="grid">
        <div class="left-column">
            
            <div class="kpi-grid">
                <div class="card kpi">
                    <div>
                        <div style="color:var(--muted); font-size:12px; font-weight:600;">JUMLAH GURU</div>
                        <div class="value"><?php echo number_format($teachersCount); ?></div>
                    </div>
                    <div class="kpi-icon" style="background: #e0f2fe; color: #0369a1;"><i class="fa-solid fa-chalkboard-user"></i></div>
                </div>
                <div class="card kpi">
                    <div>
                        <div style="color:var(--muted); font-size:12px; font-weight:600;">PENTADBIR</div>
                        <div class="value"><?php echo number_format($adminsCount); ?></div>
                    </div>
                    <div class="kpi-icon" style="background: #fef2f2; color: #991b1b;"><i class="fa-solid fa-user-shield"></i></div>
                </div>
            </div>

            <!-- Calendar Section -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h2 style="margin:0; font-size: 16px;">Kalendar Aktiviti</h2>
                    <a href="urustakwim.php" class="btn btn-secondary" style="font-size: 11px; padding: 5px 10px; text-decoration:none;">
                        <i class="fa-solid fa-calendar-plus"></i> Urus Takwim
                    </a>
                </div>
                <div class="calendar">
                    <div class="head">
                        <div>A</div><div>I</div><div>S</div><div>R</div><div>K</div><div>J</div><div>S</div>
                    </div>
                    <div class="grid" style="grid-template-columns: repeat(7, 1fr); margin-top: 10px; gap: 5px;">
                        <?php
                            $leading = firstWeekdayOfMonth($month, $year);
                            $days = daysInMonthMs($month, $year);
                            for ($i=0; $i<$leading; $i++) echo '<div></div>';
                            for ($d=1; $d<=$days; $d++) {
                                $dot = isset($eventDays[$d]) ? '<span class="dot"></span>' : '';
                                echo '<div class="cell">'.$d.$dot.'</div>';
                            }
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="right-column">
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                    <strong style="font-size:14px;"><i class="fa-regular fa-calendar"></i> Takwim</strong>
                    <span style="font-size:12px; color:var(--muted);"><?php echo $monthNamesMs[$month]." ".$year; ?></span>
                </div>
                <div class="calendar">
                    <div class="head">
                        <div>A</div><div>I</div><div>S</div><div>R</div><div>K</div><div>J</div><div>S</div>
                    </div>
                    <div class="grid" style="grid-template-columns: repeat(7, 1fr); margin-top: 10px; gap: 5px;">
                        <?php
                            $leading = firstWeekdayOfMonth($month, $year);
                            $days = daysInMonthMs($month, $year);
                            for ($i=0; $i<$leading; $i++) echo '<div></div>';
                            for ($d=1; $d<=$days; $d++) {
                                $dot = isset($eventDays[$d]) ? '<span class="dot"></span>' : '';
                                echo '<div class="cell">'.$d.$dot.'</div>';
                            }
                        ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <strong style="font-size:14px;">Acara Akan Datang</strong>
                <div class="events">
                    <?php if (empty($events)): ?>
                        <div style="font-size: 12px; color: var(--muted); padding: 10px 0;">Tiada acara dijadualkan.</div>
                    <?php endif; ?>
                    <?php foreach ($events as $ev): ?>
                    <div class="event-item">
                        <div style="flex:1">
                            <div style="font-weight:700; font-size:13px;"><?php echo htmlspecialchars($ev['title']); ?></div>
                            <div style="color:var(--muted); font-size:11px;"><?php echo htmlspecialchars($ev['detail']); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_role('guru');

// Get real data from database
try {
    // Get counts (KPI Utama)
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE jawatan = 'guru'");
    $teachersCount = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE jawatan = 'pentadbir'");
    $adminsCount = $stmt->fetch()['count'];
    
    // Get user's reports count
    $stmt = $pdo->prepare("SELECT jenis_laporan, COUNT(*) as count FROM laporan WHERE pengguna_id = ? GROUP BY jenis_laporan");
    $stmt->execute([$_SESSION['user_id']]);
    $reports_data = $stmt->fetchAll();
    
    $reports = [];
    foreach ($reports_data as $row) {
        $reports[] = [
            "name" => $row['jenis_laporan'] === 'RPH' ? 'RPH Report' : 'Attendance Report',
            "value" => (int)$row['count']
        ];
    }
    
    // AMBIL SENARAI RPH GURU TERMASUK ULASAN PENTADBIR
    $stmt = $pdo->prepare("SELECT r.*, u.nama as guru_nama, p.nama as pengesah_nama, r.tarikh_pengesahan, r.sebab_penolakan
        FROM rph r 
        JOIN users u ON r.guru_id = u.id 
        LEFT JOIN users p ON r.pengesah_id = p.id
        WHERE r.guru_id = ? AND YEAR(r.tarikh) = 2026
        ORDER BY r.tarikh DESC LIMIT 10");
    $stmt->execute([$_SESSION['user_id']]);
    $user_rph_list = $stmt->fetchAll();

    // Get events from database for calendar
    $stmt = $pdo->query("SELECT * FROM acara ORDER BY tarikh_mula ASC LIMIT 10");
    $events_data = $stmt->fetchAll();
    
    $events = [];
    foreach ($events_data as $event) {
        $events[] = [
            "title" => $event['tajuk'],
            "detail" => date('d M Y', strtotime($event['tarikh_mula'])) . ' | ' . $event['lokasi'],
            "start" => $event['tarikh_mula'],
            "end" => $event['tarikh_akhir']
        ];
    }
    
    // Get user profile data for avatar
    $stmt = $pdo->prepare("SELECT up.* FROM user_profiles up WHERE up.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_profile = $stmt->fetch();
    
} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $teachersCount = 0;
    $adminsCount = 0;
    $user_rph_list = [];
    $events = [];
    $user_profile = null;
}

// ====== Calendar config ======
$month = isset($_GET['month']) ? max(1, min(12, (int)$_GET['month'])) : (int)date('n'); 
$year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$monthNamesMs = [1=>"Januari","Februari","Mac","April","Mei","Jun","Julai","Ogos","September","Oktober","November","Disember"];

function firstWeekdayOfMonth(int $month, int $year): int { return (int)date('w', strtotime("$year-$month-01")); }
function daysInMonthMs(int $month, int $year): int { return (int)date('t', strtotime("$year-$month-01")); }
function eventDaysForMonth(array $events, int $month, int $year): array {
    $bucket = [];
    foreach ($events as $e) {
        $start = new DateTime($e['start']);
        $end   = new DateTime($e['end']);
        $end->setTime(0,0)->modify('+1 day');
        $period = new DatePeriod($start, new DateInterval('P1D'), $end);
        foreach ($period as $d) {
            if ((int)$d->format('n') === $month && (int)$d->format('Y') === $year) {
                $bucket[(int)$d->format('j')] = true;
            }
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
  <title>ASMS | Dashboard Guru</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    :root {
      --sidebar: #b79a82; --sidebar-dark: #a08268;
      --accent: #e74c3c; --bg: #f3f4f6; --card: #ffffff;
      --text: #1f2937; --muted: #6b7280; 
    }
    *{box-sizing:border-box}
    body{ margin:0; font-family:Inter,system-ui,sans-serif; background:var(--bg); color:var(--text); }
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
    .brand { display: flex; gap: 12px; align-items: center; margin-bottom: 24px; }
    .brand-badge img { width: 60px; height: auto; display: block; }
    .nav{ display:flex; flex-direction:column; gap:5px }
    .nav a{ display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:12px; color:#fff; text-decoration:none; transition:.2s; opacity:.95; }
    .nav a:hover{ background:#00000019 }
    .nav a.active{ background:var(--accent); }

    .main{ grid-column:2 / 3; padding:24px; max-width: 1300px; margin-left:auto; margin-right:auto; }
    .topbar{ display:flex; justify-content:space-between; align-items:center; margin-bottom:20px }
    .profile{ display:flex; gap:10px; align-items:center; background:var(--card); padding:8px 12px; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,.06) }
    .avatar{ width:40px; height:40px; border-radius:50%; background:var(--accent); display:grid; place-items:center; color:#fff; font-weight: 700; overflow:hidden; }
    
    .grid{ display:grid; gap:20px }
    @media(min-width:1200px){ .grid{grid-template-columns:2fr 1fr} }

    .card{ background:var(--card); border-radius:18px; padding:18px; box-shadow: 1px 2px rgba(0,0,0,.06); border:1px solid rgba(0,0,0,.05) }
    .kpi-grid{ display:grid; gap:16px; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
    .kpi .label{ font-weight:600; color:var(--muted); font-size: 13px; }
    .kpi .value{ font-size:30px; font-weight:800; margin-top:2px }

    table { width:100%; border-collapse: collapse; margin-top: 10px; }
    th { text-align:left; padding:12px; background:#f8fafc; border-bottom:2px solid #eee; font-size:12px; color:var(--muted); text-transform: uppercase; }
    td { padding:12px; border-bottom:1px solid #f1f5f9; font-size:14px; }
    
    .badge { padding:4px 8px; border-radius:6px; font-size:11px; font-weight:700; }
    .badge-success { background:#dcfce7; color:#166534; }
    .badge-danger { background:#fee2e2; color:#991b1b; }
    .badge-warning { background:#fef3c7; color:#92400e; }

    .calendar .head{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;text-align:center;color:var(--muted);font-size:12px;font-weight:600}
    .calendar .grid{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;margin-top:6px}
    .calendar .cell{aspect-ratio:1/1;background:#f9fafb;border-radius:10px;display:grid;place-items:center;position:relative}
    .calendar .dot{position:absolute;bottom:6px;left:50%;transform:translateX(-50%);width:6px;height:6px;border-radius:50%;background:#06b6d4}

    .event-item{display:flex;justify-content:space-between;gap:8px;border:1px solid #e5e7eb;border-radius:14px;padding:12px;margin-bottom:10px}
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
        
        <nav class="nav">
          <a href="teacherdashboard.php" class="active"><i class="fa-solid fa-chart-simple"></i> Dashboard</a>
          <a href="urusbiodataguru.php"><i class="fa-solid fa-id-card"></i> Urus Biodata</a>
          <a href="laporanRPHguru.php"><i class="fa-regular fa-file-lines"></i> Laporan RPH</a>
        </nav>
      </div>
      <div class="nav" style="margin-bottom: 20px;">
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Keluar</a>
      </div>
    </aside>

    <main class="main">
      <div class="topbar">
        <div class="heading" style="font-size:24px;font-weight:800;">Selamat Datang, <span style="color:var(--accent)"><?php echo htmlspecialchars($_SESSION['nama']); ?></span></div>
        <div class="profile">
          <div class="avatar">
            <?php if ($user_profile && !empty($user_profile['gambar_path'])): ?>
                <img src="<?php echo htmlspecialchars($user_profile['gambar_path']); ?>" alt="Profile" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
                <?php echo strtoupper(substr($_SESSION['nama'], 0, 2)); ?>
            <?php endif; ?>
          </div>
          <div>
            <div style="font-weight:700"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
            <div style="color:var(--muted);font-size:12px"><?php echo ucfirst($_SESSION['jawatan']); ?></div>
          </div>
        </div>
      </div>

      <div class="grid">
        <section>
          <div class="card">
            <div style="font-size:18px;font-weight:800;margin-bottom:15px;text-align:center;">Maklumat Semasa RPH Sesi 2026</div>
            <div class="kpi-grid">
              <div class="card kpi" style="text-align:center;">
                <div class="label">Disahkan</div>
                <div class="value" style="color:#166534">
                    <?php 
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM rph WHERE guru_id = ? AND status = 'Disahkan'");
                    $stmt->execute([$_SESSION['user_id']]);
                    echo $stmt->fetchColumn();
                    ?>
                </div>
              </div>
              <div class="card kpi" style="text-align:center;">
                <div class="label">Menunggu</div>
                <div class="value" style="color:#92400e">
                    <?php 
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM rph WHERE guru_id = ? AND status IN ('Draf', 'Menunggu')");
                    $stmt->execute([$_SESSION['user_id']]);
                    echo $stmt->fetchColumn();
                    ?>
                </div>
              </div>
              <div class="card kpi" style="text-align:center;">
                <div class="label">Ditolak</div>
                <div class="value" style="color:#991b1b">
                    <?php 
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM rph WHERE guru_id = ? AND status = 'Ditolak'");
                    $stmt->execute([$_SESSION['user_id']]);
                    echo $stmt->fetchColumn();
                    ?>
                </div>
              </div>
            </div>
          </div>

          <div class="card" style="margin-top:20px">
            <div style="font-size:18px;font-weight:800;margin-bottom:15px;">Rekod RPH Terkini & Maklum Balas</div>
            <table>
                <thead>
                    <tr>
                        <th>Tarikh</th>
                        <th>Subjek</th>
                        <th>Status</th>
                        <th>Sebab Penolakan (Jika Ada)</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($user_rph_list as $rph): ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($rph['tarikh'])); ?></td>
                        <td><?php echo htmlspecialchars($rph['subjek']); ?></td>
                        <td>
                            <span class="badge <?php 
                                echo $rph['status'] == 'Disahkan' ? 'badge-success' : ($rph['status'] == 'Ditolak' ? 'badge-danger' : 'badge-warning'); 
                            ?>">
                                <?php echo $rph['status']; ?>
                            </span>
                        </td>
                        <td style="color:#ef4444; font-size:13px; font-style:italic;">
                            <?php echo ($rph['status'] == 'Ditolak' && !empty($rph['sebab_penolakan'])) ? htmlspecialchars($rph['sebab_penolakan']) : '-'; ?>
                        </td>
                        <td>
                            <?php if ($rph['status'] == 'Ditolak'): ?>
                                <a href="edit_rph.php?id=<?php echo $rph['id']; ?>" class="badge badge-danger" style="text-decoration:none;">
                                    <i class="fa-solid fa-pen-to-square"></i> Betulkan
                                </a>
                            <?php else: ?>
                                <span style="color:var(--muted); font-size:11px;">Tiada</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($user_rph_list)): ?>
                        <tr><td colspan="5" style="text-align:center;">Tiada rekod RPH dijumpai.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
          </div>
        </section>

        <aside>
          <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <strong><i class="fa-regular fa-calendar"></i> Takwim Sekolah</strong>
                <span style="font-size:12px;color:var(--muted)"><?php echo $monthNamesMs[$month]." ".$year; ?></span>
            </div>
            <div class="calendar">
              <div class="head"><div>Su</div><div>Mo</div><div>Tu</div><div>We</div><div>Th</div><div>Fr</div><div>Sa</div></div>
              <div class="grid">
                <?php
                  $leading = firstWeekdayOfMonth($month, $year);
                  $days = daysInMonthMs($month, $year);
                  for ($i=0; $i<$leading; $i++) echo '<div></div>';
                  for ($d=1; $d<=$days; $d++) {
                    $dot = isset($eventDays[$d]) ? '<span class="dot"></span>' : '';
                    echo '<div class="cell"><div>'.$d.'</div>'.$dot.'</div>';
                  }
                ?>
              </div>
            </div>
          </div>

          <div class="card" style="margin-top:16px">
            <strong style="font-size:14px;display:block;margin-bottom:10px;">Acara Akan Datang</strong>
            <div class="events">
              <?php foreach ($events as $ev): ?>
                <div class="event-item">
                  <div>
                    <div style="font-weight:700;font-size:13px;"><?php echo htmlspecialchars($ev['title']); ?></div>
                    <div style="color:var(--muted);font-size:11px;"><?php echo htmlspecialchars($ev['detail']); ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </aside>
      </div>
    </main>
  </div>
</body>
</html>
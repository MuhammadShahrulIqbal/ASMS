<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';
require_role('pentadbir');

try {
    // Ambil statistik RPH 
    $stmt = $pdo->query("SELECT COUNT(*) FROM rph WHERE status = 'Menunggu' AND YEAR(tarikh) = 2026");
    $perluDisahkan = $stmt->fetchColumn() ?: 0; 
    $stmt = $pdo->query("SELECT COUNT(*) FROM rph WHERE status = 'Disahkan' AND YEAR(tarikh) = 2026");
    $sudahDisahkan = $stmt->fetchColumn() ?: 0; 

    // Ambil data acara takwin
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
} catch (PDOException $e) {
    error_log($e->getMessage());
    $perluDisahkan = 0; $sudahDisahkan = 0; $events = [];
}

$month = isset($_GET['month']) ? max(1, min(12, (int)$_GET['month'])) : (int)date('n'); 
$year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$monthNamesMs = [1=>"Januari","Februari","Mac","April","Mei","Jun","Julai","Ogos","September","Oktober","November","Disember"];

function firstWeekdayOfMonth($m, $y) { return (int)date('w', strtotime("$y-$m-01")); }
function daysInMonthMs($m, $y) { return (int)date('t', strtotime("$y-$m-01")); }
function eventDaysForMonth($evs, $m, $y) {
    $bucket = [];
    foreach ($evs as $e) {
        $start = new DateTime($e['start']); $end = new DateTime($e['end']);
        $end->modify('+1 day');
        $period = new DatePeriod($start, new DateInterval('P1D'), $end);
        foreach ($period as $d) {
            if ((int)$d->format('n') === $m && (int)$d->format('Y') === $y) { $bucket[(int)$d->format('j')] = true; }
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
    <title>ASMS | Dashboard Pentadbir</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        :root { --sidebar-bg: #b08d74; --accent: #ef4444; --bg: #f3f4f6; --card: #ffffff; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Inter', sans-serif; background: var(--bg); display: flex; }
        
        /* SIDEBAR KEKAL ASAL */
        .sidebar { background: var(--sidebar-bg); width: 280px; height: 100vh; padding: 25px 20px; color: white; position: fixed; left: 0; top: 0; display: flex; flex-direction: column; z-index: 100; }
        .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 30px; }
        .brand img { width: 45px; }
        .brand-text div:last-child { font-size: 18px; font-weight: 800; }
        .nav { display: flex; flex-direction: column; gap: 5px; flex-grow: 1; }
        .nav a { display: flex; align-items: center; gap: 15px; padding: 12px 15px; border-radius: 15px; color: white; text-decoration: none; font-size: 14px; font-weight: 600; transition: 0.2s; }
        .nav a.active { background: var(--accent); }
        .nav a:hover:not(.active) { background: rgba(0,0,0,0.1); }
        .logout-section { border-top: 1px solid rgba(255,255,255,0.1); padding-top: 15px; }

        /* MAIN CONTENT */
        .main { flex: 1; margin-left: 280px; padding: 30px; width: calc(100% - 280px); }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        /* PROFILE PILL KEKAL ASAL */
        .profile-pill { display: flex; align-items: center; gap: 12px; background: white; padding: 6px 15px; border-radius: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .avatar-circle { width: 40px; height: 40px; background-color: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 800; }

        /* LAYOUT DASHBOARD */
        .dashboard-grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 20px; align-items: start; }
        .card { background: white; border-radius: 20px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
        
        .kpi-grid { display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-top: 15px; }
        .kpi-card { background: #f9fafb; padding: 20px; border-radius: 15px; text-align: left; border: 1px solid #f1f5f9; }
        .kpi-card .val { font-size: 30px; font-weight: 800; display: block; margin-top: 5px; }
        .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,0.08); }
        
        .calendar .head { display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; font-size: 11px; font-weight: 700; color: #6b7280; }
        .calendar .grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; margin-top: 8px; }
        .calendar .cell { aspect-ratio: 1/1; background: #f8fafc; border-radius: 8px; display: grid; place-items: center; font-size: 12px; font-weight: 600; position: relative; }
        .calendar .dot { position: absolute; bottom: 3px; width: 4px; height: 4px; background: #06b6d4; border-radius: 50%; }
        
        .event-item { background: #f8fafc; border-radius: 12px; padding: 12px; border: 1px solid #edf2f7; margin-top: 10px; }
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
            <a href="schoolmanagementdashboard.php" class="active"><i class="fa-solid fa-house"></i> Dashboard</a>
            <a href="s_laporanrph.php"><i class="fa-regular fa-file-lines"></i> Laporan RPH</a>
            <a href="s_laporankehadiran.php"><i class="fa-solid fa-clipboard-check"></i> Laporan Kehadiran</a>
        </nav>
        <div class="logout-section">
            <nav class="nav"><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Keluar</a></nav>
        </div>
    </aside>

    <main class="main">
        <div class="topbar">
            <div style="font-size: 22px; font-weight: 800;">Selamat Datang, <span style="color:var(--accent)"><?= htmlspecialchars($_SESSION['nama']) ?></span></div>
            <div class="profile-pill">
                <div class="avatar-circle"><?= strtoupper(substr($_SESSION['nama'], 0, 2)) ?></div>
                <div class="profile-info">
                    <div style="font-weight: 800; font-size: 14px; line-height: 1;"><?= htmlspecialchars($_SESSION['nama']) ?></div>
                    <div style="font-size: 11px; color: #6b7280; font-weight: 500; margin-top: 4px;">Pentadbir Sekolah</div>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="left-content">
                <div class="card">
                    <div style="font-size:18px; font-weight:800; margin-bottom:15px; text-align: center;">Maklumat Pengesahan Rekod RPH</div>
                    <div class="kpi-grid">
                        <a href="s_laporanrph.php?status=Menunggu" style="text-decoration: none;">
                            <div class="kpi-card" style="cursor: pointer; transition: transform 0.2s;">
                                <div style="font-weight: 600; color: #6b7280; font-size: 13px;">PERLU DISAHKAN</div>
                                <span class="val"><?= $perluDisahkan ?></span>
                            </div>
                        </a>
                        <a href="s_laporanrph.php?status=Disahkan" style="text-decoration: none;">
                            <div class="kpi-card" style="cursor: pointer; transition: transform 0.2s;">
                                <div style="font-weight: 600; color: #6b7280; font-size: 13px;">SUDAH DISAHKAN</div>
                                <span class="val"><?= $sudahDisahkan ?></span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <div class="right-content">
                <div class="card">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                        <strong style="font-size:13px;"><i class="fa-regular fa-calendar"></i> Takwin</strong>
                        <span style="font-size:11px; color:#6b7280;"><?= $monthNamesMs[$month]." ".$year ?></span>
                    </div>
                    <div class="calendar">
                        <div class="head"><div>A</div><div>I</div><div>S</div><div>R</div><div>K</div><div>J</div><div>S</div></div>
                        <div class="grid">
                            <?php
                            $lead = firstWeekdayOfMonth($month, $year); $days = daysInMonthMs($month, $year);
                            for($i=0; $i<$lead; $i++) echo '<div></div>';
                            for($d=1; $d<=$days; $d++) {
                                $dot = isset($eventDays[$d]) ? '<div class="dot"></div>' : '';
                                echo '<div class="cell">'.$d.$dot.'</div>';
                            }
                            ?>
                        </div>
                    </div>
                </div>

                <div class="card" style="margin-top: 15px;">
                    <strong style="font-size:13px;">Acara Akan Datang</strong>
                    <div class="event-list">
                        <?php foreach($events as $ev): ?>
                            <div class="event-item">
                                <div style="font-weight:700; font-size:12px;"><?= htmlspecialchars($ev['title']) ?></div>
                                <div style="color:#6b7280; font-size:11px;"><?= htmlspecialchars($ev['detail']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';
require_role('pentadbir');

// Get statistics for RPH verification
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM rph WHERE status = 'Menunggu' AND YEAR(tarikh) = 2026");
    $perluDisahkan = $stmt->fetchColumn() ?: 0; 
    $stmt = $pdo->query("SELECT COUNT(*) FROM rph WHERE status = 'Disahkan' AND YEAR(tarikh) = 2026");
    $sudahDisahkan = $stmt->fetchColumn() ?: 0; 
} catch (PDOException $e) {
    error_log($e->getMessage());
    $perluDisahkan = 0; $sudahDisahkan = 0;
}

// Get status filter from URL
$status_filter = $_GET['status'] ?? '';

// Ambil senarai RPH dari database untuk sesi 2025
try {
    if ($status_filter === 'Menunggu') {
        $stmt = $pdo->prepare("
            SELECT r.*, u.nama as guru_nama, p.nama as pengesah_nama, r.tarikh_pengesahan
            FROM rph r 
            JOIN users u ON r.guru_id = u.id 
            LEFT JOIN users p ON r.pengesah_id = p.id
            WHERE r.status = 'Menunggu' AND YEAR(r.tarikh) = 2026
            ORDER BY r.tarikh DESC
        ");
        $stmt->execute([]);
    } elseif ($status_filter === 'Disahkan') {
        $stmt = $pdo->prepare("
            SELECT r.*, u.nama as guru_nama, p.nama as pengesah_nama, r.tarikh_pengesahan
            FROM rph r 
            JOIN users u ON r.guru_id = u.id 
            LEFT JOIN users p ON r.pengesah_id = p.id
            WHERE r.status = 'Disahkan' AND YEAR(r.tarikh) = 2026
            ORDER BY r.tarikh DESC
        ");
        $stmt->execute([]);
    } else {
        $stmt = $pdo->prepare("
            SELECT r.*, u.nama as guru_nama, p.nama as pengesah_nama, r.tarikh_pengesahan
            FROM rph r 
            JOIN users u ON r.guru_id = u.id 
            LEFT JOIN users p ON r.pengesah_id = p.id
            WHERE r.pengesah_id = ? AND YEAR(r.tarikh) = 2026
            ORDER BY r.tarikh DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
    }
    $rph_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $rph_list = [];
}
?>
<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>ASMS | Laporan RPH</title>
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

        /* TABLE STYLES */
        .card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { text-align: left; padding: 15px; background: #f8fafc; border-bottom: 2px solid #eee; font-size: 13px; color: #64748b; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .badge { padding: 5px 12px; border-radius: 8px; font-weight: 700; font-size: 11px; }
        .badge-waiting { background: #fef3c7; color: #92400e; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fee2e2; color: #991b1b; }

        /* MODAL STYLES */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 5% auto; padding: 30px; border-radius: 20px; width: 50%; box-shadow: 0 10px 25px rgba(0,0,0,0.2); position: relative; }
        .close { position: absolute; right: 20px; top: 20px; font-size: 24px; cursor: pointer; color: #64748b; }
        .modal-footer { margin-top: 25px; padding-top: 20px; border-top: 1px solid #eee; display: flex; gap: 10px; justify-content: flex-end; }
        
        .btn-view { background: #f1f5f9; border: none; padding: 8px 15px; border-radius: 10px; cursor: pointer; font-weight: 600; color: #475569; }
        .btn-approve { background: #10b981; color: white; border: none; padding: 12px 25px; border-radius: 12px; cursor: pointer; font-weight: 700; }
        .btn-reject { background: #ef4444; color: white; border: none; padding: 12px 25px; border-radius: 12px; cursor: pointer; font-weight: 700; }
        .kpi-card { cursor: pointer; transition: transform 0.2s; background: #f9fafb; padding: 20px; border-radius: 15px; text-align: left; border: 1px solid #f1f5f9; }
        .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,0.08); }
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
            <a href="s_laporanrph.php" class="active"><i class="fa-regular fa-file-lines"></i> Laporan RPH</a>
            <a href="s_laporankehadiran.php"><i class="fa-solid fa-clipboard-check"></i> Laporan Kehadiran</a>
        </nav>
        <div class="logout-section">
            <nav class="nav"><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Keluar</a></nav>
        </div>
    </aside>

    <main class="main">
        <div class="topbar">
            <div style="font-size: 22px; font-weight: 800;">Laporan RPH Guru</div>
            <div class="profile-pill">
                <div class="avatar-circle"><?= strtoupper(substr($_SESSION['nama'], 0, 2)) ?></div>
                <div class="profile-info">
                    <div style="font-weight: 800; font-size: 14px; line-height: 1;"><?= htmlspecialchars($_SESSION['nama']) ?></div>
                    <div style="font-size: 11px; color: #6b7280; font-weight: 500; margin-top: 4px;">Pentadbir Sekolah</div>
                </div>
            </div>
        </div>

        <!-- RPH Statistics Section -->
        <div class="card" style="margin-bottom: 20px;">
            <div style="font-size:18px; font-weight:800; margin-bottom:15px; text-align: center;">Maklumat Pengesahan Rekod RPH</div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
                <a href="?status=Menunggu" style="text-decoration: none;">
                    <div class="kpi-card" style="cursor: pointer; transition: transform 0.2s; background: #f9fafb; padding: 20px; border-radius: 15px; text-align: left; border: 1px solid #f1f5f9;">
                        <div style="font-weight: 600; color: #6b7280; font-size: 13px;">PERLU DISAHKAN</div>
                        <span style="font-size: 30px; font-weight: 800; display: block; margin-top: 5px;"><?= $perluDisahkan ?></span>
                    </div>
                </a>
                <a href="?status=Disahkan" style="text-decoration: none;">
                    <div class="kpi-card" style="cursor: pointer; transition: transform 0.2s; background: #f9fafb; padding: 20px; border-radius: 15px; text-align: left; border: 1px solid #f1f5f9;">
                        <div style="font-weight: 600; color: #6b7280; font-size: 13px;">SUDAH DISAHKAN</div>
                        <span style="font-size: 30px; font-weight: 800; display: block; margin-top: 5px;"><?= $sudahDisahkan ?></span>
                    </div>
                </a>
            </div>
        </div>

        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Tarikh</th>
                        <th>Guru</th>
                        <th>Subjek</th>
                        <th>Status</th>
                        <th>Pengesah</th>
                        <th>Tarikh Pengesahan</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rph_list as $row): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($row['tarikh'])) ?></td>
                        <td><strong><?= htmlspecialchars($row['guru_nama']) ?></strong></td>
                        <td><?= htmlspecialchars($row['subjek']) ?></td>
                        <td>
                            <span class="badge <?= $row['status'] == 'Disahkan' ? 'badge-success' : ($row['status'] == 'Ditolak' ? 'badge-danger' : 'badge-waiting') ?>">
                                <?= $row['status'] ?>
                            </span>
                        </td>
                        <td>
                            <?= !empty($row['pengesah_nama']) ? htmlspecialchars($row['pengesah_nama']) : '<span style="color: #6b7280;">-</span>' ?>
                        </td>
                        <td>
                            <?= !empty($row['tarikh_pengesahan']) ? date('d/m/Y H:i', strtotime($row['tarikh_pengesahan'])) : '<span style="color: #6b7280;">-</span>' ?>
                        </td>
                        <td>
                            <button class="btn-view" onclick='openViewModal(<?= json_encode($row) ?>)'>
                                <i class="fa-solid fa-magnifying-glass"></i> Semak
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <div id="viewModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('viewModal')">&times;</span>
            <h2 id="m_subjek" style="margin-top:0;"></h2>
            <p style="color:#64748b; font-size:14px;">Oleh: <span id="m_guru" style="font-weight:700;"></span> | Tarikh: <span id="m_tarikh"></span></p>
            <hr style="border:0; border-top:1px solid #eee; margin:20px 0;">
            
            <div style="max-height: 400px; overflow-y: auto; padding-right: 10px;">
                <h4 style="margin-bottom:5px;">Objektif:</h4>
                <p id="m_objektif" style="background:#f8fafc; padding:15px; border-radius:12px; white-space: pre-wrap;"></p>
                
                <h4 style="margin-bottom:5px; margin-top:20px;">Aktiviti:</h4>
                <p id="m_aktiviti" style="background:#f8fafc; padding:15px; border-radius:12px; white-space: pre-wrap;"></p>
            </div>

            <div class="modal-footer">
                <form action="proses_rph.php" method="POST" style="display:inline;">
                    <input type="hidden" name="rph_id" id="approve_id">
                    <button type="submit" name="action" value="sah" class="btn-approve">Sahkan RPH</button>
                </form>
                <button class="btn-reject" onclick="openRejectModal()">Tolak (Pembetulan)</button>
            </div>
        </div>
    </div>

    <div id="rejectModal" class="modal" style="z-index: 1100;">
        <div class="modal-content" style="width: 400px; margin-top: 10%;">
            <h3 style="margin-top:0;">Justifikasi Penolakan</h3>
            <form action="proses_rph.php" method="POST">
                <input type="hidden" name="rph_id" id="reject_rph_id">
                <p style="font-size:13px; color:#64748b;">Sila nyatakan sebab atau bahagian yang perlu dibetulkan oleh guru.</p>
                <textarea name="justifikasi" required style="width:100%; height:120px; padding:12px; border-radius:12px; border:1.5px solid #e2e8f0; font-family:inherit; resize:none;" placeholder="Contoh: Sila kemaskini objektif pembelajaran mengikut silibus baru."></textarea>
                <div class="modal-footer" style="margin-top:15px; padding-top:10px;">
                    <button type="submit" name="action" value="tolak" class="btn-reject" style="width:100%;">Hantar Penolakan</button>
                    <button type="button" onclick="closeModal('rejectModal')" style="background:none; border:none; color:#64748b; cursor:pointer; font-weight:600;">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openViewModal(data) {
            document.getElementById('m_subjek').innerText = data.subjek;
            document.getElementById('m_guru').innerText = data.guru_nama;
            document.getElementById('m_tarikh').innerText = data.tarikh;
            document.getElementById('m_objektif').innerText = data.objektif;
            document.getElementById('m_aktiviti').innerText = data.aktiviti;
            
            document.getElementById('approve_id').value = data.id;
            document.getElementById('reject_rph_id').value = data.id;
            
            document.getElementById('viewModal').style.display = "block";
        }

        function openRejectModal() {
            document.getElementById('rejectModal').style.display = "block";
        }

        function closeModal(id) {
            document.getElementById(id).style.display = "none";
        }

        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = "none";
            }
        }
    </script>
</body>
</html>
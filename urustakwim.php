<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir']);

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $tajuk = trim($_POST['tajuk'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');
        $tarikh_mula = $_POST['tarikh_mula'] ?? '';
        $tarikh_akhir = $_POST['tarikh_akhir'] ?? '';
        $lokasi = trim($_POST['lokasi'] ?? '');
        
        if (empty($tajuk) || empty($tarikh_mula) || empty($tarikh_akhir)) {
            $error = 'Sila isi semua medan wajib';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO acara (tajuk, keterangan, tarikh_mula, tarikh_akhir, lokasi) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$tajuk, $keterangan, $tarikh_mula, $tarikh_akhir, $lokasi]);
                $success = 'Acara berjaya ditambah!';
            } catch (PDOException $e) {
                error_log("Add event error: " . $e->getMessage());
                $error = 'Ralat sistem. Sila cuba lagi.';
            }
        }
    } elseif ($action === 'edit' && isset($_POST['event_id'])) {
        $tajuk = trim($_POST['tajuk'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');
        $tarikh_mula = $_POST['tarikh_mula'] ?? '';
        $tarikh_akhir = $_POST['tarikh_akhir'] ?? '';
        $lokasi = trim($_POST['lokasi'] ?? '');
        
        if (empty($tajuk) || empty($tarikh_mula) || empty($tarikh_akhir)) {
            $error = 'Sila isi semua medan wajib';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE acara 
                    SET tajuk = ?, keterangan = ?, tarikh_mula = ?, tarikh_akhir = ?, lokasi = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$tajuk, $keterangan, $tarikh_mula, $tarikh_akhir, $lokasi, $_POST['event_id']]);
                $success = 'Acara berjaya dikemaskini!';
            } catch (PDOException $e) {
                error_log("Edit event error: " . $e->getMessage());
                $error = 'Ralat sistem. Sila cuba lagi.';
            }
        }
    } elseif ($action === 'delete' && isset($_POST['event_id'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM acara WHERE id = ?");
            $stmt->execute([$_POST['event_id']]);
            $success = 'Acara berjaya dipadam!';
        } catch (PDOException $e) {
            error_log("Delete event error: " . $e->getMessage());
            $error = 'Ralat sistem. Sila cuba lagi.';
        }
    }
}

// Get events from database
$events = [];
try {
    $stmt = $pdo->query("SELECT * FROM acara ORDER BY tarikh_mula ASC");
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Get events error: " . $e->getMessage());
    $events = [];
}
?>
<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ASMS | Urus Takwim Sekolah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    
    <style>
        :root {
            --sidebar-bg: #b08d74;
            --accent-red: #ef4444;
            --bg-body: #f3f4f6;
            --card-white: #ffffff;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
        }

        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Inter', sans-serif; background-color: var(--bg-body); display: flex; }

        /* --- SIDEBAR --- */
        .sidebar { background-color: var(--sidebar-bg); width: 280px; height: 100vh; color: white; padding: 25px 20px; position: fixed; display: flex; flex-direction: column; }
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
        .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 30px; }
        .brand img { width: 45px; }
        .brand-text div:last-child { font-size: 18px; font-weight: 800; }
        .nav-container { flex-grow: 1; }
        .nav-label { font-size: 10px; font-weight: 700; text-transform: uppercase; margin: 20px 0 10px 10px; opacity: 0.7; letter-spacing: 1px; }
        .nav { display: flex; flex-direction: column; gap: 5px; }
        .nav a { display: flex; align-items: center; gap: 15px; padding: 12px 15px; border-radius: 15px; color: white; text-decoration: none; font-size: 14px; font-weight: 600; transition: 0.2s; }
        .nav a.active { background-color: var(--accent-red); }
        .nav a:hover:not(.active) { background-color: rgba(0,0,0,0.1); }
        .logout-section { padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); }

        /* --- MAIN CONTENT --- */
        .main { flex: 1; margin-left: 280px; padding: 40px; }
        .header-section { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .page-title { font-size: 28px; font-weight: 800; margin: 0; }
        .profile-pill { display: flex; align-items: center; gap: 12px; background: white; padding: 8px 15px; border-radius: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .avatar-circle { width: 45px; height: 45px; background-color: #ef4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 800; }
        .content-card { background: white; padding: 30px; border-radius: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); }
        .table-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        /* --- BUTTONS & FORMS --- */
        .btn-add { background-color: #6b7280; color: white; border: none; padding: 12px 20px; border-radius: 15px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: 0.3s; }
        .btn-add:hover { background-color: #5a6268; transform: translateY(-2px); }
        .form-group { margin-bottom: 15px; }
        .form-label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .btn-container { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        
        .action-btns { display: flex; gap: 8px; }
        .btn-icon { width: 35px; height: 35px; border-radius: 10px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 14px; }
        .btn-edit { background: #e0f2fe; color: #0369a1; }
        .btn-delete { background: #fee2e2; color: #991b1b; }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; background: #f9fafb; color: var(--text-muted); font-size: 12px; text-transform: uppercase; }
        td { padding: 20px 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }

        /* Modal Styles */
        .modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; display: none; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); max-width: 500px; width: 90%; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-header h3 { margin: 0; color: var(--text-dark); }
        .btn-close { background: none; border: none; font-size: 24px; cursor: pointer; color: var(--text-muted); }
        
        .alert { padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 500; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="brand">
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
        </div>

        <div class="nav-container">
            <div class="nav-label">UTAMA</div>
            <nav class="nav">
                <a href="admindashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
            </nav>

            <div class="nav-label">PENGURUSAN GURU</div>
            <nav class="nav">
                <a href="adminurusbiodataguru.php"><i class="fa-solid fa-users"></i> Urus Biodata Guru</a>
                <a href="adminlaporankehadiran.php"><i class="fa-solid fa-clipboard-check"></i> Laporan Kehadiran</a>
            </nav>

            <div class="nav-label">PENTADBIR SEKOLAH</div>
            <nav class="nav">
                <a href="adminurusbiodatapentadbir.php"><i class="fa-solid fa-user-shield"></i> Urus Biodata Pentadbir</a>
                <a href="urustakwim.php" class="active"><i class="fa-solid fa-calendar-days"></i> Urus Takwim</a>
            </nav>
        </div>

        <div class="logout-section">
            <nav class="nav">
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Keluar</a>
            </nav>
        </div>
    </aside>

    <main class="main">
        <div class="header-section">
            <h1 class="page-title">Urus Takwim Sekolah</h1>
            
            <div class="profile-pill">
                <div class="avatar-circle"><?php echo strtoupper(substr($_SESSION['nama'], 0, 2)); ?></div>
                <div class="profile-info">
                    <div style="font-weight: 800; font-size: 14px; color: #111827;"><?php echo htmlspecialchars($_SESSION['nama']); ?></div>
                    <div style="font-size: 12px; color: var(--text-muted); font-weight: 500;"><?php echo ucfirst($_SESSION['jawatan']); ?></div>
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
                <h2 style="font-size: 20px; font-weight: 800; margin: 0;">Jadual Acara Sekolah 2026</h2>
                <button class="btn-add" onclick="openAddModal()"><i class="fa-solid fa-calendar-plus"></i> Tambah Acara</button>
            </div>

            <div class="modal" id="addEventModal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>Tambah Acara Baharu</h3>
                        <button type="button" class="btn-close" onclick="closeModal('addEventModal')">&times;</button>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        <div class="form-group">
                            <label class="form-label">Nama Acara *</label>
                            <input type="text" name="tajuk" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Tarikh Mula *</label>
                                <input type="date" name="tarikh_mula" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Tarikh Akhir *</label>
                                <input type="date" name="tarikh_akhir" class="form-control" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Lokasi *</label>
                            <input type="text" name="lokasi" class="form-control" required>
                        </div>
                        <div class="btn-container">
                            <button type="button" class="btn-secondary" onclick="closeModal('addEventModal')">Batal</button>
                            <button type="submit" class="btn-add">Simpan Acara</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="modal" id="editEventModal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>Kemaskini Acara</h3>
                        <button type="button" class="btn-close" onclick="closeModal('editEventModal')">&times;</button>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="event_id" id="editEventId">
                        <div class="form-group">
                            <label class="form-label">Nama Acara *</label>
                            <input type="text" name="tajuk" id="editTajuk" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" id="editKeterangan" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Tarikh Mula *</label>
                                <input type="date" name="tarikh_mula" id="editTarikhMula" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Tarikh Akhir *</label>
                                <input type="date" name="tarikh_akhir" id="editTarikhAkhir" class="form-control" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Lokasi *</label>
                            <input type="text" name="lokasi" id="editLokasi" class="form-control" required>
                        </div>
                        <div class="btn-container">
                            <button type="button" class="btn-secondary" onclick="closeModal('editEventModal')">Batal</button>
                            <button type="submit" class="btn-add">Kemaskini Acara</button>
                        </div>
                    </form>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Tarikh Mula</th>
                        <th>Nama Acara</th>
                        <th>Lokasi</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($events)): ?>
                        <tr><td colspan="4" style="text-align: center;">Tiada acara dijumpai.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($events as $event): ?>
                    <tr>
                        <td style="font-weight: 700;"><?php echo date('d M Y', strtotime($event['tarikh_mula'])); ?></td>
                        <td><?php echo htmlspecialchars($event['tajuk']); ?></td>
                        <td><?php echo htmlspecialchars($event['lokasi']); ?></td>
                        <td>
                            <div class="action-btns">
                                <button class="btn-icon btn-edit" 
                                        onclick="openEditModal(<?php echo htmlspecialchars(json_encode($event)); ?>)" 
                                        title="Edit">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                    <button type="submit" class="btn-icon btn-delete" title="Padam" onclick="return confirm('Adakah anda pasti ingin memadam acara ini?')">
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
    </main>

    <script>
        // Fungsi untuk buka modal tambah
        function openAddModal() {
            document.getElementById('addEventModal').style.display = 'flex';
        }

        // Fungsi untuk buka modal edit dengan data sedia ada
        function openEditModal(eventData) {
            document.getElementById('editEventId').value = eventData.id;
            document.getElementById('editTajuk').value = eventData.tajuk;
            document.getElementById('editKeterangan').value = eventData.keterangan;
            document.getElementById('editTarikhMula').value = eventData.tarikh_mula;
            document.getElementById('editTarikhAkhir').value = eventData.tarikh_akhir;
            document.getElementById('editLokasi').value = eventData.lokasi;
            document.getElementById('editEventModal').style.display = 'flex';
        }

        // Fungsi tutup modal
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Tutup modal jika klik di luar kotak modal
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>
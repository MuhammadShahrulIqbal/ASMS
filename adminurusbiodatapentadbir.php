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
        $nama = trim($_POST['nama'] ?? '');
        $ic = trim($_POST['ic'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $jawatan_pentadbir = trim($_POST['jawatan_pentadbir'] ?? '');
        $kata_laluan = trim($_POST['kata_laluan'] ?? '');
        
        if (empty($nama) || empty($ic) || empty($email) || empty($kata_laluan)) {
            $error = 'Sila isi semua medan wajib';
        } else {
            try {
                // Insert into users table
                $stmt = $pdo->prepare("
                    INSERT INTO users (nama, ic, email, kata_laluan, jawatan) 
                    VALUES (?, ?, ?, ?, 'pentadbir')
                ");
                $stmt->execute([$nama, $ic, $email, password_hash($kata_laluan, PASSWORD_DEFAULT)]);
                
                $user_id = $pdo->lastInsertId();
                
                // Insert into pentadbir table only if jawatan_pentadbir is provided
                if (!empty($jawatan_pentadbir)) {
                    $stmt = $pdo->prepare("
                        INSERT INTO pentadbir (user_id, nama, ic, email, jawatan) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$user_id, $nama, $ic, $email, $jawatan_pentadbir]);
                }
                
                $success = 'Pentadbir berjaya ditambah!';
            } catch (PDOException $e) {
                error_log("Add admin error: " . $e->getMessage());
                $error = 'Ralat sistem. Sila cuba lagi.';
            }
        }
    } elseif ($action === 'delete' && isset($_POST['admin_id'])) {
        try {
            // Delete from pentadbir table first
            $stmt = $pdo->prepare("DELETE FROM pentadbir WHERE user_id = ?");
            $stmt->execute([$_POST['admin_id']]);
            
            // Then delete from users table
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$_POST['admin_id']]);
            
            $success = 'Pentadbir berjaya dipadam!';
        } catch (PDOException $e) {
            error_log("Delete admin error: " . $e->getMessage());
            $error = 'Ralat sistem. Sila cuba lagi.';
        }
    }
}

// Get administrators from database
$admins = [];
try {
    $stmt = $pdo->query("
        SELECT u.id, u.nama, u.ic, u.email, u.status, u.jawatan,
               p.jawatan as jawatan_pentadbir, p.id as pentadbir_id,
               up.no_telefon, up.alamat
        FROM users u 
        LEFT JOIN pentadbir p ON u.id = p.user_id
        LEFT JOIN user_profiles up ON u.id = up.user_id
        WHERE u.jawatan = 'pentadbir' 
        ORDER BY u.nama
    ");
    $admins = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching administrators: " . $e->getMessage());
    $admins = [];
}
?>
<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ASMS | Urus Biodata Pentadbir</title>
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
        body { 
            margin: 0; 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-body); 
            display: flex;
        }

        /* --- SIDEBAR --- */
        .sidebar {
            background-color: var(--sidebar-bg);
            width: 280px;
            height: 100vh;
            color: white;
            padding: 25px 20px;
            position: fixed;
            display: flex;
            flex-direction: column; /* Untuk susun menu secara menegak */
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
        .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 30px; }
        .brand img { width: 45px; }
        .brand-text div:first-child { font-size: 11px; opacity: 0.8; font-weight: 500; }
        .brand-text div:last-child { font-size: 18px; font-weight: 800; }

        .nav-container {
            flex-grow: 1; /* Menolak footer/logout ke bawah */
        }

        .nav-label { 
            font-size: 10px; font-weight: 700; text-transform: uppercase; 
            margin: 20px 0 10px 10px; opacity: 0.7; letter-spacing: 1px;
        }

        .nav { display: flex; flex-direction: column; gap: 5px; }
        .nav a {
            display: flex; align-items: center; gap: 15px; padding: 12px 15px;
            border-radius: 15px; color: white; text-decoration: none;
            font-size: 14px; font-weight: 600; transition: 0.2s;
        }
        .nav a.active { background-color: var(--accent-red); }
        .nav a:hover:not(.active) { background-color: rgba(0,0,0,0.1); }

        .logout-section {
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        /* --- MAIN CONTENT --- */
        .main { 
            flex: 1; 
            margin-left: 280px; 
            padding: 40px;
        }

        /* --- HEADER AREA --- */
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center; /* Selaraskan tajuk dan profil di tengah */
            margin-bottom: 40px;
        }

        .page-title { 
            font-size: 28px; 
            font-weight: 800; 
            margin: 0; 
            white-space: nowrap; /* Memastikan tajuk kekal satu baris */
        }

        .profile-pill {
            display: flex; align-items: center; gap: 12px;
            background: white; padding: 8px 15px; border-radius: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .avatar-circle {
            width: 45px; height: 45px; background-color: #ef4444; 
            border-radius: 50%; display: flex; align-items: center; 
            justify-content: center; color: white; font-weight: 800;
        }

        /* --- TABLE CARD --- */
        .content-card {
            background: white; padding: 30px; border-radius: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
        }

        .table-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 30px;
        }

        .btn-add {
            background-color: #a68b7c; color: white; border: none;
            padding: 12px 20px; border-radius: 15px; font-weight: 700;
            cursor: pointer; display: flex; align-items: center; gap: 10px;
        }

        table { width: 100%; border-collapse: collapse; }
        th { 
            text-align: left; padding: 15px; background: #f9fafb; 
            color: var(--text-muted); font-size: 12px; text-transform: uppercase;
        }
        td { padding: 20px 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        
        .status-aktif { 
            color: #10b981; 
            background: #dcfce7; 
            padding: 5px 12px; 
            border-radius: 10px; 
            font-weight: 700; 
            font-size: 12px;
        }

        .action-btns { display: flex; gap: 10px; }
        .btn-icon {
            width: 35px; height: 35px; border-radius: 10px; display: flex;
            align-items: center; justify-content: center; text-decoration: none;
        }
        .btn-edit { background: #e0f2fe; color: #0369a1; }
        .btn-delete { background: #fee2e2; color: #dc2626; }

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
            margin: 0; color: var(--text-dark); font-size: 20px;
        }
        
        .btn-close {
            background: none; border: none; font-size: 24px;
            cursor: pointer; color: var(--text-muted); padding: 0;
        }
        
        .detail-grid {
            display: grid; grid-template-columns: 120px 1fr; gap: 15px;
            margin-bottom: 15px;
        }
        
        .detail-label {
            font-weight: 600; color: var(--text-muted); font-size: 14px;
        }
        
        .detail-value {
            font-size: 14px; color: var(--text-dark);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block; margin-bottom: 8px; font-weight: 600;
            color: var(--text-dark); font-size: 14px;
        }
        
        .form-control {
            width: 100%; padding: 12px; border: 1px solid #ddd;
            border-radius: 8px; font-size: 14px; outline: none;
        }
        
        .form-control:focus {
            border-color: var(--sidebar-bg); box-shadow: 0 0 0 3px rgba(176, 141, 116, 0.1);
        }
        
        .btn-container {
            display: flex; gap: 10px; justify-content: flex-end;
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
                <a href="adminurusbiodatapentadbir.php" class="active"><i class="fa-solid fa-user-shield"></i> Urus Biodata Pentadbir</a>
                <a href="urustakwim.php"><i class="fa-solid fa-calendar-days"></i> Urus Takwim</a>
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
            <h1 class="page-title">Urus Biodata Pentadbir</h1>
            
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
                <h2 style="font-size: 20px; font-weight: 800; margin: 0;">Senarai Pentadbir Sekolah</h2>
                <button class="btn-add" onclick="openAddModal()"><i class="fa-solid fa-user-plus"></i> Tambah Pentadbir</button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Nama Pentadbir</th>
                        <th>No. Kad Pengenalan</th>
                        <th>E-mel</th>
                        <th>Status</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td><strong><?php echo $admin['nama']; ?></strong></td>
                        <td><?php echo $admin['ic']; ?></td>
                        <td><?php echo $admin['email']; ?></td>
                        <td>
                            <span class="status-aktif">
                                <?php echo $admin['status']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <button class="btn-icon btn-edit" onclick="viewAdmin(<?php echo $admin['id']; ?>)" title="Lihat">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="admin_id" value="<?php echo $admin['id']; ?>">
                                    <button type="submit" class="btn-icon btn-delete" title="Padam" onclick="return confirm('Adakah anda pasti ingin memadam pentadbir ini?')">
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

        <!-- View Admin Modal -->
        <div id="viewModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Maklumat Pentadbir</h3>
                    <button class="btn-close" onclick="closeModal('viewModal')">&times;</button>
                </div>
                <div id="adminDetails"></div>
            </div>
        </div>

        <!-- Add Admin Modal -->
        <div id="addModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Tambah Pentadbir Baharu</h3>
                    <button class="btn-close" onclick="closeModal('addModal')">&times;</button>
                </div>
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group">
                        <label class="form-label">Nama Penuh *</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">No. Kad Pengenalan *</label>
                        <input type="text" name="ic" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">E-mel *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Jawatan *</label>
                        <select name="jawatan_pentadbir" class="form-control" required>
                            <option value="">Sila Pilih Jawatan</option>
                            <option value="Pengetua">Pengetua</option>
                            <option value="Penolong Kanan Pentadbiran">Penolong Kanan Pentadbiran</option>
                            <option value="Penolong Kanan Hal Ehwal Murid">Penolong Kanan Hal Ehwal Murid</option>
                            <option value="Penolong Kanan Kokurikulum">Penolong Kanan Kokurikulum</option>
                            <option value="Penolong Kanan Petang">Penolong Kanan Petang</option>
                            <option value="Penolong Kanan PPKI">Penolong Kanan PPKI</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Kata Laluan *</label>
                        <input type="password" name="kata_laluan" class="form-control" required>
                    </div>
                    
                    <div class="btn-container">
                        <button type="button" class="btn-add" style="background: #6b7280;" onclick="closeModal('addModal')">Batal</button>
                        <button type="submit" class="btn-add">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        const admins = <?php echo json_encode($admins); ?>;
        
        function viewAdmin(adminId) {
            const admin = admins.find(a => a.id == adminId);
            if (admin) {
                const details = `
                    <div class="detail-grid">
                        <div class="detail-label">Nama Penuh</div>
                        <div class="detail-value">${admin.nama}</div>
                        
                        <div class="detail-label">No. Kad Pengenalan</div>
                        <div class="detail-value">${admin.ic}</div>
                        
                        <div class="detail-label">E-mel</div>
                        <div class="detail-value">${admin.email}</div>
                        
                        <div class="detail-label">Jawatan</div>
                        <div class="detail-value">${admin.jawatan_pentadbir || 'Pentadbir'}</div>
                        
                        <div class="detail-label">No. Telefon</div>
                        <div class="detail-value">${admin.no_telefon || '-'}</div>
                        
                        <div class="detail-label">Alamat</div>
                        <div class="detail-value">${admin.alamat || '-'}</div>
                        
                        <div class="detail-label">Status</div>
                        <div class="detail-value">
                            <span class="status-aktif">
                                ${admin.status}
                            </span>
                        </div>
                    </div>
                `;
                document.getElementById('adminDetails').innerHTML = details;
                document.getElementById('viewModal').style.display = 'flex';
            }
        }
        
        function openAddModal() {
            document.getElementById('addModal').style.display = 'flex';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const viewModal = document.getElementById('viewModal');
            const addModal = document.getElementById('addModal');
            
            if (event.target == viewModal) {
                viewModal.style.display = 'none';
            }
            if (event.target == addModal) {
                addModal.style.display = 'none';
            }
        }
    </script>

</body>
</html>
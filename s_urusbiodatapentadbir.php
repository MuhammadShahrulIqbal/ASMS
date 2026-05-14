<?php
// ====== Data Simulasi Senarai Pentadbir (Ganti dengan Database Nanti) ======
$admins = [
    ["nama" => "Shahrul Iqbal bin Mustapha", "ic" => "800101-14-5567", "jawatan" => "Super Administrator", "status" => "Aktif"],
    ["nama" => "Datin Sofiah binti Ismail", "ic" => "750212-10-5222", "jawatan" => "Pengetua", "status" => "Aktif"],
    ["nama" => "Tuan Haji Ramli bin Kassim", "ic" => "780520-08-6671", "jawatan" => "PK Pentadbiran", "status" => "Aktif"],
];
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
            --accent: #ef4444;    
            --bg: #f3f4f6;        
            --card: #ffffff;      
            --text: #1f2937;      
            --muted: #6b7280;     
        }
        *{box-sizing:border-box}
        body{
            margin:0; font-family:'Inter', sans-serif;
            background:var(--bg); color:var(--text);
            display: flex;
        }

        /* --- SIDEBAR (Jarak Rapat 260px) --- */
        .sidebar {
            background-color: var(--sidebar-bg);
            width: 260px; height: 100vh;
            padding: 25px 20px; color: white;
            position: fixed; top: 0; left: 0;
            display: flex; flex-direction: column; z-index: 100;
        }
        .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 30px; }
        .brand img { width: 45px; }
        .brand-text div:last-child { font-size: 18px; font-weight: 800; }

        .nav-container { flex-grow: 1; }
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
        .nav a.active { background-color: var(--accent); }
        .nav a:hover:not(.active) { background-color: rgba(0,0,0,0.1); }
        .logout-section { border-top: 1px solid rgba(255,255,255,0.1); padding-top: 15px; }

        /* --- MAIN CONTENT (Margin diselaraskan dengan Sidebar) --- */
        .main { 
            flex: 1; margin-left: 260px; padding: 25px 35px;
            width: calc(100% - 260px);
        }

        /* --- TOPBAR --- */
        .topbar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 40px;
        }
        .heading { font-size: 28px; font-weight: 800; margin: 0; }
        
        /* Profil Pill Putih */
        .profile-pill {
            display: flex; align-items: center; gap: 12px;
            background: white; padding: 8px 15px; border-radius: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .avatar-circle {
            width: 45px; height: 45px; background-color: var(--accent); 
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
        table { width: 100%; border-collapse: collapse; }
        th { 
            text-align: left; padding: 15px; background: #f9fafb; 
            color: var(--text-muted); font-size: 12px; text-transform: uppercase;
        }
        td { padding: 20px 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        
        .status-aktif { color: #10b981; background: #dcfce7; padding: 5px 12px; border-radius: 10px; font-weight: 700; font-size: 12px; }

        .action-btns { display: flex; gap: 10px; }
        .btn-icon {
            width: 35px; height: 35px; border-radius: 10px; display: flex;
            align-items: center; justify-content: center; text-decoration: none; transition: 0.2s;
        }
        .btn-edit { background: #e0f2fe; color: #0369a1; }
        .btn-view { background: #f3f4f6; color: #4b5563; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="brand">
            <img src="Gambar\logo_sekolah-removebg-preview.png" alt="Logo">
            <div class="brand-text">
                <div>ASMS SYSTEM</div>
                <div>Pentadbir Panel</div>
            </div>
        </div>

        <div class="nav-container">
            <div class="nav-label">UTAMA</div>
            <nav class="nav">
                <a href="schoolmanagementdashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
            </nav>

            <div class="nav-label">PENTADBIR SEKOLAH</div>
            <nav class="nav">
                <a href="#" class="active"><i class="fa-solid fa-user-shield"></i> Urus Biodata Pentadbir</a>
            </nav>
        </div>

        <div class="logout-section">
            <nav class="nav">
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Keluar</a>
            </nav>
        </div>
    </aside>

    <main class="main">
        <div class="topbar">
            <h1 class="heading">Urus Biodata Pentadbir</h1>
            
            <div class="profile-pill">
                <div class="avatar-circle">SI</div>
                <div class="profile-info">
                    <div style="font-weight: 800; font-size: 14px; color: #111827;">Shahrul Iqbal</div>
                    <div style="font-size: 12px; color: var(--text-muted); font-weight: 500;">Administrator</div>
                </div>
            </div>
        </div>

        <div class="content-card">
            <div class="table-header">
                <h2 style="font-size: 20px; font-weight: 800; margin: 0;">Senarai Pentadbir Sekolah</h2>
                <div style="color: var(--muted); font-size: 14px;">Jumlah: <?php echo count($admins); ?> Orang</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Nama Pentadbir</th>
                        <th>No. Kad Pengenalan</th>
                        <th>Jawatan</th>
                        <th>Status</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td style="font-weight: 700;"><?php echo $admin['nama']; ?></td>
                        <td><?php echo $admin['ic']; ?></td>
                        <td><?php echo $admin['jawatan']; ?></td>
                        <td><span class="status-aktif"><?php echo $admin['status']; ?></span></td>
                        <td>
                            <div class="action-btns">
                                <a href="#" class="btn-icon btn-view" title="Lihat Profil"><i class="fa-solid fa-eye"></i></a>
                                <a href="#" class="btn-icon btn-edit" title="Kemaskini"><i class="fa-solid fa-user-pen"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

</body>
</html>
<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

require_any_role(['admin', 'pentadbir', 'guru']);

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success']);
unset($_SESSION['error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_rph') {
    $guru_id = ($_SESSION['jawatan'] === 'guru') ? $_SESSION['user_id'] : ($_POST['guru_id'] ?? '');
    
    // Validate guru_id exists in users table
    if (!empty($guru_id)) {
        $check_stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $check_stmt->execute([$guru_id]);
        if (!$check_stmt->fetch()) {
            error_log("ERROR: Guru ID $guru_id does not exist in users table");
            $error = "ID pengguna tidak sah. Sila log masuk semula.";
        }
    } else {
        error_log("ERROR: Empty guru_id from session");
        $error = "ID pengguna tidak ditemui. Sila log masuk semula.";
    }
    
    // Tentukan status berdasarkan butang yang ditekan
    $status = $_POST['status_submit'] ?? 'Draf'; 
    // If status is 'Dihantar', change it to 'Menunggu' for admin review
    if ($status === 'Dihantar') {
        $status = 'Menunggu';
    }
    $masa_terpilih = isset($_POST['masa']) ? implode(", ", $_POST['masa']) : '';
    $kelas_lengkap = "TAHUN " . ($_POST['tahun'] ?? '') . " " . ($_POST['nama_kelas'] ?? '');

    $data = [
        $guru_id,
        $_POST['tarikh'] ?? '',
        $_POST['subjek'] ?? '',
        $kelas_lengkap,
        $masa_terpilih,
        $_POST['tema_tajuk'] ?? '',
        $_POST['dskp_sk_sp'] ?? '',
        $_POST['objektif'] ?? '',
        $_POST['kriteria_pencapaian'] ?? '',
        $_POST['aktiviti'] ?? '',
        $_POST['kemahiran_tmk'] ?? '',
        $_POST['pk_kbat'] ?? '',
        $_POST['abm'] ?? '',
        $_POST['refleksi'] ?? '',
        $_POST['pengesah_id'] ?? '',
        $status // Status baru: 'Draf' atau 'Dihantar'
    ];

    try {
        // Only proceed if no error from validation
        if (empty($error)) {
            // Tambah tanda soal (?) ke-16 untuk status
            $stmt = $pdo->prepare("INSERT INTO rph (guru_id, tarikh, subjek, kelas, masa, tema_tajuk, dskp_sk_sp, objektif, kriteria_pencapaian, aktiviti, kemahiran_tmk, pk_kbat, abm, refleksi, pengesah_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute($data);
            
            $_SESSION['success'] = ($status === 'Menunggu') ? 'RPH Berjaya Dihantar untuk Pengesahan!' : 'RPH Berjaya Disimpan sebagai Draf!';
            header('Location: laporanRPHguru.php?success=1');
            exit();
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $error = 'Ralat database: ' . $e->getMessage();
    }
}
}

$list_kelas = ['Sinar', 'Gemilang', 'Bijak', 'Unggul', 'Lestari', 'Optimis'];
$list_subjek = ['Bahasa Melayu', 'Bahasa Inggeris', 'Sains', 'Matematik', 'Pendidikan Islam', 'Pendidikan Muzik', 'Pendidikan Jasmani', 'Pendidikan Kesihatan', 'Pendidikan Seni Visual', 'Bahasa Arab', 'Sejarah'];
$list_masa = ['08:00 AM - 09:00 AM', '09:00 AM - 10:00 AM', '10:00 AM - 11:00 AM', '11:00 AM - 12:00 PM', '12:00 PM - 01:00 PM', '01:00 PM - 02:00 PM'];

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
    // Fallback to empty list if error
}

?>

<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <title>ASMS | Tambah Rekod Mengajar</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    :root { --primary: #b79a82; --bg: #f4f7f6; }
    body { font-family: 'Inter', sans-serif; background: var(--bg); margin: 0; padding: 20px; }
    .container { max-width: 1000px; margin: auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
    .header { border-bottom: 2px solid #eee; margin-bottom: 25px; padding-bottom: 10px; display: flex; justify-content: space-between; }
    .section-label { font-weight: 700; font-size: 14px; color: #444; margin-bottom: 10px; display: block; text-transform: uppercase; }
    /* Styling untuk Kotak Masa & Tahun */
    .radio-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 25px;
}
    .radio-toolbar input[type="checkbox"], 
    .radio-toolbar input[type="radio"] {
        display: none !important; /* Sorokkan kotak default pelayar */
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

    /* Warna bila dipilih (Checked) */
    .radio-toolbar input[type="checkbox"]:checked + label,
    .radio-toolbar input[type="radio"]:checked + label {
        background-color: var(--primary);
        border-color: var(--primary);
        color: white;
        box-shadow: 0 4px 8px rgba(183,154,130,0.3);
    }

    .radio-toolbar label:hover {
        border-color: var(--primary);
    }
    .disabled-item { opacity: 0.3; pointer-events: none; }
    .form-control { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; margin-bottom: 15px; box-sizing: border-box; }
    .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .btn-submit { background: #27ae60; color: white; padding: 15px; border: none; border-radius: 8px; width: 100%; font-weight: 700; cursor: pointer; margin-top: 20px; font-size: 16px; }
    #dskp_checkbox_container { background: #fff; padding: 15px; border: 1px solid #ddd; border-radius: 8px; max-height: 250px; overflow-y: auto; border-left: 5px solid var(--primary); }
    @media print {
    /* 1. Sembunyikan elemen UI */
    .btn-submit, .btn-print, .radio-toolbar, .header, hr, .fa-solid {
        display: none !important;
    }

    /* 2. Paparkan elemen khusus print */
    .print-only {
        display: block !important;
    }

    /* 3. Format Dokumen */
    body {
        background: white !important;
        font-family: "Times New Roman", Times, serif !important;
        font-size: 12pt;
        color: black;
    }

    .container {
        width: 100% !important;
        max-width: 100% !important;
        box-shadow: none !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    /* 4. Tukar Input ke Teks Biasa */
    .form-control, select, textarea {
        border: none !important;
        padding: 0 !important;
        margin-bottom: 10px !important;
        appearance: none;
        overflow: visible !important;
        height: auto !important;
        resize: none;
        background: none !important;
    }

    /* 5. Susunan Berjadual (Grid to Table) */
    .grid {
        display: table !important;
        width: 100%;
        border-collapse: collapse;
    }
    
    .form-group {
        display: table-row !important;
    }

    .section-label {
        display: table-cell !important;
        width: 30%;
        font-weight: bold;
        padding: 8px 0;
        text-transform: none !important;
        border-bottom: 1px solid #ddd;
    }

    /* Membuat nilai input kelihatan seperti isi borang */
    .form-control::placeholder { color: transparent; }
    
    #dskp_checkbox_container {
        border: 1px solid #000 !important;
        padding: 10px !important;
        max-height: none !important;
    }
}

    /* Sembunyikan letterhead semasa di skrin */
    .print-only { display: none; }

    .btn-print {
    background: #3498db; /* Warna biru yang lebih profesional */
    color: white;
    padding: 15px 25px;
    border: none;
    border-radius: 8px;
    width: 100%;
    font-weight: 700;
    cursor: pointer;
    margin-top: 15px;
    font-size: 16px;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 12px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    text-transform: uppercase;
    letter-spacing: 1px;
}

    /* Alert Styles */
    .alert {
        padding: 15px 20px;
        margin-bottom: 20px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 600;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    /* Kesan apabila tetikus lalu (Hover) */
    .btn-print:hover {
        background: #2980b9;
        box-shadow: 0 6px 12px rgba(52, 152, 219, 0.3);
        transform: translateY(-2px);
    }

    /* Kesan apabila butang ditekan (Active) */
    .btn-print:active {
        transform: translateY(0);
    }

    /* Sembunyikan butang semasa print */
    @media print {
        .btn-print {
            display: none !important;
        }
    }
  </style>
</head>
<body>

<div class="container">
    <div class="print-only letterhead">
        <div style="display: flex; align-items: center; gap: 20px; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 20px;">
            <img src="Gambar\logo_sekolah-removebg-preview.png" alt="Logo" style="width: 80px; height: 80px;">
            <div style="text-align: center; flex-grow: 1;">
                <h2 style="margin: 0; text-transform: uppercase;">Rekod Pengajaran Harian </h2>
                <p style="margin: 5px 0;">Sekolah Kebangsaan Sungai Buluh </p>
                <p style="margin: 0; font-size: 12px;">Sesi Akademik 2026</p>
            </div>
        </div>
    </div>
    <div class="header">
        <h2 style="margin:0"><i class="fa-solid fa-file-signature"></i> Tambah Rekod Mengajar</h2>
        <span>Sesi 2026</span>
    </div>

    <?php if($success): ?> <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?php echo $success; ?></div> <?php endif; ?>
    <?php if($error): ?> <div class="alert alert-error"><i class="fa-solid fa-exclamation-triangle"></i> <?php echo $error; ?></div> <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="action" value="add_rph">
        
            <div class="grid">
        <div class="form-group">
            <label class="section-label">Tarikh PdPC</label>
            <input type="date" name="tarikh" class="form-control" value="2026-02-03" required>
        </div>
        </div>

        <label class="section-label">Pilih Tahun</label>
        <div class="radio-toolbar">
            <?php for($i=1; $i<=6; $i++): ?>
                <input type="radio" name="tahun" value="<?php echo $i; ?>" id="t<?php echo $i; ?>" onclick="filterSubjek()" required>
                <label for="t<?php echo $i; ?>">Tahun <?php echo $i; ?></label>
            <?php endfor; ?>
        </div>

        <label class="section-label">Pilih Nama Kelas</label>
        <div class="radio-toolbar">
            <?php foreach($list_kelas as $kls): ?>
                <input type="radio" name="nama_kelas" value="<?php echo $kls; ?>" id="k_<?php echo $kls; ?>" required>
                <label for="k_<?php echo $kls; ?>"><?php echo $kls; ?></label>
            <?php endforeach; ?>
        </div>

        <label class="section-label">Pilih Subjek</label>
        <div class="radio-toolbar">
            <?php foreach($list_subjek as $sub): ?>
                <div id="wrapper_<?php echo str_replace(' ', '_', $sub); ?>">
                    <input type="radio" name="subjek" value="<?php echo $sub; ?>" id="s_<?php echo str_replace(' ', '_', $sub); ?>" onclick="loadTema()" required>
                    <label for="s_<?php echo str_replace(' ', '_', $sub); ?>"><?php echo $sub; ?></label>
                </div>
            <?php endforeach; ?>
        </div>

        <label class="section-label">4. Pilih Masa (Boleh pilih lebih dari 1 slot)</label>
        <div class="radio-toolbar">
            <?php foreach($list_masa as $m): ?>
                <input type="checkbox" name="masa[]" value="<?php echo $m; ?>" id="m_<?php echo md5($m); ?>">
                <label for="m_<?php echo md5($m); ?>"><?php echo $m; ?></label>
            <?php endforeach; ?>
        </div>

        <hr style="border: 0; border-top: 2px solid #eee; margin: 25px 0;">

        <label class="section-label">TEMA / BIDANG / TAJUK </label>
        <select name="tema_tajuk" id="tema_dropdown" class="form-control" onchange="displayDSKPCheckboxes()">
            <option value="">-- Sila pilih Tahun & Subjek --</option>
        </select>

        <label class="section-label">DSKP - STANDARD KANDUNGAN & STANDARD PEMBELAJARAN (Tanda yang berkaitan)</label>
        <div id="dskp_checkbox_container">
            <p style="color: #888; font-size: 13px; font-style: italic;">Sila pilih tema terlebih dahulu...</p>
        </div>

        <input type="hidden" name="dskp_sk_sp" id="dskp_final_value">

<div style="margin-top: 25px;">
    <h3 style="margin-top:0; color: #000000;  padding-bottom: 10px;">
        MAKLUMAT PENGAJARAN HARIAN
    </h3>

    <div style="margin-top: 25px;">
        <div class="form-group">
            <label class="section-label">A. Objektif / Hasil Pembelajaran</label>
            <textarea name="objektif" class="form-control" rows="4" placeholder="Pada akhir PdPc, murid dapat..." required></textarea>
        </div>
    </div>
    <div style="margin-top: 25px;">
        <div class="form-group">
            <label class="section-label">B. Kriteria Pencapaian</label>
            <textarea name="kriteria_pencapaian" class="form-control" rows="4" placeholder="Murid berjaya jika dapat..." required></textarea>
        </div>
    </div>

    <div class="grid">
        <div class="form-group">
            <label class="section-label">C. Strategi / Kaedah PdPC</label>
            <select name="kemahiran_tmk" class="form-control"> <option value="">-- Pilih Strategi --</option>
                <option value="Pembelajaran Berasaskan Projek">Pembelajaran Berasaskan Projek</option>
                <option value="Pembelajaran Berasaskan Masalah">Pembelajaran Berasaskan Masalah</option>
                <option value="Inkuiri Penemuan">Inkuiri Penemuan</option>
                <option value="Pembelajaran Koperatif">Pembelajaran Koperatif</option>
                <option value="Kecerdasan Pelbagai">Kecerdasan Pelbagai</option>
            </select>
        </div>
        <div class="form-group">
            <label class="section-label">D. KBAT / I-THINK</label>
            <select name="pk_kbat" class="form-control">
                <option value="">-- Pilih Aras Pemikiran --</option>
                <option value="Mengaplikasi">Mengaplikasi</option>
                <option value="Menganalisis">Menganalisis</option>
                <option value="Menilai">Menilai</option>
                <option value="Mencipta">Mencipta</option>
                <option value="Peta Bulatan">Peta Bulatan (I-Think)</option>
                <option value="Peta Buih">Peta Buih (I-Think)</option>
            </select>
        </div>
    </div>
</div>

<div style="margin-top: 25px;">
    <label class="section-label"> AKTIVITI PdPC</label>
    <textarea name="aktiviti" class="form-control" rows="6" placeholder="1. Set Induksi (5 minit)...&#10;2. Aktiviti Utama...&#10;3. Penutup..."></textarea>

    <div class="grid" style="margin-top: 15px;">
        <div class="form-group">
            <label class="section-label"> Bahan Bantu Mengajar (BBM)</label>
            <input type="text" name="abm" class="form-control" placeholder="Contoh: Buku Teks, LCD, Kertas Sebak">
        </div>
        <div class="form-group">
            <label class="section-label">Refleksi / Impak</label>
            <textarea name="refleksi" class="form-control" rows="1" placeholder="Contoh: 25/30 murid menguasai objektif."></textarea>
        </div>
    </div>
</div>
<div style="margin-top: 25px; padding: 15px;">
    <label class="section-label"><i class="fa-solid fa-user-check"></i> PILIH PENGESAH RPH</label>
    <select name="pengesah_id" class="form-control" style="margin-bottom: 0;" required>
        <option value="">-- Sila Pilih Pengesah --</option>
        <?php if (!empty($pentadbir_list)): ?>
            <?php foreach ($pentadbir_list as $pentadbir): ?>
                <option value="<?php echo $pentadbir['id']; ?>">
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
    <small style="color: #666; font-style: italic;">* RPH yang disimpan akan dihantar ke dashboard pentadbir yang dipilih untuk disemak.</small>
</div>
<div style="display: flex; gap: 15px; margin-top: 30px;">
    <button type="submit" name="status_submit" value="Draf" class="btn-submit" style="background: #95a5a6; flex: 1;">
        <i class="fa-solid fa-pen-to-square"></i> SIMPAN SEBAGAI DRAF
    </button>

    <button type="submit" name="status_submit" value="Dihantar" class="btn-submit" style="background: #27ae60; flex: 1;">
        <i class="fa-solid fa-paper-plane"></i> HANTAR KE PENTADBIR
    </button>
</div>

<button type="button" class="btn-print" onclick="prepareAndPrint()">
    <i class="fa-solid fa-print"></i> CETAK / SIMPAN PDF
</button>
    </form>
    <div class="back-link">
            <a href="laporanRPHguru.php" style="text-decoration: none; color: #34495e; font-weight: 600; display: flex; align-items: center; gap: 8px; margin-top: 20px;">
                <i class="fa-solid fa-arrow-left"></i>
                Kembali ke Dashboard Guru
            </a>
        </div>
</div>

<script>
const dataTema = {
    "Bahasa Melayu": {
        "1": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "2": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "3": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "4": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "5": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "6": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
     },
    "Bahasa Inggeris": {
        "1": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "2": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "3": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "4": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "5": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "6": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
     },
    "Sains": {
        "1": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "2": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "3": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "4": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "5": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "6": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
     },
    "Matematik": {
        "1": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "2": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "3": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "4": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "5": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "6": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
     },
    "Pendidikan Islam": {
        "1": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "2": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "3": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "4": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "5": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "6": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
     },
    "Pendidikan Muzik": {
        "1": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "2": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "3": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "4": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "5": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "6": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
     },
    "Pendidikan Jasmani": {
        "1": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "2": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "3": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "4": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "5": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "6": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
     },
    "Pendidikan Kesihatan": {
        "1": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "2": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "3": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "4": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "5": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "6": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
     },
    "Pendidikan Seni Visual": {
        "1": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "2": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "3": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "4": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "5": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "6": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
     },
    "Bahasa Arab": {
        "1": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "2": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "3": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "4": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "5": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "6": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
     },
    "Sejarah": {
        "4": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "5": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
        "6": [
            { tema: "Tema 1 : Keluarga Penyayang", unit: ["1.1.1 Mendengar dan menyebut frasa", "1.2.1 Membaca dengan sebutan yang betul", "2.1.1 Menulis secara mekanis"] },
            { tema: "Tema 2 : Masyarakat Muhibah", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 3 : Pentingkan Kebersihan dan Kesihatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 4 : Keselamatan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 5 : Negaraku Tercinta", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 6 : Sains, Teknologi dan Inovasi", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 7 : Lindungi Alam Sekitar", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] },
            { tema: "Tema 8 : Ekonomi, Keusahawanan dan Pengurusan Kewangan", unit: ["1.1.2 Mendengar dan memahami ayat tunggal", "2.2.1 Membaca dan memahami kosa kata", "3.1.1 Menulis perkataan secara mekanis"] }
        ],
    }
};

function filterSubjek() {
    const tahunChecked = document.querySelector('input[name="tahun"]:checked');
    if (!tahunChecked) return;
    
    const tahun = tahunChecked.value;
    const sejarahWrapper = document.getElementById('wrapper_Sejarah');
    
    if (tahun < 4) {
        if(sejarahWrapper) sejarahWrapper.classList.add('disabled-item');
        const radioSejarah = document.getElementById('s_Sejarah');
        if(radioSejarah) radioSejarah.checked = false;
    } else {
        if(sejarahWrapper) sejarahWrapper.classList.remove('disabled-item');
    }
    loadTema();
}

function loadTema() {
    const tahun = document.querySelector('input[name="tahun"]:checked')?.value;
    const subjek = document.querySelector('input[name="subjek"]:checked')?.value;
    const dropdown = document.getElementById('tema_dropdown');
    const container = document.getElementById('dskp_checkbox_container');

    dropdown.innerHTML = '<option value="">-- Pilih Tema --</option>';
    container.innerHTML = '<p style="color: #888; font-size: 13px; font-style: italic;">Sila pilih tema untuk memaparkan unit...</p>';
    document.getElementById('dskp_final_value').value = "";

    if (tahun && subjek && dataTema[subjek] && dataTema[subjek][tahun]) {
        dataTema[subjek][tahun].forEach((item, index) => {
            let opt = document.createElement('option');
            opt.value = index;
            opt.text = item.tema;
            dropdown.appendChild(opt);
        });
    } else if (tahun && subjek) {
        dropdown.innerHTML = '<option value="">Data belum dimasukkan</option>';
    }
}

function displayDSKPCheckboxes() {
    const subjek = document.querySelector('input[name="subjek"]:checked')?.value;
    const tahun = document.querySelector('input[name="tahun"]:checked')?.value;
    const temaIndex = document.getElementById('tema_dropdown').value;
    const container = document.getElementById('dskp_checkbox_container');
    
    container.innerHTML = "";

    if (temaIndex !== "" && dataTema[subjek] && dataTema[subjek][tahun][temaIndex]) {
        const units = dataTema[subjek][tahun][temaIndex].unit;
        units.forEach((unit, i) => {
            const div = document.createElement('div');
            div.style.padding = "8px 0";
            div.style.borderBottom = "1px solid #eee";
            div.innerHTML = `
                <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                    <input type="checkbox" class="dskp-cb" value="${unit}" onchange="syncDSKPValue()">
                    <span style="font-size: 14px;">${unit}</span>
                </label>
            `;
            container.appendChild(div);
        });
    } else {
        container.innerHTML = '<p style="color: #888; font-size: 13px;">Tiada unit tersedia.</p>';
    }
}

function syncDSKPValue() {
    const checkboxes = document.querySelectorAll('.dskp-cb:checked');
    const selectedValues = Array.from(checkboxes).map(cb => cb.value);
    document.getElementById('dskp_final_value').value = selectedValues.join('; ');
}

function prepareAndPrint() {
    // Ambil nama dari dropdown pengesah
    const pengesahSelect = document.querySelector('select[name="pengesah_id"]');
    const namaPengesah = pengesahSelect.options[pengesahSelect.selectedIndex].text;
    
    // Masukkan ke dalam label tandatangan di bahagian bawah (jika ada id="nama_pengesah_print")
    const printLabel = document.getElementById('nama_pengesah_print');
    if(printLabel) printLabel.innerText = namaPengesah;

    window.print();
}

</script>
</body>
</html>
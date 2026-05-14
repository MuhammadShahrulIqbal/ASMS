<?php
session_start();
require_once 'db.php';
require_once 'auth_helper.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Sila masukkan alamat emel';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format emel tidak sah';
    } else {
        try {
            // Check if email exists in database
            $stmt = $pdo->prepare("SELECT id, nama FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate temporary password
                $temp_password = substr(md5(time() . uniqid()), 0, 8);
                $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
                
                // Update password in database
                $stmt = $pdo->prepare("UPDATE users SET kata_laluan = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $user['id']]);
                
                // In a real system, you would send email here
                // For demo purposes, we'll show the password
                $success = "Kata laluan sementara untuk " . htmlspecialchars($user['nama']) . ": <strong>" . $temp_password . "</strong><br>Sila simpan dan tukar kata laluan selepas log masuk.";
                
                // Log the password reset
                error_log("Password reset for user ID {$user['id']}: $temp_password");
            } else {
                // Don't reveal if email exists or not for security
                $success = "Jika emel wujud dalam sistem, kata laluan sementara akan dihantar ke emel tersebut.";
            }
        } catch (PDOException $e) {
            error_log("Password reset error: " . $e->getMessage());
            $error = 'Ralat sistem. Sila cuba lagi.';
        }
    }
}
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ASMS | Lupa Kata Laluan</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    :root {
      --sidebar: #b79a82;   
      --sidebar-dark: #a08268;
      --accent: #e74c3c;    
      --bg: #f3f4f6;        
      --card: #ffffff;      
      --text: #1f2937;      
      --muted: #6b7280;     
    }
    *{box-sizing:border-box}
    body{
        margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
        background:var(--bg);color:var(--text);
        min-height:100vh;
        display:flex;
        align-items:center;
        justify-content:center;
    }
    .login-container {
        width: 100%;
        max-width: 400px;
        padding: 20px;
    }
    .login-card {
        background: var(--card);
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        padding: 40px 30px;
        text-align: center;
    }
    .logo-section {
        display: flex;
        justify-content: center;
        gap: 15px;
        margin-bottom: 30px;
    }
    .logo-section img {
        height: 50px;
        width: auto;
    }
    .login-title {
        font-size: 24px;
        font-weight: 700;
        color: var(--text);
        margin-bottom: 10px;
    }
    .login-subtitle {
        font-size: 14px;
        color: var(--muted);
        margin-bottom: 30px;
        line-height: 1.5;
    }
    .form-group {
        margin-bottom: 20px;
        text-align: left;
    }
    .form-label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--text);
        font-size: 14px;
    }
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e5e7eb;
        border-radius: 10px;
        font-size: 14px;
        outline: none;
        transition: 0.3s;
    }
    .form-control:focus {
        border-color: var(--sidebar);
        box-shadow: 0 0 0 3px rgba(183, 154, 130, 0.1);
    }
    .submit-btn {
        width: 100%;
        padding: 14px;
        background: var(--sidebar);
        color: white;
        border: none;
        border-radius: 10px;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        transition: 0.3s;
        margin-bottom: 20px;
    }
    .submit-btn:hover {
        background: var(--sidebar-dark);
        transform: translateY(-1px);
    }
    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--sidebar);
        text-decoration: none;
        font-weight: 500;
        font-size: 14px;
        transition: 0.3s;
    }
    .back-link:hover {
        color: var(--sidebar-dark);
    }
    .alert {
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 14px;
        font-weight: 500;
    }
    .alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }
    .alert-danger {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    .input-icon {
        position: relative;
    }
    .input-icon i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--muted);
    }
    .input-icon .form-control {
        padding-left: 45px;
    }
  </style>
</head>
<body>
  <div class="login-container">
    <div class="login-card">
      <div class="logo-section">
        <img src="Gambar/logo_sekolah-removebg-preview.png" alt="School Logo">
        <img src="Gambar/logo_asms-removebg-preview.png" alt="ASMS Logo">
      </div>
      
      <h1 class="login-title">Lupa Kata Laluan</h1>
      <p class="login-subtitle">Masukkan alamat emel anda untuk menerima kata laluan sementara</p>
      
      <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
      <?php endif; ?>
      
      <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      
      <form method="POST" action="">
        <div class="form-group">
          <label class="form-label">Alamat Emel</label>
          <div class="input-icon">
            <i class="fa-solid fa-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="nama@asms.com" required>
          </div>
        </div>
        
        <button type="submit" class="submit-btn">
          <i class="fa-solid fa-key"></i> HANTAR KATA LALUAN
        </button>
      </form>
      
      <a href="login.php" class="back-link">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Log Masuk
      </a>
    </div>
  </div>
</body>
</html>

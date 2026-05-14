<?php
session_start();
require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $jawatan = filter_input(INPUT_POST, 'jawatan', FILTER_SANITIZE_STRING);
    $kata_laluan = $_POST['kata_laluan'] ?? '';
    
    if (empty($email) || empty($jawatan) || empty($kata_laluan)) {
        $error = 'Sila isi semua medan';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak sah';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND jawatan = ? AND status = 'Aktif'");
            $stmt->execute([$email, $jawatan]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($kata_laluan, $user['kata_laluan'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['jawatan'] = $user['jawatan'];
                
                // Redirect based on role
                switch ($user['jawatan']) {
                    case 'admin':
                        header('Location: admindashboard.php');
                        break;
                    case 'pentadbir':
                        header('Location: schoolmanagementdashboard.php');
                        break;
                    case 'guru':
                        header('Location: teacherdashboard.php');
                        break;
                    default:
                        header('Location: index.html');
                }
                exit;
            } else {
                $error = 'Email, kata laluan atau jawatan tidak sah';
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error = 'Ralat sistem. Sila cuba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ASMS | Log Masuk</title>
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
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-image: 
                radial-gradient(circle at 20% 80%, rgba(183, 154, 130, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(231, 76, 60, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(183, 154, 130, 0.05) 0%, transparent 50%);
        }

        .login-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 24px;
            position: relative;
        }

        .logos {
            display: flex;
            gap: 16px;
            margin-bottom: 32px;
            animation: fadeInDown 0.8s ease;
        }

        .logos img {
            height: 60px;
            transition: transform 0.3s ease;
        }

        .logos img:hover {
            transform: scale(1.05);
        }

        .login-card {
            background: var(--card);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            border: 1px solid rgba(183, 154, 130, 0.1);
            animation: fadeInUp 0.8s ease;
        }

        .login-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .login-header h2 {
            color: var(--text);
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .login-header p {
            color: var(--muted);
            font-size: 14px;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 20px;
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
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: var(--card);
            color: var(--text);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--sidebar);
            box-shadow: 0 0 0 3px rgba(183, 154, 130, 0.1);
        }

        .form-control::placeholder {
            color: var(--muted);
        }

        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 16px center;
            background-size: 20px;
            padding-right: 48px;
        }

        .btn {
            width: 100%;
            padding: 14px 24px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--accent);
            color: white;
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.2);
        }

        .btn-primary:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(231, 76, 60, 0.3);
        }

        .btn-secondary {
            background: var(--sidebar);
            color: white;
            margin-top: 16px;
        }

        .btn-secondary:hover {
            background: var(--sidebar-dark);
            transform: translateY(-1px);
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            font-size: 14px;
            animation: shake 0.5s ease;
        }

        .alert-danger {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .forgot-link {
            text-align: center;
            margin-top: 16px;
        }

        .forgot-link a {
            color: var(--sidebar);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .forgot-link a:hover {
            color: var(--accent);
        }

        .back-link {
            text-align: center;
            margin-top: 24px;
        }

        .back-link a {
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .back-link a:hover {
            color: var(--sidebar);
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 16px;
            }
            
            .login-card {
                padding: 32px 24px;
            }
            
            .logos img {
                height: 50px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logos">
            <img src="Gambar/logo_sekolah-removebg-preview.png" alt="Logo Sekolah">
            <img src="Gambar/logo_asms-removebg-preview.png" alt="Logo ASMS"> 
        </div>

        <div class="login-card">
            <div class="login-header">
                <h2>Log Masuk</h2>
                <p>Selamat datang ke Sistem Pengurusan Sekolah</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form action="login.php" method="post" autocomplete="off">
                <div class="form-group">
                    <label class="form-label">Jawatan</label>
                    <select name="jawatan" class="form-control" required>
                        <option value="">Sila Pilih Jawatan</option>
                        <option value="guru" <?php echo (isset($_POST['jawatan']) && $_POST['jawatan'] === 'guru') ? 'selected' : ''; ?>>Guru</option>
                        <option value="pentadbir" <?php echo (isset($_POST['jawatan']) && $_POST['jawatan'] === 'pentadbir') ? 'selected' : ''; ?>>Pentadbir</option>
                        <option value="admin" <?php echo (isset($_POST['jawatan']) && $_POST['jawatan'] === 'admin') ? 'selected' : ''; ?>>Administrator</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="name@asms.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Kata Laluan</label>
                    <input type="password" name="kata_laluan" class="form-control" placeholder="Masukkan kata laluan" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    Log Masuk
                </button>
            </form>
            
            <div class="forgot-link">
                <a href="forget_password.php">Lupa Kata Laluan?</a>
            </div>
        </div>

        <div class="back-link">
            <a href="testindex.html">
                <i class="fa-solid fa-arrow-left"></i>
                Kembali ke Laman Utama
            </a>
        </div>
    </div>
</body>
</html>
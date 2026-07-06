<?php
session_start();
include 'config/koneksi.php';

if (isset($_SESSION['admin'])) {
    header('Location: admin/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    
    $query = "SELECT * FROM admin WHERE username='$username' AND password='$password'";
    $result = mysqli_query($koneksi, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $_SESSION['admin'] = $username;
        header('Location: admin/dashboard.php');
        exit;
    } else {
        $error = 'Username atau password salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imay Eats - Login Admin</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #4a90e2;
            --primary-dark: #3a7bd5;
            --secondary: #2c3e50;
            --accent: #f39c12;
            --light: #f8f9fa;
            --border: #e9ecef;
            --danger: #e74c3c;
            --success: #27ae60;
            --soft-bg: #f0f7ff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: #f5f7fa;
            font-family: 'Quicksand', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        /* Navbar (tetap di atas) */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 1rem 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.8rem;
            color: var(--primary) !important;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .navbar-brand i {
            font-size: 2rem;
            color: var(--accent);
        }

        .nav-link {
            font-weight: 600;
            color: var(--secondary) !important;
            padding: 0.5rem 1.2rem !important;
            border-radius: 50px;
            transition: all 0.2s;
            font-size: 0.95rem;
        }

        .nav-link:hover {
            background: var(--soft-bg);
            color: var(--primary) !important;
        }

        .nav-link i {
            margin-right: 5px;
            color: var(--primary);
        }

        /* Login Container - tanpa card */
        .login-container {
            width: 100%;
            max-width: 400px;
            margin: 80px auto 0;
        }

        /* Header */
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-header h2 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--secondary);
            margin-bottom: 0.5rem;
        }

        .login-header p {
            color: #8a9bb5;
            font-size: 0.95rem;
        }

        /* Form */
        .login-form {
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.95rem;
        }

        .form-label i {
            color: var(--primary);
            font-size: 1rem;
        }

        .input-group-custom {
            position: relative;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.2s;
            font-family: 'Quicksand', sans-serif;
            background: white;
        }

        .form-control:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }

        /* Toggle Password */
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #8a9bb5;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.2s;
        }

        .password-toggle:hover {
            color: var(--primary);
        }

        /* Alert Error */
        .alert-error {
            background: #fee9e7;
            border: 1px solid var(--danger);
            border-radius: 8px;
            padding: 0.8rem 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--danger);
            font-size: 0.9rem;
        }

        .alert-error i {
            font-size: 1rem;
        }

        /* Button */
        .btn-login {
            width: 100%;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.8rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }

        .btn-login:hover {
            background: var(--primary-dark);
        }

        .btn-login i {
            font-size: 1rem;
        }

        /* Footer Links */
        .login-footer {
            text-align: center;
            margin-top: 1.5rem;
        }

        .back-link {
            color: #8a9bb5;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .back-link:hover {
            color: var(--primary);
        }

        .back-link i {
            font-size: 0.9rem;
        }

        /* Info Text */
        .info-text {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border);
            color: #8a9bb5;
            font-size: 0.85rem;
        }

        .info-text i {
            color: var(--primary);
            margin-right: 5px;
        }

        /* Responsive */
        @media (max-width: 576px) {
            .login-header h2 {
                font-size: 1.8rem;
            }
            
            .login-container {
                margin-top: 60px;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar (sama dengan halaman lain) -->
    <nav class="navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-egg-fried"></i>
                imay<span style="color: var(--accent)">eats</span>
            </a>
            <div class="ms-auto">
                <ul class="navbar-nav d-flex flex-row">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="bi bi-house-door"></i> Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="keranjang.php">
                            <i class="bi bi-cart"></i> Keranjang
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pesanan_saya.php">
                            <i class="bi bi-clipboard"></i> Pesanan
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Login Container -->
    <div class="login-container">
        <!-- Header -->
        <div class="login-header">
            <h2>Login Admin</h2>
            <p>Masuk ke dashboard admin Imay Eats</p>
        </div>

        <!-- Error Alert -->
        <?php if ($error): ?>
            <div class="alert-error">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" class="login-form">
            <div class="form-group">
                <label class="form-label">
                    <i class="bi bi-person"></i>
                    Username
                </label>
                <div class="input-group-custom">
                    <input type="text" name="username" class="form-control" 
                           placeholder="Masukkan username" required autofocus>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">
                    <i class="bi bi-lock"></i>
                    Password
                </label>
                <div class="input-group-custom">
                    <input type="password" name="password" id="password" class="form-control" 
                           placeholder="Masukkan password" required>
                    <i class="bi bi-eye password-toggle" id="togglePassword" onclick="togglePassword()"></i>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="bi bi-box-arrow-in-right"></i>
                Login
            </button>
        </form>

        <!-- Footer -->
        <div class="login-footer">
            <a href="index.php" class="back-link">
                <i class="bi bi-arrow-left"></i>
                Kembali ke Beranda
            </a>
        </div>

        <!-- Info Text -->
        <div class="info-text">
            <i class="bi bi-shield-check"></i>
            Halaman khusus administrator
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Toggle Password Visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('togglePassword');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
            }
        }

        // Prevent form resubmission on refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }

        // Auto-hide error after 5 seconds
        <?php if ($error): ?>
        setTimeout(function() {
            const alert = document.querySelector('.alert-error');
            if (alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }
        }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>
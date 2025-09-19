<?php
session_start();
require_once 'koneksi.php';

// Redirect jika sudah login
if (isset($_SESSION['user_id'])) {
    // Redirect berdasarkan role yang tersimpan di session
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin/dashboard.php');
            exit();
        case 'kepala_desa':
            header('Location: kepala_desa/dashboard.php');
            exit();
        case 'kepala_dusun_1':
        case 'kepala_dusun_2':
        case 'kepala_dusun_3':
        case 'kepala_dusun_4':
            header('Location: kepala_dusun/dashboard.php');
            exit();
    }
}

$error_message = '';

// Cek jika ada error message dari proses_login.php
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']); // Hapus setelah ditampilkan
}

// Proses login (jika tidak menggunakan file terpisah)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    // Validasi input
    if (empty($username) || empty($password)) {
        $error_message = 'Username dan password harus diisi!';
    } else {
        // Escape string untuk mencegah SQL injection
        $username = mysqli_real_escape_string($conn, $username);
        
        // Query untuk mencari user dari tabel users
        $query = "SELECT id, username, password, role, nama_lengkap FROM users WHERE username = '$username' LIMIT 1";
        $result = mysqli_query($conn, $query);
        
        if (!$result) {
            $error_message = 'Terjadi kesalahan pada sistem!';
        } elseif (mysqli_num_rows($result) === 0) {
            $error_message = 'Username atau password salah!';
        } else {
            $user = mysqli_fetch_assoc($result);
            
            // Verifikasi password
            if (password_verify($password, $user['password'])) {
                // Login berhasil - set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_success'] = true; // Flag untuk menampilkan SweetAlert
                
                // Redirect berdasarkan role
                switch ($user['role']) {
                    case 'admin':
                        header('Location: admin/dashboard.php');
                        exit();
                    case 'kepala_desa':
                        header('Location: kepala_desa/dashboard.php');
                        exit();
                    case 'kepala_dusun_1':
                    case 'kepala_dusun_2':
                    case 'kepala_dusun_3':
                    case 'kepala_dusun_4':
                        header('Location: kepala_dusun/dashboard.php');
                        exit();
                    default:
                        $error_message = 'Role tidak dikenali!';
                        break;
                }
            } else {
                $error_message = 'Username atau password salah!';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Pengaduan Warga</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #28a745;
            --secondary-color: #20c997;
            --success-color: #28a745;
            --white: #ffffff;
            --light-gray: #f8f9fa;
            --medium-gray: #6c757d;
            --dark-gray: #495057;
            --border-color: #dee2e6;
            
            /* Light theme */
            --bg-primary: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            --bg-card: #ffffff;
            --text-primary: #212529;
            --text-secondary: #6c757d;
            --text-muted: #868e96;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --border: #dee2e6;
        }

        [data-theme="dark"] {
            --bg-primary: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            --bg-card: #2d2d2d;
            --text-primary: #ffffff;
            --text-secondary: #e9ecef;
            --text-muted: #adb5bd;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            --border: #495057;
        }

        * {
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
        }
        
        body {
            background: linear-gradient(135deg, #28a745 0%, #20c997 60%, #e9ffe5 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-primary);
            position: relative;
        }
        /* Accent shapes */
        .bg-accent {
            position: fixed;
            z-index: 0;
            pointer-events: none;
        }
        .bg-accent-1 {
            top: -80px;
            left: -80px;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle at 60% 40%, #28a74555 60%, transparent 100%);
            border-radius: 50%;
        }
        .bg-accent-2 {
            bottom: -100px;
            right: -100px;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle at 40% 60%, #20c99744 60%, transparent 100%);
            border-radius: 50%;
        }
        
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-card {
            background: var(--bg-card);
            border-radius: 20px;
            box-shadow: var(--shadow);
            overflow: hidden;
            max-width: 450px;
            width: 100%;
            position: relative;
        }
        
        .login-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
        }
        
        .theme-toggle {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 50px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: white;
            transition: all 0.3s ease;
        }

        .theme-toggle:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.05);
        }
        
        .login-body {
            padding: 2rem;
            color: var(--text-primary);
        }
        
        .form-floating label {
            color: var(--text-muted);
        }
        
        .form-control {
            background-color: var(--bg-card);
            border-color: var(--border);
            color: var(--text-primary);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
            background-color: var(--bg-card);
            color: var(--text-primary);
        }

        .form-control::placeholder {
            color: var(--text-muted);
        }
        
        .btn-login {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            color: white;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(40, 167, 69, 0.3);
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            border-radius: 10px;
        }

        [data-theme="dark"] .alert-error {
            background-color: #2c1618;
            color: #f5c2c7;
            border-color: #432529;
        }
        
        .back-to-home {
            position: fixed;
            top: 20px;
            left: 20px;
            color: var(--text-primary);
            text-decoration: none;
            transition: all 0.3s ease;
            background: var(--bg-card);
            padding: 10px 15px;
            border-radius: 50px;
            box-shadow: var(--shadow);
            z-index: 1000;
        }
        
        .back-to-home:hover {
            color: var(--primary-color);
            transform: translateX(-5px);
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            z-index: 5;
        }
        
        .form-floating {
            position: relative;
        }

        .demo-credentials {
            background: var(--light-gray);
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 1.5rem;
        }

        [data-theme="dark"] .demo-credentials {
            background: #343a40;
            border-color: var(--border);
        }

        .demo-credentials h6 {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .demo-credentials .text-muted {
            color: var(--text-muted) !important;
        }

        .demo-credentials .fw-bold {
            color: var(--text-primary);
        }

        .btn-outline-success {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-outline-success:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .security-notice {
            color: var(--text-muted);
            text-align: center;
            margin-top: 1.5rem;
        }

        .additional-info {
            color: var(--text-secondary);
        }

        .form-check-label {
            color: var(--text-muted);
        }

        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: scale(0);
            animation: ripple-animation 0.6s linear;
            pointer-events: none;
        }
        
        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .login-container {
                padding: 15px;
            }

            .login-card {
                max-width: 100%;
                margin: 0 10px;
            }

            .login-header {
                padding: 1.5rem;
            }

            .login-body {
                padding: 1.5rem;
            }

            .back-to-home {
                position: fixed;
                top: 15px;
                left: 15px;
                padding: 8px 12px;
                font-size: 14px;
            }

            .demo-credentials {
                padding: 1rem;
                margin-top: 1rem;
            }

            .theme-toggle {
                width: 35px;
                height: 35px;
                top: 12px;
                right: 12px;
            }
        }

        @media (max-width: 480px) {
            .login-header h3 {
                font-size: 1.5rem;
            }

            .login-header p {
                font-size: 0.9rem;
            }

            .btn-login {
                padding: 10px 25px;
                font-size: 14px;
            }

            .demo-credentials .row .col-6 {
                margin-bottom: 10px;
            }
        }

        /* Animation enhancements */
        .login-card {
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-control:focus {
            animation: inputFocus 0.3s ease-out;
        }

        @keyframes inputFocus {
            from {
                transform: scale(1);
            }
            to {
                transform: scale(1.02);
            }
        }
    </style>
</head>
<body data-theme="light">
    <!-- Back to Home Button -->
    <a href="index.php" class="back-to-home" data-aos="fade-right">
        <i class="fas fa-arrow-left me-2"></i>Kembali ke Beranda
    </a>

    <!-- Background Accent Shapes -->
    <div class="bg-accent bg-accent-1"></div>
    <div class="bg-accent bg-accent-2"></div>

    <!-- Login Container -->
    <div class="login-container" style="min-height:100vh;display:flex;align-items:center;justify-content:center;position:relative;z-index:1;">
        <div>
            <div class="login-card mx-auto" data-aos="fade-up" data-aos-duration="1000" style="margin-bottom: 1.5rem;">
                <!-- Header -->
                <div class="login-header">
                    <div class="mb-3">
                        <i class="fas fa-sign-in-alt fa-3x"></i>
                    </div>
                    <h3 class="fw-bold mb-2">Login Sistem</h3>
                    <p class="mb-0 opacity-75">Sistem Pengaduan Warga</p>
                </div>
                <!-- Body -->
                <div class="login-body">
                    <?php if ($error_message): ?>
                    <div class="alert alert-error alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" id="loginForm" class="mt-3 mb-2">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="username" name="username" placeholder="Username" required autocomplete="username">
                            <label for="username"><i class="fas fa-user me-2"></i>Username</label>
                        </div>
                        <div class="form-floating mb-4 position-relative">
                            <input type="password" class="form-control" id="password" name="password" placeholder="Password" required autocomplete="current-password">
                            <label for="password"><i class="fas fa-lock me-2"></i>Password</label>
                            <button type="button" class="password-toggle" onclick="togglePassword()"><i class="fas fa-eye" id="passwordIcon"></i></button>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-login">
                                <i class="fas fa-sign-in-alt me-2"></i>Masuk ke Dashboard
                            </button>
                        </div>
                    </form>
                    
                    <!-- Role Information -->
                    <div class="demo-credentials">
                        <h6><i class="fas fa-info-circle me-2"></i>Informasi Login</h6>
                        <div class="row">
                            <div class="col-12">
                                <small class="text-muted">
                                    <strong>Role yang tersedia:</strong><br>
                                    • Admin - Mengelola seluruh sistem<br>
                                    • Kepala Desa - Dashboard kepala desa<br>
                                    • Kepala Dusun - Dashboard kepala dusun (1-4)
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="security-notice text-center mt-4">
                        <small>
                            <i class="fas fa-shield-alt me-1"></i>
                            Koneksi aman dengan enkripsi SSL
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            easing: 'ease-in-out'
        });

        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const passwordIcon = document.getElementById('passwordIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordIcon.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                passwordIcon.className = 'fas fa-eye';
            }
        }

        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (username === '' || password === '') {
                e.preventDefault();
                alert('Mohon isi username dan password!');
                return false;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
            submitBtn.disabled = true;
            
            // Reset if there's an error (this would normally be handled by server response)
            setTimeout(() => {
                if (submitBtn.disabled) {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            }, 5000);
        });

        // Auto focus on username field
        document.getElementById('username').focus();

        // Enter key handling
        document.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const activeElement = document.activeElement;
                if (activeElement.id === 'username') {
                    document.getElementById('password').focus();
                } else if (activeElement.id === 'password') {
                    document.getElementById('loginForm').submit();
                }
            }
        });

        // Add ripple effect to login button
        document.querySelector('.btn-login').addEventListener('click', function(e) {
            const button = this;
            const rect = button.getBoundingClientRect();
            const ripple = document.createElement('span');
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple');
            
            button.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    </script>
</body>
</html>
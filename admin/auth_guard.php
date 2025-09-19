<?php
// auth_guard.php - Include di setiap halaman admin yang memerlukan login

// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fungsi untuk mengecek apakah admin sudah login
function checkAdminAuth($redirect_to_login = true) {
    // Cek apakah user sudah login dan role admin
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        if ($redirect_to_login) {
            // Simpan halaman yang ingin diakses untuk redirect setelah login
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            $_SESSION['info_message'] = 'Silakan login terlebih dahulu untuk mengakses halaman ini.';
            header('Location: /proyekPAL/login.php');
            exit();
        }
        return false;
    }
    // Validasi session admin (opsional - cek ke database users)
    global $conn;
    if (isset($conn) && $conn) {
        $user_id = intval($_SESSION['user_id']);
        $check_query = "SELECT id, status, role FROM users WHERE id = $user_id LIMIT 1";
        $result = mysqli_query($conn, $check_query);
        if (!$result || mysqli_num_rows($result) === 0) {
            // User tidak ditemukan di database
            destroyAdminSession();
            if ($redirect_to_login) {
                $_SESSION['error_message'] = 'Session tidak valid. Silakan login kembali.';
                header('Location: /proyekPAL/login.php');
                exit();
            }
            return false;
        }
        $user = mysqli_fetch_assoc($result);
        if ($user['status'] !== 'aktif' || $user['role'] !== 'admin') {
            // User tidak aktif atau bukan admin
            destroyAdminSession();
            if ($redirect_to_login) {
                $_SESSION['error_message'] = 'Akun Anda tidak aktif atau bukan admin.';
                header('Location: /proyekPAL/login.php');
                exit();
            }
            return false;
        }
    }
    return true;
}

// Fungsi untuk menghancurkan session admin
function destroyAdminSession() {
    // Hapus semua session user (multi-role)
    unset($_SESSION['user_id']);
    unset($_SESSION['username']);
    unset($_SESSION['nama_lengkap']);
    unset($_SESSION['role']);
    unset($_SESSION['login_success']);
    // Regenerate session ID untuk keamanan
    session_regenerate_id(true);
}

// Fungsi untuk mendapatkan info admin yang sedang login
function getCurrentAdmin() {
    if (!checkAdminAuth(false)) {
        return null;
    }
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'nama' => $_SESSION['nama_lengkap'] ?? ''
    ];
}

// Fungsi untuk mengecek apakah ini adalah login pertama kali (untuk SweetAlert)
function isFirstTimeLogin() {
    return isset($_SESSION['login_success']) && $_SESSION['login_success'] === true;
}

// Fungsi untuk menandai bahwa SweetAlert login sudah ditampilkan
function markLoginAlertShown() {
    unset($_SESSION['login_success']);
}

// Auto-logout setelah periode tidak aktif (opsional)
function checkSessionTimeout($timeout_minutes = 60) {
    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = time();
        return true;
    }
    
    $inactive_time = time() - $_SESSION['last_activity'];
    $timeout_seconds = $timeout_minutes * 60;
    
    if ($inactive_time > $timeout_seconds) {
        // Session timeout
        destroyAdminSession();
        $_SESSION['info_message'] = 'Session Anda telah berakhir karena tidak aktif. Silakan login kembali.';
    header('Location: /proyekPAL/login.php');
        exit();
    }
    
    // Update last activity
    $_SESSION['last_activity'] = time();
    return true;
}

// Fungsi untuk logging aktivitas admin (opsional)
function logAdminActivity($activity, $details = '') {
    global $conn;
    
    if (!isset($conn) || !$conn) {
        return false;
    }
    
    $admin_id = $_SESSION['admin_id'] ?? 0;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $activity = mysqli_real_escape_string($conn, $activity);
    $details = mysqli_real_escape_string($conn, $details);
    $ip_address = mysqli_real_escape_string($conn, $ip_address);
    $user_agent = mysqli_real_escape_string($conn, $user_agent);
    
    $query = "INSERT INTO admin_activity_log (admin_id, activity, details, ip_address, user_agent, created_at) 
              VALUES ('$admin_id', '$activity', '$details', '$ip_address', '$user_agent', NOW())";
    
    return mysqli_query($conn, $query);
}

// Jika file ini di-include langsung, jalankan check auth
if (basename($_SERVER['PHP_SELF']) !== 'login.php' && 
    basename($_SERVER['PHP_SELF']) !== 'proses_login.php' &&
    basename($_SERVER['PHP_SELF']) !== 'logout.php') {
    
    // Cek authentication
    checkAdminAuth();
    
    // Cek session timeout (60 menit)
    checkSessionTimeout(60);
    
    // Log activity (opsional)
    if (function_exists('logAdminActivity')) {
        $page = basename($_SERVER['PHP_SELF']);
        logAdminActivity("Mengakses halaman $page");
    }
}
?>
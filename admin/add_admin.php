<?php
session_start();
require_once '../koneksi.php';

// Cek login admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    
    // Validasi input
    $errors = [];
    
    if (empty($username) || empty($nama_lengkap) || empty($password) || empty($role)) {
        $errors[] = 'Semua field harus diisi';
    }
    
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Password dan konfirmasi password tidak sama';
    }
    
    // Fungsi untuk mengecek apakah role adalah kepala dusun
    function isKepalaDeusun($role) {
        return strpos($role, 'kepala_dusun') !== false;
    }
    
    // Fungsi untuk generate username KAD berikutnya
    function getNextKADUsername($conn) {
        $query = "SELECT username FROM users WHERE username LIKE 'KAD%' ORDER BY username DESC LIMIT 1";
        $result = mysqli_query($conn, $query);
        
        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $lastUsername = $row['username'];
            // Extract nomor dari KAD (misal: KAD01 -> 01)
            $number = (int)substr($lastUsername, 3);
            $nextNumber = $number + 1;
            return 'KAD' . str_pad($nextNumber, 2, '0', STR_PAD_LEFT);
        } else {
            return 'KAD01'; // Username pertama
        }
    }
    
    // Validasi username berdasarkan role
    if (isKepalaDeusun($role)) {
        // Untuk kepala dusun, regenerate username KAD untuk memastikan tidak ada duplikasi
        $username = getNextKADUsername($conn);
    } else {
        // Untuk role lain, cek apakah menggunakan format KAD (tidak diizinkan)
        if (preg_match('/^KAD\d{2}$/', $username)) {
            $errors[] = 'Username dengan format KAD hanya diizinkan untuk Kepala Dusun';
        }
    }
    
    // Cek username sudah ada atau belum
    $check_query = "SELECT id FROM users WHERE username = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, 's', $username);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        // Jika kepala dusun dan username KAD sudah ada, generate yang baru
        if (isKepalaDeusun($role)) {
            // Loop untuk mencari username KAD yang tersedia
            do {
                $username = getNextKADUsername($conn);
                mysqli_stmt_bind_param($check_stmt, 's', $username);
                mysqli_stmt_execute($check_stmt);
                $check_result = mysqli_stmt_get_result($check_stmt);
            } while (mysqli_num_rows($check_result) > 0);
        } else {
            $errors[] = 'Username sudah digunakan';
        }
    }
    
    // Validasi role khusus kepala dusun (hanya boleh satu per dusun)
    if (isKepalaDeusun($role)) {
        $check_role_query = "SELECT id FROM users WHERE role = ?";
        $check_role_stmt = mysqli_prepare($conn, $check_role_query);
        mysqli_stmt_bind_param($check_role_stmt, 's', $role);
        mysqli_stmt_execute($check_role_stmt);
        $check_role_result = mysqli_stmt_get_result($check_role_stmt);
        
        if (mysqli_num_rows($check_role_result) > 0) {
            $errors[] = 'Role ' . str_replace('_', ' ', ucwords($role, '_')) . ' sudah ada. Hanya boleh satu kepala dusun per dusun.';
        }
    }
    
    // Jika ada error, redirect kembali dengan pesan error
    if (!empty($errors)) {
        $_SESSION['error_message'] = implode('<br>', $errors);
        header('Location: kelola_admin.php');
        exit;
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert ke database
    $insert_query = "INSERT INTO users (username, nama_lengkap, password, role, created_at) VALUES (?, ?, ?, ?, NOW())";
    $insert_stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($insert_stmt, 'ssss', $username, $nama_lengkap, $hashed_password, $role);
    
    if (mysqli_stmt_execute($insert_stmt)) {
        $role_text = '';
        switch($role) {
            case 'admin':
                $role_text = 'Admin';
                break;
            case 'kepala_desa':
                $role_text = 'Kepala Desa';
                break;
            case 'kepala_dusun_1':
                $role_text = 'Kepala Dusun 1';
                break;
            case 'kepala_dusun_2':
                $role_text = 'Kepala Dusun 2';
                break;
            case 'kepala_dusun_3':
                $role_text = 'Kepala Dusun 3';
                break;
            case 'kepala_dusun_4':
                $role_text = 'Kepala Dusun 4';
                break;
            default:
                $role_text = ucfirst($role);
        }
        
        $_SESSION['success_message'] = 'User baru berhasil ditambahkan!<br><strong>Username:</strong> ' . $username . '<br><strong>Role:</strong> ' . $role_text;
    } else {
        $_SESSION['error_message'] = 'Terjadi kesalahan saat menambahkan user: ' . mysqli_error($conn);
    }
    
    // Close statements
    mysqli_stmt_close($check_stmt);
    if (isset($check_role_stmt)) {
        mysqli_stmt_close($check_role_stmt);
    }
    mysqli_stmt_close($insert_stmt);
} else {
    $_SESSION['error_message'] = 'Invalid request method';
}

// Redirect kembali ke halaman kelola admin
header('Location: kelola_admin.php');
exit;
?>
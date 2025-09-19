<?php
session_start();
include '../koneksi.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Akses tidak valid!';
    header('Location: kelola_admin.php');
    exit();
}

// Get and validate input
$edit_id = (int)$_POST['edit_id'];
$username = trim($_POST['username']);
$nama_lengkap = trim($_POST['nama_lengkap']);
$password = trim($_POST['password']);
$old_password = trim($_POST['old_password']);
$confirm_password = trim($_POST['confirm_password']);

// Validate required input
if (empty($username) || empty($nama_lengkap) || $edit_id <= 0) {
    $_SESSION['error_message'] = 'Data tidak valid!';
    header('Location: kelola_admin.php');
    exit();
}

try {
    // Check if admin to be edited exists
    $check_admin = mysqli_query($conn, "SELECT username FROM users WHERE id = $edit_id AND role = 'admin'");
    
    if (mysqli_num_rows($check_admin) === 0) {
        $_SESSION['error_message'] = 'Admin tidak ditemukan!';
        header('Location: kelola_admin.php');
        exit();
    }
    
    // Check unique username (except for itself)
    $check_username = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username' AND id != $edit_id");
    
    if (mysqli_num_rows($check_username) > 0) {
        $_SESSION['error_message'] = 'Username sudah digunakan admin lain!';
        header('Location: kelola_admin.php');
        exit();
    }
    
    // If want to change password
    if (!empty($password)) {
        // Validate old password is required
        if (empty($old_password)) {
            $_SESSION['error_message'] = 'Password lama wajib diisi untuk mengganti password!';
            header('Location: kelola_admin.php');
            exit();
        }
        
        // Validate new password length
        if (strlen($password) < 6) {
            $_SESSION['error_message'] = 'Password baru minimal 6 karakter!';
            header('Location: kelola_admin.php');
            exit();
        }
        
        // Validate password confirmation
        if ($password !== $confirm_password) {
            $_SESSION['error_message'] = 'Password baru dan konfirmasi password tidak sama!';
            header('Location: kelola_admin.php');
            exit();
        }
        
        // Verify old password
        $admin_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT password FROM users WHERE id = $edit_id"));
        
        if (!password_verify($old_password, $admin_data['password'])) {
            $_SESSION['error_message'] = 'Password lama salah!';
            header('Location: kelola_admin.php');
            exit();
        }
        
        // Update with new password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET username = '$username', nama_lengkap = '$nama_lengkap', password = '$hashed_password' WHERE id = $edit_id AND role = 'admin'";
        
    } else {
        // Update without changing password
        $update_query = "UPDATE users SET username = '$username', nama_lengkap = '$nama_lengkap' WHERE id = $edit_id AND role = 'admin'";
    }
    
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['success_message'] = 'Data admin berhasil diperbarui!';
    } else {
        $_SESSION['error_message'] = 'Gagal memperbarui data admin: ' . mysqli_error($conn);
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Terjadi kesalahan: ' . $e->getMessage();
}

header('Location: kelola_admin.php');
exit();
?>
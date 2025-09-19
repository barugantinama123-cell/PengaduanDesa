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
$delete_id = (int)$_POST['delete_id'];

// Validate ID
if ($delete_id <= 0) {
    $_SESSION['error_message'] = 'ID admin tidak valid!';
    header('Location: kelola_admin.php');
    exit();
}

// Check if trying to delete own account
if ($delete_id == $_SESSION['user_id']) {
    $_SESSION['error_message'] = 'Tidak dapat menghapus akun sendiri!';
    header('Location: kelola_admin.php');
    exit();
}

try {
    // Check if admin to be deleted exists
    $check_admin = mysqli_query($conn, "SELECT username FROM users WHERE id = $delete_id AND role = 'admin'");
    
    if (mysqli_num_rows($check_admin) === 0) {
        $_SESSION['error_message'] = 'Admin tidak ditemukan!';
        header('Location: kelola_admin.php');
        exit();
    }
    
    $admin_data = mysqli_fetch_assoc($check_admin);
    $username_to_delete = $admin_data['username'];
    
    // Count number of admins, must have at least 1 remaining
    $count_admins = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'admin'"))['total'];
    
    if ($count_admins <= 1) {
        $_SESSION['error_message'] = 'Tidak dapat menghapus admin terakhir! Sistem membutuhkan minimal 1 admin.';
        header('Location: kelola_admin.php');
        exit();
    }
    
    // Delete admin
    $delete_query = "DELETE FROM users WHERE id = $delete_id AND role = 'admin'";
    
    if (mysqli_query($conn, $delete_query)) {
        $_SESSION['success_message'] = "Admin '{$username_to_delete}' berhasil dihapus!";
    } else {
        $_SESSION['error_message'] = 'Gagal menghapus admin: ' . mysqli_error($conn);
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Terjadi kesalahan: ' . $e->getMessage();
}

header('Location: kelola_admin.php');
exit();
?>
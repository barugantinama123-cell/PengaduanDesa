<?php
/**
 * File: admin/kategori/create.php
 * Proses tambah kategori baru
 */

session_start();
require_once '../koneksi.php';
require_once 'functions.php';

// Cek autentikasi admin (standar baru)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    if (is_ajax_request()) {
        json_response(false, 'Sesi tidak valid, silakan login kembali');
    }
    redirect_with_message('../login.php', 'Silakan login terlebih dahulu', 'error');
}

// Pastikan request method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_with_message('kelola_kategori.php', 'Metode request tidak valid', 'error');
}

// Ambil dan validasi input
$nama_kategori = sanitize_input($_POST['nama_kategori'] ?? '');
$deskripsi = sanitize_input($_POST['deskripsi'] ?? '');

// Validasi input
$validation_errors = validate_kategori($nama_kategori, $deskripsi);

if (!empty($validation_errors)) {
    $error_message = implode('<br>', $validation_errors);
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}

// Cek duplikasi nama kategori
if (check_kategori_exists($nama_kategori)) {
    $error_message = 'Nama kategori sudah ada!';
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}

// Insert data dengan prepared statement
$stmt = mysqli_prepare($conn, "INSERT INTO kategori (nama_kategori, deskripsi, created_at) VALUES (?, ?, NOW())");

if (!$stmt) {
    $error_message = 'Gagal menyiapkan query: ' . mysqli_error($conn);
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}

mysqli_stmt_bind_param($stmt, "ss", $nama_kategori, $deskripsi);

if (mysqli_stmt_execute($stmt)) {
    $new_id = mysqli_insert_id($conn);
    $success_message = 'Kategori berhasil ditambahkan!';
    
    // Log aktivitas
    log_activity("menambah kategori: $nama_kategori (ID: $new_id)");
    
    mysqli_stmt_close($stmt);
    
    if (is_ajax_request()) {
        json_response(true, $success_message, ['id' => $new_id]);
    }
    redirect_with_message('kelola_kategori.php', $success_message, 'success');
    
} else {
    $error_message = 'Gagal menambah kategori: ' . mysqli_error($conn);
    
    mysqli_stmt_close($stmt);
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}
?>
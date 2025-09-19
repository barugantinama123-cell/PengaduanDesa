<?php
/**
 * File: admin/kategori/update.php
 * Proses edit kategori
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
$edit_id = (int)($_POST['edit_id'] ?? 0);
$nama_kategori = sanitize_input($_POST['nama_kategori'] ?? '');
$deskripsi = sanitize_input($_POST['deskripsi'] ?? '');

// Validasi ID
$id_error = validate_id($edit_id, 'ID kategori');
if ($id_error) {
    if (is_ajax_request()) {
        json_response(false, $id_error);
    }
    redirect_with_message('kelola_kategori.php', $id_error, 'error');
}

// Validasi input
$validation_errors = validate_kategori($nama_kategori, $deskripsi);

if (!empty($validation_errors)) {
    $error_message = implode('<br>', $validation_errors);
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}

// Cek apakah kategori exists
$stmt = mysqli_prepare($conn, "SELECT nama_kategori FROM kategori WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $edit_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$current_data = mysqli_fetch_assoc($result);

if (!$current_data) {
    mysqli_stmt_close($stmt);
    $error_message = 'Kategori tidak ditemukan!';
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}

mysqli_stmt_close($stmt);

// Cek duplikasi nama kategori (kecuali untuk record yang sedang diedit)
if (check_kategori_exists($nama_kategori, $edit_id)) {
    $error_message = 'Nama kategori sudah ada!';
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}

// Update data
$stmt = mysqli_prepare($conn, "UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "ssi", $nama_kategori, $deskripsi, $edit_id);

if (mysqli_stmt_execute($stmt)) {
    $success_message = 'Kategori berhasil diupdate!';
    
    // Log aktivitas
    $old_name = $current_data['nama_kategori'];
    if ($old_name !== $nama_kategori) {
        log_activity("mengupdate kategori ID $edit_id dari '$old_name' ke '$nama_kategori'");
    } else {
        log_activity("mengupdate kategori ID $edit_id: $nama_kategori");
    }
    
    mysqli_stmt_close($stmt);
    
    if (is_ajax_request()) {
        json_response(true, $success_message, [
            'id' => $edit_id,
            'nama_kategori' => $nama_kategori,
            'deskripsi' => $deskripsi
        ]);
    }
    redirect_with_message('kelola_kategori.php', $success_message, 'success');
    
} else {
    $error_message = 'Gagal update kategori: ' . mysqli_error($conn);
    
    mysqli_stmt_close($stmt);
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}
?>
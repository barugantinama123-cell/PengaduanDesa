<?php
/**
 * File: admin/kategori/delete.php
 * Proses hapus kategori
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
$hapus_id = (int)($_POST['hapus_id'] ?? 0);

// Validasi ID
$id_error = validate_id($hapus_id, 'ID kategori');
if ($id_error) {
    if (is_ajax_request()) {
        json_response(false, $id_error);
    }
    redirect_with_message('kelola_kategori.php', $id_error, 'error');
}

// Cek apakah kategori masih digunakan di tabel pengaduan
$jumlah_penggunaan = check_kategori_in_use($hapus_id);

if ($jumlah_penggunaan > 0) {
    $error_message = "Kategori tidak dapat dihapus karena masih digunakan pada $jumlah_penggunaan pengaduan!";
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}

// Ambil nama kategori untuk log sebelum dihapus
$stmt = mysqli_prepare($conn, "SELECT nama_kategori FROM kategori WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $hapus_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$kategori_data = mysqli_fetch_assoc($result);

if (!$kategori_data) {
    mysqli_stmt_close($stmt);
    $error_message = 'Kategori tidak ditemukan!';
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}

$nama_kategori = $kategori_data['nama_kategori'];
mysqli_stmt_close($stmt);

// Hapus kategori
$stmt = mysqli_prepare($conn, "DELETE FROM kategori WHERE id = ?");

if (!$stmt) {
    $error_message = 'Gagal menyiapkan query: ' . mysqli_error($conn);
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}

mysqli_stmt_bind_param($stmt, "i", $hapus_id);

if (mysqli_stmt_execute($stmt)) {
    $success_message = 'Kategori berhasil dihapus!';
    
    // Log aktivitas
    log_activity("menghapus kategori ID $hapus_id: $nama_kategori");
    
    mysqli_stmt_close($stmt);
    
    if (is_ajax_request()) {
        json_response(true, $success_message, ['deleted_id' => $hapus_id]);
    }
    redirect_with_message('kelola_kategori.php', $success_message, 'success');
    
} else {
    $error_message = 'Gagal hapus kategori: ' . mysqli_error($conn);
    
    mysqli_stmt_close($stmt);
    
    if (is_ajax_request()) {
        json_response(false, $error_message);
    }
    redirect_with_message('kelola_kategori.php', $error_message, 'error');
}
?>
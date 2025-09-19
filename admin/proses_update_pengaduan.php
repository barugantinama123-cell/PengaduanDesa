<?php
// Add this processing code at the top of kelola_pengaduan.php, right after the delete processing
// Orphaned file cleanup for uploads/bukti
require_once '../koneksi.php';
$uploadDir = realpath(__DIR__ . '/../uploads/bukti');
if ($uploadDir && is_dir($uploadDir)) {
    $used_files = [];
    $result = mysqli_query($conn, "SELECT bukti_admin FROM pengaduan WHERE bukti_admin IS NOT NULL AND bukti_admin != ''");
    while ($row = mysqli_fetch_assoc($result)) {
        $used_files[] = $row['bukti_admin'];
    }
    $files = scandir($uploadDir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        if (!in_array($file, $used_files) && preg_match('/^bukti_/', $file)) {
            @unlink($uploadDir . DIRECTORY_SEPARATOR . $file);
        }
    }
}

// Proses update status pengaduan (add this after the delete processing block)
if (isset($_POST['update_status']) && $_POST['update_status'] == '1') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $status = isset($_POST['status']) ? trim($_POST['status']) : '';
    $tanggapan = isset($_POST['tanggapan']) ? trim($_POST['tanggapan']) : null;
    
    // Validation
    if ($id <= 0 || empty($status)) {
        $_SESSION['message'] = 'ID dan status wajib diisi!';
        $_SESSION['message_type'] = 'danger';
        header('Location: kelola_pengaduan.php');
        exit();
    }
    
    $allowed_status = ['menunggu', 'diproses', 'selesai', 'ditolak'];
    if (!in_array($status, $allowed_status)) {
        $_SESSION['message'] = 'Status tidak valid!';
        $_SESSION['message_type'] = 'danger';
        header('Location: kelola_pengaduan.php');
        exit();
    }
    
    // Handle file upload for bukti (evidence)
    $bukti_filename = null;
    if (isset($_FILES['bukti']) && $_FILES['bukti']['error'] == UPLOAD_ERR_OK) {
        $allowed_extensions = ['jpg', 'jpeg', 'png'];
        $max_file_size = 2 * 1024 * 1024; // 2MB
        $upload_dir = 'uploads/bukti/';
        
        // Create directory if not exists
        if (!file_exists($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                $_SESSION['message'] = 'Gagal membuat direktori upload.';
                $_SESSION['message_type'] = 'danger';
                header('Location: kelola_pengaduan.php');
                exit();
            }
        }
        
        $file = $_FILES['bukti'];
        
        // Check file size
        if ($file['size'] > $max_file_size) {
            $_SESSION['message'] = 'Ukuran file maksimal 2MB.';
            $_SESSION['message_type'] = 'danger';
            header('Location: kelola_pengaduan.php');
            exit();
        }
        
        // Check file extension
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_extension, $allowed_extensions)) {
            $_SESSION['message'] = 'Format file harus JPG, JPEG, atau PNG.';
            $_SESSION['message_type'] = 'danger';
            header('Location: kelola_pengaduan.php');
            exit();
        }
        
        // Check if file is actually an image
        $image_info = getimagesize($file['tmp_name']);
        if ($image_info === false) {
            $_SESSION['message'] = 'File yang diupload bukan gambar valid.';
            $_SESSION['message_type'] = 'danger';
            header('Location: kelola_pengaduan.php');
            exit();
        }
        
        // Generate unique filename
        $bukti_filename = 'bukti_' . uniqid() . '_' . time() . '.' . $file_extension;
        $destination = $upload_dir . $bukti_filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            $_SESSION['message'] = 'Gagal mengupload file bukti.';
            $_SESSION['message_type'] = 'danger';
            header('Location: kelola_pengaduan.php');
            exit();
        }
    }
    
    // Get admin ID from session
    $admin_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1;
    
    // Update pengaduan
    if ($bukti_filename) {
        $update_query = "UPDATE pengaduan SET status = ?, tanggapan = ?, bukti_admin = ?, admin_id = ?, updated_at = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        if (!$stmt) {
            $_SESSION['message'] = 'Gagal menyiapkan query: ' . mysqli_error($conn);
            $_SESSION['message_type'] = 'danger';
            header('Location: kelola_pengaduan.php');
            exit();
        }
        mysqli_stmt_bind_param($stmt, 'sssii', $status, $tanggapan, $bukti_filename, $admin_id, $id);
    } else {
        $update_query = "UPDATE pengaduan SET status = ?, tanggapan = ?, admin_id = ?, updated_at = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        if (!$stmt) {
            $_SESSION['message'] = 'Gagal menyiapkan query: ' . mysqli_error($conn);
            $_SESSION['message_type'] = 'danger';
            header('Location: kelola_pengaduan.php');
            exit();
        }
        mysqli_stmt_bind_param($stmt, 'ssii', $status, $tanggapan, $admin_id, $id);
    }
    
    $result = mysqli_stmt_execute($stmt);
    
    if ($result && mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION['message'] = 'Status pengaduan berhasil diperbarui!';
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = 'Gagal memperbarui status pengaduan atau tidak ada perubahan.';
        $_SESSION['message_type'] = 'warning';
    }
    
    mysqli_stmt_close($stmt);
    header('Location: kelola_pengaduan.php');
    exit();
}
?>
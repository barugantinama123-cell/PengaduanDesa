<?php // Tidak boleh ada spasi/baris kosong sebelum tag ini!
// Session management harus di paling atas sebelum output apapun
// Pastikan file ini di-include sebelum ada output apapun di file lain (misal pengaduan.php)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Konfigurasi database
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'pengaduan_warga';

// Procedural mysqli connection
$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}

// Fungsi untuk membersihkan input (versi aman dan tidak duplikat)
if (!function_exists('clean_input')) {
    function clean_input($data) {
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
}

// Fungsi untuk format tanggal Indonesia
function format_tanggal($date) {
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    
    $split = explode('-', $date);
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

// Fungsi untuk upload file
function upload_file($file, $target_dir) {
    $target_file = $target_dir . basename($file["name"]);
    $uploadOk = 1;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Cek apakah file adalah gambar atau dokumen
    $allowed_types = array('jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx');
    
    if (!in_array($imageFileType, $allowed_types)) {
        return array('status' => false, 'message' => 'Hanya file JPG, JPEG, PNG, GIF, PDF, DOC, DOCX yang diperbolehkan.');
    }
    
    // Cek ukuran file (maksimal 5MB)
    if ($file["size"] > 5000000) {
        return array('status' => false, 'message' => 'Ukuran file terlalu besar. Maksimal 5MB.');
    }
    
    // Rename file dengan timestamp
    $new_filename = time() . '_' . basename($file["name"]);
    $target_file = $target_dir . $new_filename;
    
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return array('status' => true, 'filename' => $new_filename);
    } else {
        return array('status' => false, 'message' => 'Gagal mengupload file.');
    }
}

// ...existing code...

// Fungsi untuk menghitung statistik
function get_stats($conn) {
    $stats = [
        'total_pengaduan' => 0,
        'menunggu' => 0,
        'diproses' => 0,
        'selesai' => 0
    ];
    
    // Total pengaduan
    $sql = "SELECT COUNT(*) as total FROM pengaduan";
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $stats['total_pengaduan'] = mysqli_fetch_assoc($result)['total'];
        mysqli_free_result($result);
    }
    
    // Pengaduan menunggu
    $sql = "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'menunggu'";
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $stats['menunggu'] = mysqli_fetch_assoc($result)['total'];
        mysqli_free_result($result);
    }
    
    // Pengaduan diproses
    $sql = "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'diproses'";
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $stats['diproses'] = mysqli_fetch_assoc($result)['total'];
        mysqli_free_result($result);
    }
    
    // Pengaduan selesai
    $sql = "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'selesai'";
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $stats['selesai'] = mysqli_fetch_assoc($result)['total'];
        mysqli_free_result($result);
    }
    
    return $stats;
}

// ...existing code...
?>
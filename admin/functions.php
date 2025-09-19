<?php
/**
 * File: admin/kategori/functions.php
 * Fungsi-fungsi umum dan validasi untuk sistem kategori
 */

// ============= FUNGSI UMUM =============

// Function untuk sanitasi input
function sanitize_input($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($data));
}

if (!function_exists('format_tanggal')) {
    // Function untuk format tanggal
    function format_tanggal($tanggal) {
        return date('d/m/Y H:i', strtotime($tanggal));
    }
}

if (!function_exists('format_tanggal_indo')) {
    // Function untuk format tanggal Indonesia
    function format_tanggal_indo($datetime) {
        date_default_timezone_set('Asia/Jakarta');
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        $dt = strtotime($datetime);
        $tgl = date('d', $dt);
        $bln = $bulan[(int)date('m', $dt)];
        $thn = date('Y', $dt);
        $jam = date('H:i', $dt);
        return "$tgl $bln $thn $jam WIB";
    }
}

// Function untuk redirect dengan message
function redirect_with_message($url, $message, $type = 'success') {
    session_start();
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
    header("Location: $url");
    exit;
}

// Function untuk menampilkan pesan dari session
function display_message() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        $type = $_SESSION['message_type'] ?? 'success';
        
        // Clear message from session
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
        
        return [
            'message' => $message,
            'type' => $type
        ];
    }
    return false;
}

// Function untuk log aktivitas
function log_activity($message) {
    if (isset($_SESSION['admin_id'])) {
        error_log("Admin {$_SESSION['admin_id']}: $message");
    }
}

// Function untuk response JSON (untuk AJAX)
function json_response($success = true, $message = '', $data = null) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Function untuk cek apakah request adalah AJAX
function is_ajax_request() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// ============= FUNGSI VALIDASI =============

// Function untuk validasi input kategori
function validate_kategori($nama_kategori, $deskripsi = '') {
    $errors = [];
    
    if (empty($nama_kategori)) {
        $errors[] = 'Nama kategori wajib diisi!';
    } elseif (strlen($nama_kategori) < 3) {
        $errors[] = 'Nama kategori minimal 3 karakter!';
    } elseif (strlen($nama_kategori) > 100) {
        $errors[] = 'Nama kategori maksimal 100 karakter!';
    }
    
    if (strlen($deskripsi) > 255) {
        $errors[] = 'Deskripsi maksimal 255 karakter!';
    }
    
    return $errors;
}

// Function untuk validasi ID
function validate_id($id, $field_name = 'ID') {
    if (!is_numeric($id) || $id <= 0) {
        return "$field_name tidak valid!";
    }
    return false;
}

// Function untuk cek duplikasi nama kategori
function check_kategori_exists($nama_kategori, $exclude_id = null) {
    global $conn;
    
    if ($exclude_id) {
        $stmt = mysqli_prepare($conn, "SELECT id FROM kategori WHERE nama_kategori = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $nama_kategori, $exclude_id);
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM kategori WHERE nama_kategori = ?");
        mysqli_stmt_bind_param($stmt, "s", $nama_kategori);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $exists = mysqli_num_rows($result) > 0;
    
    mysqli_stmt_close($stmt);
    return $exists;
}

// Function untuk cek apakah kategori digunakan di pengaduan
function check_kategori_in_use($kategori_id) {
    global $conn;
    
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as jumlah FROM pengaduan WHERE kategori_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $kategori_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    
    mysqli_stmt_close($stmt);
    return $row['jumlah'];
}

// ============= FUNGSI DATA KATEGORI =============

// Function untuk mengambil data kategori dengan pagination dan search
function get_kategori_data($search = '', $page = 1, $limit = 10) {
    global $conn;
    
    $offset = ($page - 1) * $limit;
    
    // Query untuk menghitung total data
    $count_query = "SELECT COUNT(*) as total FROM kategori";
    $where_clause = "";
    $params = [];
    $types = "";

    if (!empty($search)) {
        $where_clause = " WHERE nama_kategori LIKE ? OR deskripsi LIKE ?";
        $search_param = "%$search%";
        $params = [$search_param, $search_param];
        $types = "ss";
    }

    $count_query .= $where_clause;
    $stmt = mysqli_prepare($conn, $count_query);
    
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    
    mysqli_stmt_execute($stmt);
    $count_result = mysqli_stmt_get_result($stmt);
    $total_data = mysqli_fetch_assoc($count_result)['total'];
    $total_pages = ceil($total_data / $limit);
    
    mysqli_stmt_close($stmt);

    // Query untuk mengambil data dengan pagination
    $main_query = "SELECT * FROM kategori" . $where_clause . " ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";

    $stmt = mysqli_prepare($conn, $main_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    
    mysqli_stmt_close($stmt);

    return [
        'data' => $data,
        'total_data' => $total_data,
        'total_pages' => $total_pages,
        'current_page' => $page,
        'limit' => $limit,
        'search' => $search
    ];
}

// Function untuk mengambil data kategori berdasarkan ID
function get_kategori_by_id($id) {
    global $conn;
    
    $stmt = mysqli_prepare($conn, "SELECT * FROM kategori WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    
    mysqli_stmt_close($stmt);
    
    return $data;
}

// Function untuk mengambil statistik kategori
function get_kategori_stats($id) {
    global $conn;
    
    // Hitung jumlah pengaduan per kategori
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as jumlah_pengaduan FROM pengaduan WHERE kategori_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $stats = mysqli_fetch_assoc($result);
    
    // Hitung berdasarkan status
    $stmt2 = mysqli_prepare($conn, "
        SELECT status, COUNT(*) as jumlah 
        FROM pengaduan 
        WHERE kategori_id = ? 
        GROUP BY status
    ");
    mysqli_stmt_bind_param($stmt2, "i", $id);
    mysqli_stmt_execute($stmt2);
    $result2 = mysqli_stmt_get_result($stmt2);
    
    $status_stats = [];
    while ($row = mysqli_fetch_assoc($result2)) {
        $status_stats[$row['status']] = $row['jumlah'];
    }
    
    mysqli_stmt_close($stmt);
    mysqli_stmt_close($stmt2);
    
    return array_merge($stats, ['status_stats' => $status_stats]);
}

// Function untuk export data kategori
function export_kategori_data($format = 'csv') {
    global $conn;
    
    $query = "SELECT id, nama_kategori, deskripsi, created_at, updated_at FROM kategori ORDER BY created_at DESC";
    $result = mysqli_query($conn, $query);
    
    if ($format === 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="kategori_' . date('Y-m-d_H-i-s') . '.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Nama Kategori', 'Deskripsi', 'Dibuat', 'Diupdate']);
        
        while ($row = mysqli_fetch_assoc($result)) {
            fputcsv($output, [
                $row['id'],
                $row['nama_kategori'],
                $row['deskripsi'] ?: '-',
                format_tanggal($row['created_at']),
                $row['updated_at'] ? format_tanggal($row['updated_at']) : '-'
            ]);
        }
        
        fclose($output);
        exit;
    }
}
?>
<?php
session_start();
require_once '../koneksi.php';

// Proses hapus pengaduan (harus di dalam blok PHP dan sebelum output HTML)
if (isset($_GET['hapus']) && is_numeric($_GET['hapus'])) {
    $hapus_id = intval($_GET['hapus']);
    // Cek apakah ada file lampiran yang harus dihapus
    $q_file = mysqli_query($conn, "SELECT file_lampiran FROM pengaduan WHERE id = $hapus_id");
    if ($q_file && $row_file = mysqli_fetch_assoc($q_file)) {
        if (!empty($row_file['file_lampiran'])) {
            $file_path = realpath(__DIR__ . '/../uploads/' . $row_file['file_lampiran']);
            if ($file_path && file_exists($file_path)) {
                @unlink($file_path);
            }
        }
    }
    // Hapus data pengaduan
    $del = mysqli_query($conn, "DELETE FROM pengaduan WHERE id = $hapus_id");
    if ($del) {
        $_SESSION['message'] = 'Pengaduan berhasil dihapus!';
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = 'Gagal menghapus pengaduan.';
        $_SESSION['message_type'] = 'danger';
    }
    header('Location: kelola_pengaduan.php');
    exit();
}

// ADD THIS: Proses update status pengaduan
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
        $upload_dir = '../uploads/bukti/';
        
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

// Validasi session dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Debug mode - remove in production
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Test koneksi database
if (!$conn) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}

// Display messages
$message = '';
$message_type = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message'], $_SESSION['message_type']);
}

// Filter variables
$filter_rt = isset($_GET['rt']) ? $_GET['rt'] : '';
$filter_rw = isset($_GET['rw']) ? $_GET['rw'] : '';
$filter_kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query with filters
$where_conditions = [];
if ($filter_rt) $where_conditions[] = "rt = '" . mysqli_real_escape_string($conn, $filter_rt) . "'";
if ($filter_rw) $where_conditions[] = "rw = '" . mysqli_real_escape_string($conn, $filter_rw) . "'";
if ($filter_kategori) $where_conditions[] = "kategori_id = '" . mysqli_real_escape_string($conn, $filter_kategori) . "'";
if ($filter_status) $where_conditions[] = "status = '" . mysqli_real_escape_string($conn, $filter_status) . "'";
if ($search) {
    $search_escaped = mysqli_real_escape_string($conn, $search);
    $where_conditions[] = "(nama_pelapor LIKE '%$search_escaped%' OR isi_pengaduan LIKE '%$search_escaped%')";
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

$query = "SELECT * FROM pengaduan $where_clause ORDER BY id ASC";
$result = mysqli_query($conn, $query);

// Get unique values for filters
$rt_options = mysqli_query($conn, "SELECT DISTINCT rt FROM pengaduan ORDER BY rt");
$rw_options = mysqli_query($conn, "SELECT DISTINCT rw FROM pengaduan ORDER BY rw");
$kategori_options = mysqli_query($conn, "SELECT DISTINCT kategori_id FROM pengaduan ORDER BY kategori_id");

$admin_name = $_SESSION['nama_lengkap'] ?? '';
if (!$admin_name && isset($_SESSION['user_id'])) {
    $admin_id = $_SESSION['user_id'];
    $admin_query = mysqli_query($conn, "SELECT nama_lengkap FROM users WHERE id = '$admin_id'");
    if ($admin_query && $admin_row = mysqli_fetch_assoc($admin_query)) {
        $admin_name = $admin_row['nama_lengkap'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengaduan - Sistem Pengaduan Warga</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-list me-2"></i>Kelola Pengaduan</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAdmin" aria-controls="navbarAdmin" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarAdmin">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="kelola_pengaduan.php"><i class="fas fa-list me-1"></i>Kelola Pengaduan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kelola_admin.php"><i class="fas fa-users me-1"></i>Kelola Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kelola_kategori.php"><i class="fas fa-tags me-1"></i>Kelola Kategori</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kepala_desa.php"><i class="fas fa-user-tie me-1"></i>Kelola Kades</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kepala_dusun.php"><i class="fas fa-user-friends me-1"></i>Kelola Kadus</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-12">
                <h2 class="mb-4"><i class="fas fa-list me-1"></i>Kelola Pengaduan Warga</h2>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="fas fa-filter me-2"></i>Filter & Pencarian</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label">RT</label>
                        <select name="rt" class="form-select">
                            <option value="">Semua RT</option>
                            <?php while($rt = mysqli_fetch_assoc($rt_options)): ?>
                                <option value="<?php echo $rt['rt']; ?>" <?php echo $filter_rt == $rt['rt'] ? 'selected' : ''; ?>>
                                    RT <?php echo $rt['rt']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">RW</label>
                        <select name="rw" class="form-select">
                            <option value="">Semua RW</option>
                            <?php while($rw = mysqli_fetch_assoc($rw_options)): ?>
                                <option value="<?php echo $rw['rw']; ?>" <?php echo $filter_rw == $rw['rw'] ? 'selected' : ''; ?>>
                                    RW <?php echo $rw['rw']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" class="form-select">
                            <option value="">Semua Kategori</option>
                            <?php while($kat = mysqli_fetch_assoc($kategori_options)):
                                $kat_id = $kat['kategori_id'];
                                $kat_q = mysqli_query($conn, "SELECT nama_kategori FROM kategori WHERE id = '$kat_id'");
                                $kat_row = mysqli_fetch_assoc($kat_q);
                                $kat_nama = $kat_row ? $kat_row['nama_kategori'] : $kat_id;
                            ?>
                                <option value="<?php echo $kat_id; ?>" <?php echo $filter_kategori == $kat_id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($kat_nama); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="menunggu" <?php echo $filter_status == 'menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                            <option value="diproses" <?php echo $filter_status == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                            <option value="selesai" <?php echo $filter_status == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                            <option value="ditolak" <?php echo $filter_status == 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Pencarian</label>
                        <input type="text" name="search" class="form-control" placeholder="Cari nama atau isi pengaduan..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-success d-block">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Export Buttons -->
        <div class="mb-3">
            <button class="btn btn-outline-success" onclick="exportToPDF()">
                <i class="fas fa-file-pdf me-2"></i>Export PDF
            </button>
            <button class="btn btn-outline-success" onclick="exportToExcel()">
                <i class="fas fa-file-excel me-2"></i>Export Excel
            </button>
        </div>

        <!-- Pengaduan Table -->
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-table me-2"></i>Daftar Pengaduan</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle responsive-table">
                        <thead class="table-success">
                            <tr>
                                <th>Tanggal</th>
                                <th>Nama</th>
                                <th class="d-none d-sm-table-cell">RT/RW</th>
                                <th class="d-none d-md-table-cell">Kategori</th>
                                <th>Status</th>
                                <th class="d-none d-lg-table-cell">Tanggapan</th>
                                <th class="d-none d-lg-table-cell">Admin</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_pelapor']); ?></td>
                                        <td class="d-none d-sm-table-cell"><?php echo $row['rt']; ?>/<?php echo $row['rw']; ?></td>
                                        <td class="d-none d-md-table-cell">
                                            <?php
                                            $kat_id = $row['kategori_id'];
                                            $kat_q = mysqli_query($conn, "SELECT nama_kategori FROM kategori WHERE id = '$kat_id'");
                                            $kat_row = mysqli_fetch_assoc($kat_q);
                                            echo $kat_row ? htmlspecialchars($kat_row['nama_kategori']) : '-';
                                            ?>
                                        </td>
                                        <td>
                                            <?php
                                            $status_class = '';
                                            switch($row['status']) {
                                                case 'menunggu': $status_class = 'warning'; break;
                                                case 'diproses': $status_class = 'info'; break;
                                                case 'selesai': $status_class = 'success'; break;
                                                case 'ditolak': $status_class = 'danger'; break;
                                                default: $status_class = 'secondary';
                                            }
                                            ?>
                                            <span class="badge bg-<?php echo $status_class; ?>">
                                                <?php echo ucfirst($row['status']); ?>
                                            </span>
                                        </td>
                                        <td class="d-none d-lg-table-cell">
                                            <?php echo $row['tanggapan'] ? htmlspecialchars(substr($row['tanggapan'], 0, 50)) . '...' : '-'; ?>
                                        </td>
                                        <td class="d-none d-lg-table-cell">
                                            <?php
                                            if (!is_null($row['admin_id'])) {
                                                $admin_id_row = intval($row['admin_id']);
                                                $admin_q = mysqli_query($conn, "SELECT nama_lengkap FROM users WHERE id = $admin_id_row");
                                                $admin_row = mysqli_fetch_assoc($admin_q);
                                                echo $admin_row ? htmlspecialchars($admin_row['nama_lengkap']) : '-';
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-row gap-2 justify-content-start align-items-center">
                                                <button class="btn btn-xs btn-primary px-1 py-0" style="font-size:0.75rem;min-width:24px;min-height:24px;" onclick="viewDetail(<?php echo $row['id']; ?>)" title="Lihat Detail">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-xs btn-warning update-status-btn px-1 py-0" style="font-size:0.75rem;min-width:24px;min-height:24px;"
                                                        data-id="<?php echo $row['id']; ?>"
                                                        data-status="<?php echo $row['status']; ?>"
                                                        data-tanggapan="<?php echo htmlspecialchars($row['tanggapan'] ?? '', ENT_QUOTES); ?>"
                                                        title="Update Status"
                                                        type="button">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-xs btn-danger px-1 py-0" style="font-size:0.75rem;min-width:24px;min-height:24px;" onclick="hapusPengaduan(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars(addslashes($row['judul_pengaduan'] ?? '')); ?>')" title="Hapus Pengaduan">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <button class="btn btn-xs btn-success px-1 py-0" style="font-size:0.75rem;min-width:24px;min-height:24px;" 
                                                        onclick="sendWhatsApp('<?php echo $row['no_telepon']; ?>', '<?php echo htmlspecialchars($row['nama_pelapor'], ENT_QUOTES); ?>')" 
                                                        title="Kirim WhatsApp">
                                                    <i class="fab fa-whatsapp"></i>
                                                </button>
                                                <a href="user_pdf.php?id=<?php echo $row['id']; ?>" target="_blank" class="btn btn-xs btn-outline-danger px-1 py-0" style="font-size:0.75rem;min-width:24px;min-height:24px;" title="Print PDF">
                                                    <i class="fas fa-file-pdf"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">Tidak ada data pengaduan</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Pengaduan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailContent">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal - FIXED VERSION -->
    <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="statusForm" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title" id="statusModalLabel">Update Status Pengaduan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="update_status" value="1">
                        <input type="hidden" name="id" id="statusId">
                        
                        <div class="mb-3">
                            <label for="currentStatusDisplay" class="form-label">Status Saat Ini</label>
                            <input type="text" id="currentStatusDisplay" class="form-control" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="statusSelect" class="form-label">Status Baru <span class="text-danger">*</span></label>
                            <select name="status" id="statusSelect" class="form-select" required>
                                <option value="">-- Pilih Status --</option>
                                <option value="menunggu">Menunggu</option>
                                <option value="diproses">Diproses</option>
                                <option value="selesai">Selesai</option>
                                <option value="ditolak">Ditolak</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="bukti" class="form-label">Upload Bukti (Opsional)</label>
                            <input type="file" name="bukti" id="bukti" class="form-control" accept=".jpg,.jpeg,.png">
                            <div class="form-text">Format: JPG, JPEG, PNG | Maksimal: 2MB</div>
                            <div id="imagePreview" style="margin-top: 10px; display: none;">
                                <img id="previewImg" src="#" alt="Preview" style="max-width: 200px; max-height: 200px; border: 1px solid #ddd; border-radius: 4px;">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="tanggapanText" class="form-label">Tanggapan</label>
                            <textarea name="tanggapan" id="tanggapanText" class="form-control" rows="4" placeholder="Masukkan tanggapan atau catatan (opsional)..."></textarea>
                            <div class="form-text">Tanggapan akan dikirim kepada pelapor</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success" id="updateBtn">
                            <i class="fas fa-save me-1"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>

    <style>
    /* Responsive table tweaks for mobile */
    @media (max-width: 575.98px) {
    .responsive-table th, .responsive-table td {
        font-size: 0.85rem;
        padding: 0.3rem 0.4rem;
    }
    .responsive-table th, .responsive-table td {
        white-space: nowrap;
    }
    }
    @media (max-width: 400px) {
    .responsive-table th, .responsive-table td {
        font-size: 0.78rem;
        padding: 0.2rem 0.2rem;
    }
    }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded - Setting up functionality');
            
            // Login success message
            <?php if (isset($_SESSION['login_success'])): ?>
            setTimeout(function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Login Berhasil!',
                    text: 'Selamat datang, <?php echo htmlspecialchars($admin_name ?: 'Admin'); ?>!',
                    timer: 3000,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            }, 500);
            <?php 
            unset($_SESSION['login_success']); 
            endif; 
            ?>

            // Session message alerts
            <?php if ($message && $message_type): ?>
            setTimeout(function() {
                let icon = 'info';
                switch('<?php echo $message_type; ?>') {
                    case 'success': icon = 'success'; break;
                    case 'danger': icon = 'error'; break;
                    case 'warning': icon = 'warning'; break;
                    default: icon = 'info';
                }
                
                Swal.fire({
                    icon: icon,
                    title: icon === 'error' ? 'Error!' : icon === 'success' ? 'Berhasil!' : 'Info',
                    text: '<?php echo addslashes($message); ?>',
                    timer: 4000,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonText: 'OK'
                });
            }, 300);
            <?php endif; ?>

            // Image preview functionality
            const buktiInput = document.getElementById('bukti');
            const imagePreview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('previewImg');
            
            if (buktiInput) {
                buktiInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            previewImg.src = e.target.result;
                            imagePreview.style.display = 'block';
                        }
                        reader.readAsDataURL(file);
                    } else {
                        imagePreview.style.display = 'none';
                    }
                });
            }
            
            // Setup event listeners for update buttons
            setTimeout(function() {
                const updateButtons = document.querySelectorAll('.update-status-btn');
                console.log('Found update buttons:', updateButtons.length);
                
                updateButtons.forEach(function(button) {
                    button.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        
                        const id = this.getAttribute('data-id');
                        const status = this.getAttribute('data-status');
                        const tanggapan = this.getAttribute('data-tanggapan') || '';
                        
                        console.log('Opening edit modal for:', {id, status, tanggapan});
                        
                        if (id && status) {
                            openEditModal(id, status, tanggapan);
                        } else {
                            console.error('Missing button data');
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Data tidak lengkap untuk membuka form edit'
                            });
                        }
                    });
                });
            }, 500);
            
            // Form submission handling
            const statusForm = document.getElementById('statusForm');
            if (statusForm) {
                statusForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const id = document.getElementById('statusId').value;
                    const status = document.getElementById('statusSelect').value;
                    
                    if (!id || !status) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Peringatan!',
                            text: 'ID dan Status harus diisi!'
                        });
                        return false;
                    }
                    
                    const submitBtn = document.getElementById('updateBtn');
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Updating...';
                    submitBtn.disabled = true;
                    
                    // Submit form naturally to PHP
                    this.submit();
                });
            }
        });

        function openEditModal(id, currentStatus, currentTanggapan) {
            console.log('Opening edit modal with:', {id, currentStatus, currentTanggapan});
            
            try {
                // Get form elements
                const statusIdInput = document.getElementById('statusId');
                const currentStatusDisplay = document.getElementById('currentStatusDisplay');
                const statusSelect = document.getElementById('statusSelect');
                const tanggapanText = document.getElementById('tanggapanText');
                const buktiInput = document.getElementById('bukti');
                const imagePreview = document.getElementById('imagePreview');
                
                if (!statusIdInput || !currentStatusDisplay || !statusSelect || !tanggapanText) {
                    throw new Error('Form elements not found');
                }
                
                // Set form values
                statusIdInput.value = id;
                currentStatusDisplay.value = currentStatus.charAt(0).toUpperCase() + currentStatus.slice(1);
                statusSelect.value = '';
                tanggapanText.value = currentTanggapan || '';
                
                // Reset file input and preview
                if (buktiInput) {
                    buktiInput.value = '';
                }
                if (imagePreview) {
                    imagePreview.style.display = 'none';
                }
                
                // Reset submit button
                const submitBtn = document.getElementById('updateBtn');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Update Status';
                    submitBtn.disabled = false;
                }
                
                // Show modal
                const statusModal = new bootstrap.Modal(document.getElementById('statusModal'));
                statusModal.show();
                
                console.log('Modal opened successfully');
                
            } catch (error) {
                console.error('Error opening modal:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Tidak dapat membuka form edit: ' + error.message
                });
            }
        }

        function viewDetail(id) {
            console.log('viewDetail called with id:', id);
            Swal.fire({
                title: 'Memuat detail...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch(`get_detail.php?id=${id}`)
                .then(response => response.text())
                .then(data => {
                    Swal.close();
                    document.getElementById('detailContent').innerHTML = data;
                    const detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
                    detailModal.show();
                })
                .catch(error => {
                    console.error('Error loading detail:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Gagal memuat detail pengaduan'
                    });
                });
        }

        function hapusPengaduan(id, judul) {
            Swal.fire({
                title: 'Konfirmasi Hapus',
                text: 'Yakin ingin menghapus pengaduan: "' + judul + '"? Data yang dihapus tidak dapat dikembalikan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Menghapus...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    window.location.href = 'kelola_pengaduan.php?hapus=' + id;
                }
            });
        }

        function sendWhatsApp(phone, name) {
            let waPhone = phone.trim();
            if (waPhone.startsWith('0')) {
                waPhone = '62' + waPhone.substring(1);
            }
            waPhone = waPhone.replace(/[^0-9]/g, '');
            const message = `Halo ${name}, pengaduan Anda telah kami terima dan sedang dalam proses penanganan. Terima kasih atas laporan yang Anda berikan.`;
            const whatsappUrl = `https://wa.me/${waPhone}?text=${encodeURIComponent(message)}`;
            window.open(whatsappUrl, '_blank');
        }

        function exportToPDF() {
            window.open('export_pdf.php?' + window.location.search.substring(1), '_blank');
        }

        function exportToExcel() {
            window.open('export_excel.php?' + window.location.search.substring(1), '_blank');
        }

        // Keep existing functions for compatibility
        function updateStatus(id, currentStatus, currentTanggapan) {
            openEditModal(id, currentStatus, currentTanggapan);
        }
    </script>
</body>
</html>
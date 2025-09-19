<?php
/**
 * File: admin/kategori/ajax.php
 * Handler AJAX untuk berbagai operasi kategori
 */

session_start();
require_once '../../koneksi.php';
require_once 'functions.php';

// Cek autentikasi admin
if (!isset($_SESSION['admin_id'])) {
    json_response(false, 'Sesi tidak valid, silakan login kembali');
}

// Pastikan request AJAX
if (!is_ajax_request()) {
    json_response(false, 'Request tidak valid');
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'detail':
        handle_detail();
        break;
        
    case 'get_data':
        handle_get_data();
        break;
        
    case 'quick_add':
        handle_quick_add();
        break;
        
    case 'check_name':
        handle_check_name();
        break;
        
    default:
        json_response(false, 'Action tidak valid');
}

// Handler untuk detail kategori
function handle_detail() {
    global $conn;
    
    // Ambil ID kategori
    $id = (int)($_GET['id'] ?? 0);
    
    // Validasi ID
    $id_error = validate_id($id, 'ID kategori');
    if ($id_error) {
        json_response(false, $id_error);
    }
    
    // Ambil data kategori
    $kategori = get_kategori_by_id($id);
    
    if (!$kategori) {
        json_response(false, 'Kategori tidak ditemukan');
    }
    
    // Ambil statistik kategori
    $stats = get_kategori_stats($id);
    
    // Ambil pengaduan terbaru dengan kategori ini (5 terakhir)
    $stmt = mysqli_prepare($conn, "
        SELECT p.id, p.judul, p.status, p.created_at, w.nama as nama_warga 
        FROM pengaduan p 
        JOIN warga w ON p.warga_id = w.id 
        WHERE p.kategori_id = ? 
        ORDER BY p.created_at DESC 
        LIMIT 5
    ");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $pengaduan_result = mysqli_stmt_get_result($stmt);
    
    $pengaduan_terbaru = [];
    while ($row = mysqli_fetch_assoc($pengaduan_result)) {
        $pengaduan_terbaru[] = $row;
    }
    
    mysqli_stmt_close($stmt);
    
    // Format data untuk response
    $response_data = [
        'kategori' => [
            'id' => $kategori['id'],
            'nama_kategori' => $kategori['nama_kategori'],
            'deskripsi' => $kategori['deskripsi'],
            'created_at' => format_tanggal($kategori['created_at']),
            'updated_at' => $kategori['updated_at'] ? format_tanggal($kategori['updated_at']) : null
        ],
        'stats' => $stats,
        'pengaduan_terbaru' => $pengaduan_terbaru
    ];
    
    // Generate HTML untuk modal detail
    $html = generate_detail_html($response_data);
    
    json_response(true, 'Detail berhasil dimuat', ['html' => $html]);
}

// Handler untuk get data dengan pagination
function handle_get_data() {
    $search = sanitize_input($_GET['search'] ?? '');
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 10);
    
    $result = get_kategori_data($search, $page, $limit);
    json_response(true, 'Data berhasil dimuat', $result);
}

// Handler untuk quick add kategori
function handle_quick_add() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(false, 'Metode request tidak valid');
    }
    
    $nama_kategori = sanitize_input($_POST['nama_kategori'] ?? '');
    $deskripsi = sanitize_input($_POST['deskripsi'] ?? '');
    
    // Validasi input
    $validation_errors = validate_kategori($nama_kategori, $deskripsi);
    
    if (!empty($validation_errors)) {
        json_response(false, implode('<br>', $validation_errors));
    }
    
    // Cek duplikasi
    if (check_kategori_exists($nama_kategori)) {
        json_response(false, 'Nama kategori sudah ada!');
    }
    
    // Insert data
    global $conn;
    $stmt = mysqli_prepare($conn, "INSERT INTO kategori (nama_kategori, deskripsi, created_at) VALUES (?, ?, NOW())");
    mysqli_stmt_bind_param($stmt, "ss", $nama_kategori, $deskripsi);
    
    if (mysqli_stmt_execute($stmt)) {
        $new_id = mysqli_insert_id($conn);
        log_activity("menambah kategori via quick add: $nama_kategori (ID: $new_id)");
        mysqli_stmt_close($stmt);
        
        json_response(true, 'Kategori berhasil ditambahkan!', [
            'id' => $new_id,
            'nama_kategori' => $nama_kategori,
            'deskripsi' => $deskripsi
        ]);
    } else {
        mysqli_stmt_close($stmt);
        json_response(false, 'Gagal menambah kategori: ' . mysqli_error($conn));
    }
}

// Handler untuk cek nama kategori (real-time validation)
function handle_check_name() {
    $nama_kategori = sanitize_input($_GET['nama'] ?? '');
    $exclude_id = (int)($_GET['exclude_id'] ?? 0);
    
    if (empty($nama_kategori)) {
        json_response(true, 'Nama kategori kosong');
    }
    
    $exists = check_kategori_exists($nama_kategori, $exclude_id > 0 ? $exclude_id : null);
    
    if ($exists) {
        json_response(false, 'Nama kategori sudah digunakan', ['available' => false]);
    } else {
        json_response(true, 'Nama kategori tersedia', ['available' => true]);
    }
}

// Function untuk generate HTML detail modal
function generate_detail_html($data) {
    $kategori = $data['kategori'];
    $stats = $data['stats'];
    $pengaduan = $data['pengaduan_terbaru'];
    
    ob_start();
    ?>
    <div class="row">
        <div class="col-md-6">
            <h6 class="fw-bold text-primary">Informasi Kategori</h6>
            <table class="table table-sm table-borderless">
                <tr>
                    <td width="40%">ID</td>
                    <td>: <?= $kategori['id'] ?></td>
                </tr>
                <tr>
                    <td>Nama Kategori</td>
                    <td>: <strong><?= htmlspecialchars($kategori['nama_kategori']) ?></strong></td>
                </tr>
                <tr>
                    <td>Deskripsi</td>
                    <td>: <?= $kategori['deskripsi'] ? htmlspecialchars($kategori['deskripsi']) : '<em class="text-muted">Tidak ada deskripsi</em>' ?></td>
                </tr>
                <tr>
                    <td>Dibuat</td>
                    <td>: <?= $kategori['created_at'] ?></td>
                </tr>
                <?php if ($kategori['updated_at']): ?>
                <tr>
                    <td>Diupdate</td>
                    <td>: <?= $kategori['updated_at'] ?></td>
                </tr>
                <?php endif; ?>
            </table>
        </div>
        
        <div class="col-md-6">
            <h6 class="fw-bold text-success">Statistik Penggunaan</h6>
            <div class="card border-success">
                <div class="card-body">
                    <h4 class="text-success mb-1"><?= $stats['jumlah_pengaduan'] ?></h4>
                    <small class="text-muted">Total Pengaduan</small>
                    
                    <?php if (!empty($stats['status_stats'])): ?>
                    <hr class="my-2">
                    <small class="text-muted d-block mb-1">Berdasarkan Status:</small>
                    <?php foreach ($stats['status_stats'] as $status => $jumlah): ?>
                        <?php
                        $badge_class = match($status) {
                            'pending' => 'warning',
                            'proses' => 'info',
                            'selesai' => 'success',
                            'ditolak' => 'danger',
                            default => 'secondary'
                        };
                        ?>
                        <span class="badge bg-<?= $badge_class ?> me-1"><?= ucfirst($status) ?>: <?= $jumlah ?></span>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php if (!empty($pengaduan)): ?>
    <hr>
    <h6 class="fw-bold text-info">Pengaduan Terbaru (5 Terakhir)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Judul</th>
                    <th>Warga</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pengaduan as $p): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td><?= htmlspecialchars($p['judul']) ?></td>
                    <td><?= htmlspecialchars($p['nama_warga']) ?></td>
                    <td>
                        <?php
                        $badge_class = match($p['status']) {
                            'pending' => 'warning',
                            'proses' => 'info',
                            'selesai' => 'success',
                            'ditolak' => 'danger',
                            default => 'secondary'
                        };
                        ?>
                        <span class="badge bg-<?= $badge_class ?>"><?= ucfirst($p['status']) ?></span>
                    </td>
                    <td><small><?= format_tanggal($p['created_at']) ?></small></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <hr>
    <div class="text-center py-3 text-muted">
        <i class="fas fa-inbox fa-2x mb-2"></i>
        <p>Belum ada pengaduan dengan kategori ini</p>
    </div>
    <?php endif; ?>
    
    <?php
    return ob_get_clean();
}
?>
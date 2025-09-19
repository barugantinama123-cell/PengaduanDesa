<?php
session_start();
require_once '../koneksi.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<div class='alert alert-danger'>Akses ditolak! Silakan login terlebih dahulu.</div>";
    exit();
}

// Check user role and set permissions
$is_kepala_dusun = in_array($_SESSION['role'], ['kepala_dusun_1', 'kepala_dusun_2', 'kepala_dusun_3', 'kepala_dusun_4']);
$is_admin = $_SESSION['role'] === 'admin';

if (!$is_kepala_dusun && !$is_admin) {
    echo "<div class='alert alert-danger'>Akses ditolak! Role tidak memiliki izin.</div>";
    exit();
}

// Validate ID parameter
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<div class='alert alert-danger'>ID pengaduan tidak valid!</div>";
    exit();
}

$id = intval($_GET['id']);

// For kepala dusun, determine which RW they manage
$rw_condition = '';
if ($is_kepala_dusun) {
    $rw_list = [];
    if (isset($_SESSION['rw_list'])) {
        $rw_list = $_SESSION['rw_list'];
    } else {
        // Fallback if session rw_list doesn't exist
        switch ($_SESSION['role']) {
            case 'kepala_dusun_1':
                $rw_list = ['01', '02', '03'];
                break;
            case 'kepala_dusun_2':
                $rw_list = ['04', '05', '06'];
                break;
            case 'kepala_dusun_3':
                $rw_list = ['07', '08', '10'];
                break;
            case 'kepala_dusun_4':
                $rw_list = ['09', '11', '12'];
                break;
        }
        $_SESSION['rw_list'] = $rw_list;
    }
    $rw_condition = "AND p.rw IN ('" . implode("','", $rw_list) . "')";
}

// Get pengaduan detail with authorization check
$query = "SELECT p.*, k.nama_kategori, u.nama_lengkap as admin_nama 
          FROM pengaduan p 
          LEFT JOIN kategori k ON p.kategori_id = k.id 
          LEFT JOIN users u ON p.admin_id = u.id 
          WHERE p.id = ? " . $rw_condition;

$stmt = mysqli_prepare($conn, $query);
if (!$stmt) {
    echo "<div class='alert alert-danger'>Terjadi kesalahan pada sistem!</div>";
    exit();
}

mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    if ($is_kepala_dusun) {
        echo "<div class='alert alert-danger'>Pengaduan tidak ditemukan atau Anda tidak berwenang mengaksesnya!</div>";
    } else {
        echo "<div class='alert alert-danger'>Pengaduan tidak ditemukan.</div>";
    }
    exit();
}

$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Status badge class
$status_class = '';
$status_text = '';
switch($row['status']) {
    case 'menunggu': 
        $status_class = 'warning'; 
        $status_text = 'Menunggu';
        break;
    case 'diproses': 
        $status_class = 'info'; 
        $status_text = 'Diproses';
        break;
    case 'selesai': 
        $status_class = 'success'; 
        $status_text = 'Selesai';
        break;
    case 'ditolak': 
        $status_class = 'danger'; 
        $status_text = 'Ditolak';
        break;
    default: 
        $status_class = 'secondary';
        $status_text = ucfirst($row['status']);
}

// Function to check if address contains Linggar area keywords
function isLinggarResident($alamat) {
    $linggar_areas = [
        'Cipasir', 'Rancapait', 'Cangkuang', 'Kalapa Dua', 'Jambuleutik',
        'Babakan Cereme', 'Bojong Kalong', 'Cihaur', 'Cikijing', 'Nyalindung',
        'Warung Cina', 'Depok', 'Bojong Peundeuy', 'Kawungluwuk', 'Pagaden'
    ];
    
    $alamat_lower = strtolower($alamat);
    
    foreach ($linggar_areas as $area) {
        if (strpos($alamat_lower, strtolower($area)) !== false) {
            return true;
        }
    }
    
    return false;
}

// Determine domicile status
$is_linggar_resident = isLinggarResident($row['alamat'] ?? '');
$domicile_class = $is_linggar_resident ? 'success' : 'warning';
$domicile_text = $is_linggar_resident ? 'Warga Linggar Asli' : 'Bukan Warga Linggar Asli';
?>

<div class="container-fluid">
    <?php if ($is_kepala_dusun): ?>
    <!-- Header Info Kepala Dusun -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></strong> - 
                Mengelola RW: <?php echo implode(', ', $rw_list); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</script>
    
    <div class="row">
        <div class="col-md-6">
            <?php if ($is_kepala_dusun): ?>
            <h6 class="text-primary"><i class="fas fa-user me-2"></i>Data Pelapor</h6>
            <table class="table table-borderless table-sm">
                <tr>
                    <td width="120"><strong>NIK</strong></td>
                    <td>: <?php echo htmlspecialchars($row['nik'] ?? '-'); ?></td>
                </tr>
                <tr>
                    <td><strong>Nama</strong></td>
                    <td>: <?php echo htmlspecialchars($row['nama_pelapor']); ?></td>
                </tr>
                <tr>
                    <td><strong>No. Telepon</strong></td>
                    <td>: <?php echo htmlspecialchars($row['no_telepon']); ?></td>
                </tr>
                <tr>
                    <td><strong>Alamat</strong></td>
                    <td>: <?php echo htmlspecialchars($row['alamat']); ?></td>
                </tr>
                <tr>
                    <td><strong>RT/RW</strong></td>
                    <td>: <?php echo $row['rt']; ?>/<?php echo $row['rw']; ?></td>
                </tr>
            </table>
            <?php else: ?>
            <div class="card mb-3">
                <div class="card-header bg-success text-white fw-bold">
                    Informasi Pelapor
                </div>
                <div class="card-body">
                    <div class="mb-2"><strong>NIK Pelapor:</strong> <?php echo htmlspecialchars($row['nik'] ?? '-'); ?></div>
                    <div class="mb-2"><strong>Nama Pelapor:</strong> <?php echo htmlspecialchars($row['nama_pelapor'] ?? '-'); ?></div>
                    <div class="mb-2"><strong>Alamat:</strong> <?php echo htmlspecialchars($row['alamat'] ?? '-'); ?></div>
                    <div class="mb-2"><strong>RT/RW:</strong> <?php echo htmlspecialchars($row['rt'] ?? '-'); ?> / <?php echo htmlspecialchars($row['rw'] ?? '-'); ?></div>
                    <div class="mb-2"><strong>No. Telepon:</strong> <?php echo htmlspecialchars($row['no_telepon'] ?? '-'); ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="col-md-6">
            <?php if ($is_kepala_dusun): ?>
            <h6 class="text-primary"><i class="fas fa-file-alt me-2"></i>Data Pengaduan</h6>
            <table class="table table-borderless table-sm">
                <tr>
                    <td width="120"><strong>Nomor</strong></td>
                    <td>: <?php echo htmlspecialchars($row['nomor_pengaduan'] ?? '-'); ?></td>
                </tr>
                <tr>
                    <td><strong>Kategori</strong></td>
                    <td>: <?php echo htmlspecialchars($row['nama_kategori'] ?? '-'); ?></td>
                </tr>
                <tr>
                    <td><strong>Tanggal</strong></td>
                    <td>: <?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                </tr>
                <tr>
                    <td><strong>Status</strong></td>
                    <td>: 
                        <span class="badge bg-<?php echo $status_class; ?>">
                            <?php echo $status_text; ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td><strong>Diupdate</strong></td>
                    <td>: <?php echo $row['updated_at'] ? date('d/m/Y H:i', strtotime($row['updated_at'])) : '-'; ?></td>
                </tr>
                <tr>
                    <td><strong>Keterangan Domisili</strong></td>
                    <td>: 
                        <span class="badge bg-<?php echo $domicile_class; ?>">
                            <?php echo $domicile_text; ?>
                        </span>
                    </td>
                </tr>
            </table>
            <?php else: ?>
            <h6 class="fw-bold">Detail Pengaduan</h6>
            <table class="table table-borderless mb-3">
                <tr>
                    <td width="150"><strong>No. Pengaduan:</strong></td>
                    <td><?php echo $row['nomor_pengaduan']; ?></td>
                </tr>
                <tr>
                    <td><strong>Tanggal:</strong></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                </tr>
                <tr>
                    <td><strong>Kategori:</strong></td>
                    <td><?php echo $row['nama_kategori'] ? htmlspecialchars($row['nama_kategori']) : '-'; ?></td>
                </tr>
                <tr>
                    <td><strong>Judul:</strong></td>
                    <td><?php echo htmlspecialchars($row['judul_pengaduan']); ?></td>
                </tr>
                <tr>
                    <td><strong>Status:</strong></td>
                    <td>
                        <span class="badge bg-<?php echo $status_class; ?>">
                            <?php echo $status_text; ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td><strong>Keterangan Domisili:</strong></td>
                    <td>
                        <span class="badge bg-<?php echo $domicile_class; ?>">
                            <?php echo $domicile_text; ?>
                        </span>
                    </td>
                </tr>
            </table>
            <?php endif; ?>
        </div>
    </div>
    
    <hr>
    
    <?php if ($is_kepala_dusun): ?>
    <div class="row">
        <div class="col-12">
            <h6 class="text-primary"><i class="fas fa-clipboard-list me-2"></i>Judul Pengaduan</h6>
            <p class="bg-light p-2 rounded"><?php echo htmlspecialchars($row['judul_pengaduan'] ?? '-'); ?></p>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-12">
            <h6 class="<?php echo $is_kepala_dusun ? 'text-primary' : 'fw-bold'; ?>">
                <?php if ($is_kepala_dusun): ?>
                    <i class="fas fa-comment-alt me-2"></i>Isi Pengaduan
                <?php else: ?>
                    Isi Pengaduan
                <?php endif; ?>
            </h6>
            <div class="<?php echo $is_kepala_dusun ? 'bg-light p-3 rounded' : 'border p-3 mb-3 bg-light'; ?>" <?php if ($is_kepala_dusun): ?>style="max-height: 200px; overflow-y: auto;"<?php endif; ?>>
                <?php echo nl2br(htmlspecialchars($row['isi_pengaduan'])); ?>
            </div>
        </div>
    </div>
    
    <?php if (!empty($row['file_lampiran'])): ?>
    <div class="row mt-3">
        <div class="col-12">
            <h6 class="<?php echo $is_kepala_dusun ? 'text-primary' : 'fw-bold'; ?>">
                <?php if ($is_kepala_dusun): ?>
                    <i class="fas fa-paperclip me-2"></i>Lampiran
                <?php else: ?>
                    File Lampiran
                <?php endif; ?>
            </h6>
            <div class="<?php echo $is_kepala_dusun ? 'border rounded p-2' : 'mb-3'; ?>">
                <?php 
                $file_path = '../uploads/' . $row['file_lampiran'];
                $file_extension = strtolower(pathinfo($row['file_lampiran'], PATHINFO_EXTENSION));
                
                // Validate file exists
                if (file_exists($file_path)):
                ?>
                
                <?php if ($is_kepala_dusun): ?>
                    <?php if (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                        <img src="<?php echo htmlspecialchars($file_path); ?>" alt="Lampiran" class="img-fluid" style="max-height: 300px;">
                    <?php else: ?>
                        <p><i class="fas fa-file me-2"></i><?php echo htmlspecialchars($row['file_lampiran']); ?></p>
                    <?php endif; ?>
                    
                    <div class="mt-2">
                        <a href="<?php echo htmlspecialchars($file_path); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-external-link-alt me-1"></i>Buka File
                        </a>
                        <a href="<?php echo htmlspecialchars($file_path); ?>" download class="btn btn-sm btn-outline-success">
                            <i class="fas fa-download me-1"></i>Unduh File
                        </a>
                    </div>
                <?php else: ?>
                    <?php
                    $file_lampiran_safe = rawurlencode($row['file_lampiran']);
                    $file_lampiran_label = htmlspecialchars($row['file_lampiran']);
                    ?>
                    <div style="width:100%; max-width:400px; display:flex; flex-direction:column; align-items:flex-start;">
                        <?php if (in_array($file_extension, ['jpg','jpeg','png','gif'])): ?>
                            <img src="<?php echo $file_path; ?>" alt="Lampiran" class="img-fluid mb-2" style="max-height:300px; border:1px solid #ddd; display:block; width:auto; margin-bottom:10px;" />
                            <a href="<?php echo $file_path; ?>" 
                               target="_blank" 
                               class="btn btn-outline-primary btn-sm" download="<?php echo $file_lampiran_label; ?>">
                                <i class="fas fa-download me-1"></i>Download File
                            </a>
                        <?php elseif ($file_extension === 'pdf'): ?>
                            <embed src="<?php echo $file_path; ?>" type="application/pdf" width="100%" height="400px" style="border:1px solid #ddd; margin-bottom:10px; display:block;" />
                            <a href="<?php echo $file_path; ?>" 
                               target="_blank" 
                               class="btn btn-outline-primary btn-sm" download="<?php echo $file_lampiran_label; ?>">
                                <i class="fas fa-download me-1"></i>Download File
                            </a>
                        <?php else: ?>
                            <div class="mb-2 text-muted"><i class="fas fa-file me-1"></i>File tidak dapat dipreview</div>
                            <a href="<?php echo $file_path; ?>" 
                               target="_blank" 
                               class="btn btn-outline-primary btn-sm" download="<?php echo $file_lampiran_label; ?>">
                                <i class="fas fa-download me-1"></i>Download File
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        File lampiran tidak ditemukan: <?php echo htmlspecialchars($row['file_lampiran']); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($row['bukti_admin'])): ?>
    <div class="row mt-3">
        <div class="col-12">
            <h6 class="<?php echo $is_kepala_dusun ? 'text-primary' : 'fw-bold'; ?>">
                <?php if ($is_kepala_dusun): ?>
                    <i class="fas fa-camera me-2"></i>Bukti dari Admin
                <?php else: ?>
                    Bukti Penanganan Admin
                <?php endif; ?>
            </h6>
            <div class="<?php echo $is_kepala_dusun ? 'border rounded p-2' : 'mb-3'; ?>">
                <?php 
                $bukti_path = '../uploads/bukti/' . $row['bukti_admin'];
                
                // Validate bukti file exists
                if (file_exists($bukti_path)):
                ?>
                    <?php if ($is_kepala_dusun): ?>
                        <img src="<?php echo htmlspecialchars($bukti_path); ?>" alt="Bukti Admin" class="img-fluid" style="max-height: 300px;">
                        <div class="mt-2">
                            <a href="<?php echo htmlspecialchars($bukti_path); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-external-link-alt me-1"></i>Buka Bukti
                            </a>
                            <a href="<?php echo htmlspecialchars($bukti_path); ?>" download class="btn btn-sm btn-outline-success">
                                <i class="fas fa-download me-1"></i>Unduh Bukti
                            </a>
                        </div>
                    <?php else: ?>
                        <?php
                        $bukti_admin_safe = rawurlencode($row['bukti_admin']);
                        $bukti_admin_label = htmlspecialchars($row['bukti_admin']);
                        $bukti_ext = strtolower(pathinfo($row['bukti_admin'], PATHINFO_EXTENSION));
                        ?>
                        <div class="card shadow-sm" style="max-width:400px;">
                            <div class="card-body d-flex flex-column align-items-center">
                                <?php if (in_array($bukti_ext, ['jpg','jpeg','png','gif'])): ?>
                                    <img src="<?php echo $bukti_path; ?>" alt="Bukti Admin" class="img-fluid mb-2" style="max-height:220px; border-radius:10px; border:1px solid #ddd;" />
                                    <a href="<?php echo $bukti_path; ?>" target="_blank" class="btn btn-outline-success btn-sm w-100" download="<?php echo $bukti_admin_label; ?>">
                                        <i class="fas fa-download me-1"></i>Download Bukti
                                    </a>
                                <?php elseif ($bukti_ext === 'pdf'): ?>
                                    <embed src="<?php echo $bukti_path; ?>" type="application/pdf" width="100%" height="220px" style="border-radius:10px; border:1px solid #ddd; margin-bottom:10px; display:block;" />
                                    <a href="<?php echo $bukti_path; ?>" target="_blank" class="btn btn-outline-success btn-sm w-100" download="<?php echo $bukti_admin_label; ?>">
                                        <i class="fas fa-download me-1"></i>Download Bukti
                                    </a>
                                <?php else: ?>
                                    <div class="mb-2 text-muted"><i class="fas fa-file me-1"></i>Bukti tidak dapat dipreview</div>
                                    <a href="<?php echo $bukti_path; ?>" target="_blank" class="btn btn-outline-success btn-sm w-100" download="<?php echo $bukti_admin_label; ?>">
                                        <i class="fas fa-download me-1"></i>Download Bukti
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        File bukti tidak ditemukan: <?php echo htmlspecialchars($row['bukti_admin']); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($row['tanggapan'])): ?>
    <div class="row mt-3">
        <div class="col-12">
            <h6 class="<?php echo $is_kepala_dusun ? 'text-primary' : 'fw-bold'; ?>">
                <?php if ($is_kepala_dusun): ?>
                    <i class="fas fa-reply me-2"></i>Tanggapan
                <?php else: ?>
                    Tanggapan Admin
                <?php endif; ?>
            </h6>
            <div class="bg-info bg-opacity-10 p-3 rounded <?php echo $is_kepala_dusun ? 'border-start border-info border-3' : ''; ?>">
                <?php echo nl2br(htmlspecialchars($row['tanggapan'])); ?>
                <?php if ($row['admin_nama'] && $is_kepala_dusun): ?>
                    <div class="mt-2">
                        <small class="text-muted">
                            <i class="fas fa-user me-1"></i>Ditanggapi oleh: <strong><?php echo htmlspecialchars($row['admin_nama']); ?></strong>
                            <?php if ($row['updated_at']): ?>
                                <br><i class="fas fa-clock me-1"></i>Pada: <?php echo date('d/m/Y H:i', strtotime($row['updated_at'])); ?>
                            <?php endif; ?>
                        </small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($is_admin): ?>
    <div class="row mt-3">
        <div class="col-12">
            <h6 class="fw-bold">Informasi Penanganan</h6>
            <table class="table table-borderless">
                <tr>
                    <td width="150"><strong>Admin:</strong></td>
                    <td><?php echo $row['admin_nama'] ? htmlspecialchars($row['admin_nama']) : 'Belum ditangani'; ?></td>
                </tr>
                <tr>
                    <td><strong>Terakhir Update:</strong></td>
                    <td><?php echo $row['updated_at'] ? date('d/m/Y H:i', strtotime($row['updated_at'])) : 'Belum ada update'; ?></td>
                </tr>
            </table>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if ($is_kepala_dusun): ?>
    <!-- Action Buttons for Kepala Dusun -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="d-flex gap-2 flex-wrap">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Kembali ke Daftar
                </a>
                
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if ($is_kepala_dusun): ?>
<!-- Modal untuk Forward ke Admin -->
<div class="modal fade" id="forwardModal" tabindex="-1" aria-labelledby="forwardModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="forwardModalLabel">Teruskan ke Admin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="forward_pengaduan.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="pengaduan_id" value="<?php echo $id; ?>">
                    <div class="mb-3">
                        <label for="catatan" class="form-label">Catatan untuk Admin</label>
                        <textarea class="form-control" id="catatan" name="catatan" rows="4" placeholder="Berikan catatan atau rekomendasi untuk admin..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="keterangan_domisili" class="form-label">Keterangan Domisili</label>
                        <select class="form-select" id="keterangan_domisili" name="keterangan_domisili">
                            <option value="<?php echo $is_linggar_resident ? 'warga_asli' : 'bukan_warga_asli'; ?>" selected>
                                <?php echo $domicile_text; ?>
                            </option>
                            <option value="warga_asli">Warga Linggar Asli</option>
                            <option value="bukan_warga_asli">Bukan Warga Linggar Asli</option>
                        </select>
                        <div class="form-text">Status domisili berdasarkan alamat: <strong><?php echo $domicile_text; ?></strong></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-paper-plane me-1"></i>Teruskan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<?php endif; ?>

<style>
@media print {
    .btn, .modal, .d-flex {
        display: none !important;
    }
    
    .container-fluid {
        padding: 0 !important;
    }
    
    .alert {
        border: 1px solid #ddd !important;
        background: #f8f9fa !important;
        color: #000 !important;
    }
}

.timeline-item {
    position: relative;
    padding-left: 1rem;
    border-left: 2px solid #dee2e6;
}

.timeline-item::before {
    content: '';
    position: absolute;
    left: -6px;
    top: 8px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #28a745;
    border: 2px solid #fff;
    box-shadow: 0 0 0 2px #dee2e6;
}

.timeline-item:last-child {
    border-left: none;
}

/* Custom styling for domicile badge */
.badge.bg-success {
    background-color: #198754 !important;
}

.badge.bg-warning {
    background-color: #ffc107 !important;
    color: #000 !important;
}
</style>

<script>
<?php if ($is_kepala_dusun): ?>
// Auto refresh setiap 30 detik untuk update status
setInterval(function() {
    // Hanya refresh jika halaman masih aktif
    if (document.visibilityState === 'visible') {
        location.reload();
    }
}, 30000);

// Konfirmasi sebelum forward atau komentar
document.addEventListener('DOMContentLoaded', function() {
    const forwardForm = document.querySelector('#forwardModal form');
    const commentForm = document.querySelector('#commentModal form');
    
    if (forwardForm) {
        forwardForm.addEventListener('submit', function(e) {
            if (!confirm('Yakin ingin meneruskan pengaduan ini ke admin?')) {
                e.preventDefault();
            }
        });
    }
    
    if (commentForm) {
        commentForm.addEventListener('submit', function(e) {
            const komentar = document.getElementById('komentar').value.trim();
            if (komentar === '') {
                e.preventDefault();
                alert('Komentar tidak boleh kosong!');
            }
        });
    }
});
<?php endif; ?>

// Function to show domicile information tooltip
function showDomicileInfo() {
    const domicileBadge = document.querySelector('.badge.bg-success, .badge.bg-warning');
    if (domicileBadge) {
        domicileBadge.setAttribute('title', 'Status berdasarkan alamat yang mengandung nama daerah Linggar');
        domicileBadge.setAttribute('data-bs-toggle', 'tooltip');
    }
}

// Initialize tooltips on page load
document.addEventListener('DOMContentLoaded', function() {
    showDomicileInfo();
    
    // Initialize Bootstrap tooltips if available
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
});
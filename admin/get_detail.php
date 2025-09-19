<?php
session_start();
include '../koneksi.php';

// Check if admin is logged in (standar baru)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo '<div class="alert alert-danger">Akses ditolak. Silakan login terlebih dahulu.</div>';
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    echo '<div class="alert alert-danger">ID pengaduan tidak valid.</div>';
    exit();
}

// Get pengaduan detail with JOIN to kategori table

$query = "SELECT p.*, k.nama_kategori, u.nama_lengkap as admin_nama 
          FROM pengaduan p 
          LEFT JOIN kategori k ON p.kategori_id = k.id 
          LEFT JOIN users u ON p.admin_id = u.id 
          WHERE p.id = ?";

$stmt = mysqli_prepare($conn, $query);
if (!$stmt) {
    echo '<div class="alert alert-danger">Error sistem: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    exit();
}

mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    echo '<div class="alert alert-danger">Pengaduan tidak ditemukan.</div>';
    exit();
}

$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Status badge class
$status_class = '';
switch($row['status']) {
    case 'menunggu': $status_class = 'warning'; break;
    case 'diproses': $status_class = 'info'; break;
    case 'selesai': $status_class = 'success'; break;
    case 'ditolak': $status_class = 'danger'; break;
    default: $status_class = 'secondary';
}
?>

<div class="row">
    <div class="col-12">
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
                        <?php echo ucfirst($row['status']); ?>
                    </span>
                </td>
            </tr>
        </table>

        <h6 class="fw-bold">Isi Pengaduan</h6>
        <div class="border p-3 mb-3 bg-light">
            <?php echo nl2br(htmlspecialchars($row['isi_pengaduan'])); ?>
        </div>

        <?php if (!empty($row['file_lampiran'])): ?>
        <h6 class="fw-bold">File Lampiran</h6>
        <div class="mb-3">
            <?php
            $file_lampiran_safe = rawurlencode($row['file_lampiran']);
            $file_lampiran_label = htmlspecialchars($row['file_lampiran']);
            $file_path = '../uploads/' . $file_lampiran_safe;
            $ext = strtolower(pathinfo($row['file_lampiran'], PATHINFO_EXTENSION));
            ?>
            <div style="width:100%; max-width:400px; display:flex; flex-direction:column; align-items:flex-start;">
                <?php if (in_array($ext, ['jpg','jpeg','png','gif'])): ?>
                    <img src="<?php echo $file_path; ?>" alt="Lampiran" class="img-fluid mb-2" style="max-height:300px; border:1px solid #ddd; display:block; width:auto; margin-bottom:10px;" />
                    <a href="<?php echo $file_path; ?>" 
                       target="_blank" 
                       class="btn btn-outline-primary btn-sm" download="<?php echo $file_lampiran_label; ?>">
                        <i class="fas fa-download me-1"></i>Download File
                    </a>
                <?php elseif ($ext === 'pdf'): ?>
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
        </div>
        <?php endif; ?>

        <?php if (!empty($row['bukti_admin'])): ?>
        <h6 class="fw-bold">Bukti Penanganan Admin</h6>
        <div class="mb-3">
            <?php
            $bukti_admin_safe = rawurlencode($row['bukti_admin']);
            $bukti_admin_label = htmlspecialchars($row['bukti_admin']);
            $bukti_path = '../uploads/bukti/' . $bukti_admin_safe;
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
        </div>
        <?php endif; ?>

        <?php if (!empty($row['tanggapan'])): ?>
        <h6 class="fw-bold">Tanggapan Admin</h6>
        <div class="border p-3 mb-3 bg-info bg-opacity-10">
            <?php echo nl2br(htmlspecialchars($row['tanggapan'])); ?>
        </div>
        <?php endif; ?>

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
<?php
session_start();
require_once '../koneksi.php';
require_once 'functions.php';

// Cek autentikasi admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Ambil dan tampilkan pesan dari session
$message_data = display_message();

// Ambil data untuk tampilan
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;

$data_result = get_kategori_data($search, $page, $limit);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Sistem Pengaduan Warga</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-tags me-1"></i>Kelola Kategori</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAdmin">
                <span class="navbar-toggler-icon"></span>
            </button>
             <div class="collapse navbar-collapse" id="navbarAdmin">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kelola_pengaduan.php"><i class="fas fa-list me-1"></i>Kelola Pengaduan</a>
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
                        <a class="nav-link active" href="kepala_dusun.php"><i class="fas fa-user-friends me-1"></i>Kelola Kadus</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-tags me-2"></i>Kelola Kategori</h2>
                <div class="badge bg-info fs-6">Total: <?= $data_result['total_data'] ?> kategori</div>
            </div>

            <?php if ($message_data): ?>
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: '<?= $message_data['type'] === 'success' ? 'success' : 'error' ?>',
                        title: '<?= $message_data['type'] === 'success' ? 'Berhasil' : 'Gagal' ?>',
                        html: '<?= addslashes($message_data['message']) ?>',
                        confirmButtonColor: '<?= $message_data['type'] === 'success' ? '#16a34a' : '#ef4444' ?>',
                        timer: 3000,
                        timerProgressBar: true
                    });
                });
                </script>
            <?php endif; ?>

            <div class="card">
                <div class="card-header bg-success text-white">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h5 class="mb-0"><i class="fas fa-list me-1"></i>Daftar Kategori</h5>
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="btn-group">
                                <button class="btn btn-light btn-sm" onclick="showTambahModal()">
                                    <i class="fas fa-plus me-1"></i>Tambah Kategori
                                </button>
                                <button class="btn btn-outline-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-cog"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="#" onclick="refreshData()">
                                        <i class="fas fa-refresh me-1"></i>Refresh Data
                                    </a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Form Pencarian -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <form method="GET" class="d-flex">
                                <input type="text" name="search" class="form-control me-2" 
                                       placeholder="Cari kategori..." value="<?= htmlspecialchars($search) ?>">
                                <button type="submit" class="btn btn-outline-success">
                                    <i class="fas fa-search"></i>
                                </button>
                                <?php if (!empty($search)): ?>
                                <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-outline-secondary ms-1">
                                    <i class="fas fa-times"></i>
                                </a>
                                <?php endif; ?>
                            </form>
                        </div>
                        <div class="col-md-6 text-end">
                            <small class="text-muted">
                                Menampilkan <?= count($data_result['data']) ?> dari <?= $data_result['total_data'] ?> kategori
                            </small>
                        </div>
                    </div>

                    <?php if (!empty($data_result['data'])): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead class="table-success">
                                <tr>
                                    <th style="width:60px;">No</th>
                                    <th>Nama Kategori</th>
                                    <th>Deskripsi</th>
                                    <th style="width:130px;">Dibuat</th>
                                    <th style="width:120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php 
                            $no = (($page - 1) * $limit) + 1; 
                            foreach ($data_result['data'] as $row): 
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($row['nama_kategori']) ?></strong>
                                    </td>
                                    <td>
                                        <?= !empty($row['deskripsi']) ? htmlspecialchars($row['deskripsi']) : '<em class="text-muted">Tidak ada deskripsi</em>' ?>
                                    </td>
                                    <td>
                                        <small><?= format_tanggal_indo($row['created_at']) ?></small>
                                        <?php if (isset($row['updated_at']) && $row['updated_at']): ?>
                                        <br><small class="text-muted">Diupdate: <?= format_tanggal_indo($row['updated_at']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-warning" 
                                                    onclick="showEditModal(<?= $row['id'] ?>, '<?= addslashes($row['nama_kategori']) ?>', '<?= addslashes($row['deskripsi']) ?>')"
                                                    title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" 
                                                    onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes($row['nama_kategori']) ?>')"
                                                    title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($data_result['total_pages'] > 1): ?>
                    <nav aria-label="Pagination">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page-1 ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php 
                            $start = max(1, $page - 2);
                            $end = min($data_result['total_pages'], $page + 2);
                            ?>
                            
                            <?php for ($i = $start; $i <= $end; $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $data_result['total_pages']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page+1 ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>

                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">
                            <?= !empty($search) ? 'Tidak ada kategori yang sesuai dengan pencarian' : 'Belum ada kategori' ?>
                        </h5>
                        <?php if (empty($search)): ?>
                        <button class="btn btn-success mt-2" onclick="showTambahModal()">
                            <i class="fas fa-plus me-1"></i>Tambah Kategori Pertama
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Kategori -->
    <div class="modal fade" id="tambahKategoriModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="proses_tambah_kategori.php" method="POST" class="modal-content" id="formTambah">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-plus me-1"></i>Tambah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="tambah_nama_kategori" class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nama_kategori" id="tambah_nama_kategori" 
                               required maxlength="100" minlength="3">
                        <div class="form-text">Minimal 3 karakter, maksimal 100 karakter</div>
                        <div id="nama_feedback" class="form-text"></div>
                    </div>
                    <div class="mb-3">
                        <label for="tambah_deskripsi" class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" id="tambah_deskripsi" 
                                  rows="3" maxlength="255" placeholder="Deskripsi singkat tentang kategori (opsional)"></textarea>
                        <div class="form-text">Maksimal 255 karakter</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save me-1"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Kategori -->
    <div class="modal fade" id="editKategoriModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="proses_edit_kategori.php" method="POST" class="modal-content" id="formEdit">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="fas fa-edit me-1"></i>Edit Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="edit_id">
                    <div class="mb-3">
                        <label for="edit_nama_kategori" class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nama_kategori" id="edit_nama_kategori" 
                               required maxlength="100" minlength="3">
                        <div class="form-text">Minimal 3 karakter, maksimal 100 karakter</div>
                        <div id="edit_nama_feedback" class="form-text"></div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_deskripsi" class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" id="edit_deskripsi" 
                                  rows="3" maxlength="255"></textarea>
                        <div class="form-text">Maksimal 255 karakter</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save me-1"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Form Hidden untuk Delete -->
    <form action="proses_hapus_kategori.php" method="POST" id="deleteForm" style="display: none;">
        <input type="hidden" name="hapus_id" id="hapus_id">
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let checkNameTimeout;

function showTambahModal() {
    // Reset form
    document.getElementById('formTambah').reset();
    document.getElementById('nama_feedback').innerHTML = '';
    var modal = new bootstrap.Modal(document.getElementById('tambahKategoriModal'));
    modal.show();
}

function showEditModal(id, nama, deskripsi) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nama_kategori').value = nama;
    document.getElementById('edit_deskripsi').value = deskripsi;
    document.getElementById('edit_nama_feedback').innerHTML = '';
    var modal = new bootstrap.Modal(document.getElementById('editKategoriModal'));
    modal.show();
}

function confirmDelete(id, nama) {
    Swal.fire({
        title: 'Konfirmasi Hapus',
        html: `Apakah Anda yakin ingin menghapus kategori <strong>${nama}</strong>?<br><small class="text-muted">Tindakan ini tidak dapat dibatalkan!</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="fas fa-trash me-1"></i>Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('hapus_id').value = id;
            document.getElementById('deleteForm').submit();
        }
    });
}

function refreshData() {
    window.location.reload();
}

// Real-time name checking
function checkNameAvailability(input, feedbackElement, excludeId = null) {
    const nama = input.value.trim();
    
    if (nama.length < 3) {
        feedbackElement.innerHTML = '';
        return;
    }
    
    clearTimeout(checkNameTimeout);
    checkNameTimeout = setTimeout(() => {
        let url = `kategori/ajax.php?action=check_name&nama=${encodeURIComponent(nama)}`;
        if (excludeId) {
            url += `&exclude_id=${excludeId}`;
        }
        
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data.available) {
                    feedbackElement.innerHTML = '<i class="fas fa-check text-success"></i> Nama kategori tersedia';
                    feedbackElement.className = 'form-text text-success';
                } else {
                    feedbackElement.innerHTML = '<i class="fas fa-times text-danger"></i> Nama kategori sudah digunakan';
                    feedbackElement.className = 'form-text text-danger';
                }
            })
            .catch(() => {
                feedbackElement.innerHTML = '';
            });
    }, 500);
}

// Event listeners for real-time validation
document.getElementById('tambah_nama_kategori').addEventListener('input', function() {
    checkNameAvailability(this, document.getElementById('nama_feedback'));
});

document.getElementById('edit_nama_kategori').addEventListener('input', function() {
    const excludeId = document.getElementById('edit_id').value;
    checkNameAvailability(this, document.getElementById('edit_nama_feedback'), excludeId);
});

// Form validation
document.getElementById('formTambah').addEventListener('submit', function(e) {
    const nama = document.getElementById('tambah_nama_kategori').value.trim();
    if (nama.length < 3) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'Validasi Error',
            text: 'Nama kategori minimal 3 karakter!'
        });
    }
});

document.getElementById('formEdit').addEventListener('submit', function(e) {
    const nama = document.getElementById('edit_nama_kategori').value.trim();
    if (nama.length < 3) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'Validasi Error',
            text: 'Nama kategori minimal 3 karakter!'
        });
    }
});

// Character counter for textareas
document.querySelectorAll('textarea[maxlength]').forEach(function(textarea) {
    const maxLength = textarea.getAttribute('maxlength');
    const counter = document.createElement('div');
    counter.className = 'form-text text-end';
    counter.innerHTML = `<span id="count_${textarea.id}">0</span>/${maxLength} karakter`;
    textarea.parentNode.appendChild(counter);
    
    textarea.addEventListener('input', function() {
        document.getElementById(`count_${textarea.id}`).textContent = this.value.length;
    });
});
</script>
</body>
</html>

<?php
// Tambahkan fungsi format_tanggal_indo di bagian atas
if (!function_exists('format_tanggal_indo')) {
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
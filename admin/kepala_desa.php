<?php
session_start();
require_once '../koneksi.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
            case 'update':
                $nama = mysqli_real_escape_string($conn, $_POST['nama']);
                $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
                
                // Handle file upload
                $foto = '';
                if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = '../uploads/kepala_desa/';
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    
                    $fileExtension = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
                    
                    if (in_array($fileExtension, $allowedExtensions)) {
                        $foto = 'kepala_desa_' . time() . '.' . $fileExtension;
                        $uploadPath = $uploadDir . $foto;
                        
                        if (move_uploaded_file($_FILES['foto']['tmp_name'], $uploadPath)) {
                            // Delete old photo if updating
                            if ($_POST['action'] === 'update' && !empty($_POST['old_foto'])) {
                                $oldPhotoPath = $uploadDir . $_POST['old_foto'];
                                if (file_exists($oldPhotoPath)) {
                                    unlink($oldPhotoPath);
                                }
                            }
                        } else {
                            $error = "Gagal mengupload foto.";
                        }
                    } else {
                        $error = "Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau GIF.";
                    }
                }
                
                if (!isset($error)) {
                    if ($_POST['action'] === 'add') {
                        $query = "INSERT INTO kepala_desa (nama, jabatan, foto, created_at) VALUES (?, ?, ?, NOW())";
                        $stmt = mysqli_prepare($conn, $query);
                        mysqli_stmt_bind_param($stmt, 'sss', $nama, $jabatan, $foto);
                    } else {
                        $id = (int)$_POST['id'];
                        if (!empty($foto)) {
                            $query = "UPDATE kepala_desa SET nama = ?, jabatan = ?, foto = ?, updated_at = NOW() WHERE id = ?";
                            $stmt = mysqli_prepare($conn, $query);
                            mysqli_stmt_bind_param($stmt, 'sssi', $nama, $jabatan, $foto, $id);
                        } else {
                            $query = "UPDATE kepala_desa SET nama = ?, jabatan = ?, updated_at = NOW() WHERE id = ?";
                            $stmt = mysqli_prepare($conn, $query);
                            mysqli_stmt_bind_param($stmt, 'ssi', $nama, $jabatan, $id);
                        }
                    }
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $success = $_POST['action'] === 'add' ? "Data kepala desa berhasil ditambahkan." : "Data kepala desa berhasil diperbarui.";
                    } else {
                        $error = "Gagal menyimpan data: " . mysqli_error($conn);
                    }
                }
                break;
                
            case 'delete':
                $id = (int)$_POST['id'];
                
                // Get photo filename before deleting
                $query = "SELECT foto FROM kepala_desa WHERE id = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'i', $id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $row = mysqli_fetch_assoc($result);
                
                if ($row && !empty($row['foto'])) {
                    $photoPath = '../uploads/kepala_desa/' . $row['foto'];
                    if (file_exists($photoPath)) {
                        unlink($photoPath);
                    }
                }
                
                $query = "DELETE FROM kepala_desa WHERE id = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'i', $id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = "Data kepala desa berhasil dihapus.";
                } else {
                    $error = "Gagal menghapus data: " . mysqli_error($conn);
                }
                break;
        }
    }
}

// Fetch all kepala desa data
$query = "SELECT * FROM kepala_desa ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);
$kepala_desa_list = [];
while ($row = mysqli_fetch_assoc($result)) {
    $kepala_desa_list[] = $row;
}

// Clean up orphaned files in uploads/kepala_desa
$uploadDir = realpath(__DIR__ . '/../uploads/kepala_desa');
if ($uploadDir && is_dir($uploadDir)) {
    $used_files = array_column($kepala_desa_list, 'foto');
    $files = scandir($uploadDir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        if (!in_array($file, $used_files) && preg_match('/^kepala_desa_/', $file)) {
            @unlink($uploadDir . DIRECTORY_SEPARATOR . $file);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kepala Desa - SIPANDU Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary-color: #28a745;
            --secondary-color: #20c997;
            --success-color: #22c55e;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }

        /* Navbar Styles - Diperbaiki seperti kepala_dusun.php */
        .navbar {
            background-color: #198754 !important;
            border-bottom: 1px solid #198754;
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            color: #fff !important;
            font-weight: 700;
            font-size: 1.25rem;
            letter-spacing: 0.5px;
        }

        .navbar-brand i {
            margin-right: 0.5rem;
        }

        .navbar-nav .nav-link {
            color: #fff !important;
            padding: 0.75rem 1.25rem !important;
            margin: 0 0.15rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
            position: relative;
            white-space: nowrap;
        }

        .navbar-nav .nav-link:hover {
            background: rgba(255,255,255,0.12) !important;
            color: #fff !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(25,135,84,0.15);
        }

        /* Hapus efek kotak samar pada menu aktif */
        .navbar-nav .nav-link.active {
            background: none !important;
            box-shadow: none !important;
        }

        /* Efek garis bawah pada menu aktif - diperbaiki posisinya */
        .navbar-nav .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            transform: translateX(-50%);
            width: 70%;
            height: 3px;
            background: #fff;
            border-radius: 2px;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                width: 0%;
            }
            to {
                width: 70%;
            }
        }

        .navbar-nav .nav-link i {
            margin-right: 0.5rem;
            font-size: 0.9rem;
            width: 16px;
            text-align: center;
        }

        .navbar-toggler {
            border-color: rgba(255,255,255,0.3);
            padding: 0.375rem 0.5rem;
        }

        .navbar-toggler:focus {
            box-shadow: 0 0 0 0.25rem rgba(255,255,255,0.25);
        }

        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255,255,255,0.75%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }

        /* Responsif untuk mobile */
        @media (max-width: 991.98px) {
            .navbar-nav .nav-link {
                padding: 0.6rem 1rem !important;
                margin: 0.1rem 0;
                text-align: left;
            }
            
            .navbar-nav .nav-link.active::after {
                display: none;
            }
            
            .navbar-nav .nav-link.active {
                border-left: 4px solid #fff;
                padding-left: 0.75rem !important;
            }
        }

        /* Card styling */
        .card {
            background: white;
            border: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border-radius: 15px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)) !important;
            border: none !important;
            border-radius: 15px 15px 0 0 !important;
        }

        .photo-preview {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
        }

        .table th {
            border-bottom: 2px solid #e2e8f0;
            font-weight: 600;
            color: #1e293b;
            background-color: #f8f9fa;
        }

        .table-hover tbody tr:hover {
            background-color: #f8f9fa;
            transform: scale(1.01);
            transition: all 0.2s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }

        .btn-outline-warning {
            transition: all 0.3s ease;
        }

        .btn-outline-warning:hover {
            transform: translateY(-1px);
        }

        .btn-outline-danger {
            transition: all 0.3s ease;
        }

        .btn-outline-danger:hover {
            transform: translateY(-1px);
        }

        /* Modal styling */
        .modal-content {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)) !important;
            color: white !important;
            border-radius: 15px 15px 0 0 !important;
        }

        .modal-title {
            font-weight: 600;
        }

        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }

        /* Alert improvements */
        .alert {
            border: none;
            border-radius: 12px;
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .alert-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            border-left: 4px solid var(--primary-color);
        }

        .alert-danger {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .page-title {
            color: #2d3748;
            font-weight: 700;
            margin-bottom: 2rem;
        }

        .container-main {
            padding: 2rem 0;
        }

        .empty-state {
            padding: 4rem 2rem;
        }

        .empty-state i {
            color: #cbd5e0;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 768px) {
            .container-main {
                padding: 1rem 0;
            }
            
            .page-title {
                font-size: 1.5rem;
                margin-bottom: 1rem;
            }
            
            .photo-preview {
                width: 50px;
                height: 50px;
            }
            
            .table-responsive {
                font-size: 0.875rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-user-tie me-2"></i>Kelola Kepala Desa</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAdmin" aria-controls="navbarAdmin" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarAdmin">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i>Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kelola_pengaduan.php"><i class="fas fa-list"></i>Kelola Pengaduan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kelola_admin.php"><i class="fas fa-users"></i>Kelola Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kelola_kategori.php"><i class="fas fa-tags"></i>Kelola Kategori</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="kepala_desa.php"><i class="fas fa-user-tie"></i>Kelola Kades</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kepala_dusun.php"><i class="fas fa-user-friends"></i>Kelola Kadus</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i>Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container container-main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="page-title"><i class="fas fa-user-tie"></i> Kelola Kepala Desa</h3>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#kepalaDessaModal">
                <i class="fas fa-plus me-2"></i> Tambah Kepala Desa
            </button>
        </div>

        <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Data Table -->
        <div class="card">
            <div class="card-header text-white">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Kepala Desa</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Nama</th>
                                <th>Jabatan</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($kepala_desa_list)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="fas fa-user-tie fs-1 d-block"></i>
                                        <h5 class="text-muted mb-3">Belum ada data kepala desa</h5>
                                        <p class="text-muted">Klik tombol "Tambah Kepala Desa" untuk menambah data</p>
                                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#kepalaDessaModal">
                                            <i class="fas fa-plus me-2"></i>Tambah Data Pertama
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($kepala_desa_list as $kades): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($kades['foto'])): ?>
                                            <img src="../uploads/kepala_desa/<?= htmlspecialchars($kades['foto']) ?>" 
                                                 alt="Foto <?= htmlspecialchars($kades['nama']) ?>" 
                                                 class="photo-preview">
                                        <?php else: ?>
                                            <div class="photo-preview bg-light d-flex align-items-center justify-content-center">
                                                <i class="fas fa-user text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($kades['nama']) ?></td>
                                    <td><?= htmlspecialchars($kades['jabatan']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($kades['created_at'])) ?></td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-outline-warning" 
                                                    onclick="editKepalaDesa(<?= $kades['id'] ?>, '<?= htmlspecialchars($kades['nama']) ?>', '<?= htmlspecialchars($kades['jabatan']) ?>', '<?= htmlspecialchars($kades['foto']) ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" 
                                                    onclick="deleteKepalaDesa(<?= $kades['id'] ?>, '<?= htmlspecialchars($kades['nama']) ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="kepalaDessaModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Tambah Kepala Desa</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <input type="hidden" name="action" value="add" id="modalAction">
                        <input type="hidden" name="id" id="modalId">
                        <input type="hidden" name="old_foto" id="modalOldFoto">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="nama" id="modalNama" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Jabatan <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="jabatan" id="modalJabatan" 
                                           value="Kepala Desa Linggar" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Foto</label>
                                    <input type="file" class="form-control" name="foto" id="modalFoto" 
                                           accept="image/jpeg,image/jpg,image/png,image/gif">
                                    <div class="form-text">Format: JPG, JPEG, PNG, GIF. Maksimal 2MB.</div>
                                    <div id="currentPhoto" class="mt-3"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Batal
                        </button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save me-2"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function editKepalaDesa(id, nama, jabatan, foto) {
            document.getElementById('modalAction').value = 'update';
            document.getElementById('modalId').value = id;
            document.getElementById('modalNama').value = nama;
            document.getElementById('modalJabatan').value = jabatan;
            document.getElementById('modalOldFoto').value = foto;
            document.querySelector('.modal-title').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Kepala Desa';
            
            const currentPhoto = document.getElementById('currentPhoto');
            if (foto) {
                currentPhoto.innerHTML = `
                    <div class="text-center">
                        <img src="../uploads/kepala_desa/${foto}" class="photo-preview mb-2">
                        <p class="small text-muted">Foto saat ini</p>
                    </div>
                `;
            } else {
                currentPhoto.innerHTML = '';
            }
            
            new bootstrap.Modal(document.getElementById('kepalaDessaModal')).show();
        }

        function deleteKepalaDesa(id, nama) {
            Swal.fire({
                title: 'Konfirmasi Hapus',
                text: `Apakah Anda yakin ingin menghapus data ${nama}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="${id}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        // Reset modal when closed
        document.getElementById('kepalaDessaModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('modalAction').value = 'add';
            document.getElementById('modalId').value = '';
            document.getElementById('modalNama').value = '';
            document.getElementById('modalJabatan').value = 'Kepala Desa Linggar';
            document.getElementById('modalOldFoto').value = '';
            document.getElementById('modalFoto').value = '';
            document.getElementById('currentPhoto').innerHTML = '';
            document.querySelector('.modal-title').innerHTML = '<i class="fas fa-user-plus me-2"></i>Tambah Kepala Desa';
        });

        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
</body>
</html>
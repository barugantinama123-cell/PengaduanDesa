<?php
session_start();
require_once '../koneksi.php';

// Cek login admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Inisialisasi variabel pesan dari session
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';

// Hapus pesan dari session setelah diambil
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Fungsi untuk generate username KAD berikutnya
function getNextKADUsername($conn) {
    $query = "SELECT username FROM users WHERE username LIKE 'KAD%' ORDER BY username DESC LIMIT 1";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $lastUsername = $row['username'];
        // Extract nomor dari KAD (misal: KAD01 -> 01)
        $number = (int)substr($lastUsername, 3);
        $nextNumber = $number + 1;
        return 'KAD' . str_pad($nextNumber, 2, '0', STR_PAD_LEFT);
    } else {
        return 'KAD01'; // Username pertama
    }
}

// Ambil username KAD berikutnya untuk JavaScript
$nextKADUsername = getNextKADUsername($conn);

// Ambil data semua users (bukan hanya admin)
$result = mysqli_query($conn, "SELECT * FROM users ORDER BY role, id ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Users - Sistem Pengaduan Warga</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-users me-2"></i>Kelola Users</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAdmin" aria-controls="navbarAdmin" aria-expanded="false" aria-label="Toggle navigation">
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-users me-2"></i>Kelola Users</h2>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addAdminModal">
                <i class="fas fa-plus me-1"></i>Tambah User
            </button>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-success">
                            <tr>
                                <th width="5%">ID</th>
                                <th width="20%">Username</th>
                                <th width="25%">Nama Lengkap</th>
                                <th width="15%">Status</th>
                                <th width="15%">Dibuat</th>
                                <th width="20%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['username']) ?></td>
                                <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                <td>
                                    <?php if ($row['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-primary">Akun Anda</span>
                                    <?php endif; ?>
                                    
                                    <?php
                                    $role_badge = '';
                                    $role_text = '';
                                    switch($row['role']) {
                                        case 'admin':
                                            $role_badge = 'bg-danger';
                                            $role_text = 'Admin';
                                            break;
                                        case 'kepala_desa':
                                            $role_badge = 'bg-success';
                                            $role_text = 'Kepala Desa';
                                            break;
                                        case 'kepala_dusun_1':
                                            $role_badge = 'bg-info';
                                            $role_text = 'Kepala Dusun 1';
                                            break;
                                        case 'kepala_dusun_2':
                                            $role_badge = 'bg-info';
                                            $role_text = 'Kepala Dusun 2';
                                            break;
                                        case 'kepala_dusun_3':
                                            $role_badge = 'bg-info';
                                            $role_text = 'Kepala Dusun 3';
                                            break;
                                        case 'kepala_dusun_4':
                                            $role_badge = 'bg-info';
                                            $role_text = 'Kepala Dusun 4';
                                            break;
                                        default:
                                            $role_badge = 'bg-secondary';
                                            $role_text = ucfirst($row['role']);
                                    }
                                    ?>
                                    <span class="badge <?= $role_badge ?>"><?= $role_text ?></span>
                                </td>
                                <td>
                                    <small><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-primary edit-btn" 
                                                data-admin-id="<?= $row['id'] ?>"
                                                data-admin-username="<?= htmlspecialchars($row['username']) ?>"
                                                data-admin-nama="<?= htmlspecialchars($row['nama_lengkap']) ?>"
                                                data-admin-role="<?= $row['role'] ?>"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editAdminModal">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                            <button class="btn btn-sm btn-danger delete-btn" 
                                                    data-admin-id="<?= $row['id'] ?>"
                                                    data-admin-username="<?= htmlspecialchars($row['username']) ?>">
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        <?php else: ?>
                                        
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Modal Tambah Admin -->
        <div class="modal fade" id="addAdminModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="add_admin.php" method="POST" class="modal-content" id="addAdminForm">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-plus me-1"></i>Tambah Admin Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="add_role" class="form-label">Role</label>
                            <select class="form-select" name="role" id="add_role" required>
                                <option value="">Pilih Role</option>
                                <option value="admin">Admin</option>
                                <option value="kepala_desa">Kepala Desa</option>
                                <option value="kepala_dusun_1">Kepala Dusun 1</option>
                                <option value="kepala_dusun_2">Kepala Dusun 2</option>
                                <option value="kepala_dusun_3">Kepala Dusun 3</option>
                                <option value="kepala_dusun_4">Kepala Dusun 4</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="add_username" class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" id="add_username" required maxlength="50" placeholder="Masukkan username">
                            <small class="text-muted" id="username_help">Username akan otomatis diisi untuk role Kepala Dusun</small>
                        </div>
                        <div class="mb-3">
                            <label for="add_nama" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama_lengkap" id="add_nama" required maxlength="100" placeholder="Masukkan nama lengkap">
                        </div>
                        <div class="mb-3">
                            <label for="add_password" class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" id="add_password" required minlength="6" placeholder="Minimal 6 karakter">
                        </div>
                        <div class="mb-3">
                            <label for="add_confirm_password" class="form-label">Konfirmasi Password</label>
                            <input type="password" class="form-control" name="confirm_password" id="add_confirm_password" required minlength="6" placeholder="Ulangi password">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">Tambah Admin</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Modal Edit Admin -->
        <div class="modal fade" id="editAdminModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="edit_admin.php" method="POST" class="modal-content" id="editAdminForm">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-edit me-1"></i>Edit Admin</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="edit_id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_username" class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" id="edit_username" required maxlength="50">
                        </div>
                        <div class="mb-3">
                            <label for="edit_nama" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama_lengkap" id="edit_nama" required maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label for="edit_role" class="form-label">Role</label>
                            <select class="form-select" name="role" id="edit_role" required>
                                <option value="">Pilih Role</option>
                                <option value="admin">Admin</option>
                                <option value="kepala_desa">Kepala Desa</option>
                                <option value="kepala_dusun_1">Kepala Dusun 1</option>
                                <option value="kepala_dusun_2">Kepala Dusun 2</option>
                                <option value="kepala_dusun_3">Kepala Dusun 3</option>
                                <option value="kepala_dusun_4">Kepala Dusun 4</option>
                            </select>
                        </div>
                        <hr>
                        <h6 class="text-muted">Ubah Password (Opsional)</h6>
                        <div class="mb-3">
                            <label for="edit_old_password" class="form-label">Password Lama</label>
                            <input type="password" class="form-control" name="old_password" id="edit_old_password" minlength="6" placeholder="Wajib diisi jika ingin ganti password">
                        </div>
                        <div class="mb-3">
                            <label for="edit_password" class="form-label">Password Baru</label>
                            <input type="password" class="form-control" name="password" id="edit_password" minlength="6" placeholder="Kosongkan jika tidak ingin ganti">
                        </div>
                        <div class="mb-3">
                            <label for="edit_confirm_password" class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" class="form-control" name="confirm_password" id="edit_confirm_password" minlength="6" placeholder="Ulangi password baru">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Form tersembunyi untuk hapus -->
        <form id="deleteForm" action="delete_admin.php" method="POST" style="display: none;">
            <input type="hidden" name="delete_id" id="delete_id">
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Variabel untuk menyimpan username KAD berikutnya dari PHP
        let nextKADUsername = '<?= $nextKADUsername ?>';
        let currentKADUsername = nextKADUsername; // Menyimpan username KAD saat ini
        
        // Show success/error messages from PHP session
        <?php if ($success_message): ?>
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            html: '<?= addslashes($success_message) ?>',
            confirmButtonColor: '#16a34a'
        });
        <?php endif; ?>
        
        <?php if ($error_message): ?>
        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            html: '<?= addslashes($error_message) ?>',
            confirmButtonColor: '#ef4444'
        });
        <?php endif; ?>

        // Function untuk mengecek apakah role adalah kepala dusun
        function isKepalaDeusun(role) {
            return role.includes('kepala_dusun');
        }

        // Function untuk menggenerate username KAD berikutnya jika sudah ada yang menggunakan
        function getNextAvailableKAD() {
            // Ambil semua username KAD yang sudah ada dari tabel
            const existingUsernames = [];
            const tableRows = document.querySelectorAll('tbody tr');
            
            tableRows.forEach(row => {
                const usernameCell = row.cells[1].textContent.trim();
                if (usernameCell.startsWith('KAD')) {
                    existingUsernames.push(usernameCell);
                }
            });

            // Mulai dari KAD01 dan cari yang tersedia
            let counter = 1;
            let newUsername;
            
            do {
                newUsername = 'KAD' + counter.toString().padStart(2, '0');
                counter++;
            } while (existingUsernames.includes(newUsername));
            
            return newUsername;
        }

        // Event listener untuk perubahan role pada modal tambah
        const addRoleSelect = document.getElementById('add_role');
        const addUsernameInput = document.getElementById('add_username');
        const usernameHelp = document.getElementById('username_help');

        addRoleSelect.addEventListener('change', function() {
            const selectedRole = this.value;
            
            if (isKepalaDeusun(selectedRole)) {
                // Untuk kepala dusun, auto generate dan readonly
                currentKADUsername = getNextAvailableKAD();
                addUsernameInput.value = currentKADUsername;
                addUsernameInput.readOnly = true;
                addUsernameInput.classList.add('bg-light');
                usernameHelp.textContent = 'Username otomatis untuk Kepala Dusun: ' + currentKADUsername;
                usernameHelp.classList.add('text-info');
            } else {
                // Untuk role lain, bisa diisi manual
                addUsernameInput.value = '';
                addUsernameInput.readOnly = false;
                addUsernameInput.classList.remove('bg-light');
                addUsernameInput.placeholder = 'Masukkan username';
                usernameHelp.textContent = 'Masukkan username sesuai keinginan';
                usernameHelp.classList.remove('text-info');
            }
        });

        // Validasi username untuk mencegah duplikasi KAD pada role non-kepala dusun
        addUsernameInput.addEventListener('input', function() {
            const selectedRole = addRoleSelect.value;
            const inputValue = this.value;
            
            // Jika bukan kepala dusun tapi mencoba pakai username KAD
            if (!isKepalaDeusun(selectedRole) && inputValue.startsWith('KAD')) {
                this.setCustomValidity('Username dengan format KAD hanya untuk Kepala Dusun');
                this.classList.add('is-invalid');
            } else {
                this.setCustomValidity('');
                this.classList.remove('is-invalid');
            }
        });

        // Handle Edit Button Click
        const editButtons = document.querySelectorAll('.edit-btn');
        editButtons.forEach(function(button) {
            button.addEventListener('click', function() {
                const adminId = this.getAttribute('data-admin-id');
                const adminUsername = this.getAttribute('data-admin-username');
                const adminNama = this.getAttribute('data-admin-nama');
                const adminRole = this.getAttribute('data-admin-role');
                
                // Fill the edit modal
                document.getElementById('edit_id').value = adminId;
                document.getElementById('edit_username').value = adminUsername;
                document.getElementById('edit_nama').value = adminNama;
                document.getElementById('edit_role').value = adminRole;
                
                // Clear password fields
                document.getElementById('edit_old_password').value = '';
                document.getElementById('edit_password').value = '';
                document.getElementById('edit_confirm_password').value = '';
            });
        });

        // Handle Delete Button Click
        const deleteButtons = document.querySelectorAll('.delete-btn');
        deleteButtons.forEach(function(button) {
            button.addEventListener('click', function() {
                const adminId = this.getAttribute('data-admin-id');
                const adminUsername = this.getAttribute('data-admin-username');
                
                Swal.fire({
                    title: 'Konfirmasi Hapus',
                    html: 'Apakah Anda yakin ingin menghapus admin <strong>' + adminUsername + '</strong>?<br><br><small class="text-danger">Tindakan ini tidak dapat dibatalkan!</small>',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('delete_id').value = adminId;
                        document.getElementById('deleteForm').submit();
                    }
                });
            });
        });

        // Password Validation for both forms
        function validatePasswords(form) {
            const password = form.querySelector('input[name="password"]');
            const confirmPassword = form.querySelector('input[name="confirm_password"]');
            
            if (password && confirmPassword && password.value !== '' && password.value !== confirmPassword.value) {
                return false;
            }
            return true;
        }

        // Add form validation
        const addForm = document.getElementById('addAdminForm');
        if (addForm) {
            addForm.addEventListener('submit', function(e) {
                if (!validatePasswords(this)) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Password Tidak Cocok',
                        text: 'Password dan konfirmasi password tidak sama!',
                        confirmButtonColor: '#ef4444'
                    });
                }
            });
        }

        // Edit form validation
        const editForm = document.getElementById('editAdminForm');
        if (editForm) {
            editForm.addEventListener('submit', function(e) {
                const oldPassword = document.getElementById('edit_old_password').value;
                const newPassword = document.getElementById('edit_password').value;
                const confirmPassword = document.getElementById('edit_confirm_password').value;
                
                // If trying to change password
                if (newPassword !== '' || oldPassword !== '') {
                    if (oldPassword === '') {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'error',
                            title: 'Password Lama Diperlukan',
                            text: 'Masukkan password lama untuk mengubah password!',
                            confirmButtonColor: '#ef4444'
                        });
                        return;
                    }
                    
                    if (newPassword === '') {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'error',
                            title: 'Password Baru Diperlukan',
                            text: 'Masukkan password baru!',
                            confirmButtonColor: '#ef4444'
                        });
                        return;
                    }
                    
                    if (newPassword !== confirmPassword) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'error',
                            title: 'Password Tidak Cocok',
                            text: 'Password baru dan konfirmasi tidak sama!',
                            confirmButtonColor: '#ef4444'
                        });
                        return;
                    }
                }
            });
        }

        // Reset modal ketika ditutup
        const addModal = document.getElementById('addAdminModal');
        addModal.addEventListener('hidden.bs.modal', function() {
            // Reset form
            addForm.reset();
            // Reset username field
            addUsernameInput.readOnly = false;
            addUsernameInput.classList.remove('bg-light', 'is-invalid');
            usernameHelp.textContent = 'Username akan otomatis diisi untuk role Kepala Dusun';
            usernameHelp.classList.remove('text-info');
        });
    });
    </script>
</body>
</html>
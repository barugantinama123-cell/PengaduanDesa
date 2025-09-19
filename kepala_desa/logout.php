<?php
session_start();

// Jika konfirmasi logout, hapus session dan redirect
if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    unset($_SESSION['user_id']);
    unset($_SESSION['username']);
    unset($_SESSION['nama_lengkap']);
    unset($_SESSION['role']);
    unset($_SESSION['login_success']);
    // Tidak perlu unset dusun untuk kepala_desa
    session_destroy();
    header('Location: ../index.php'); // Redirect ke login setelah logout
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Logout</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        title: 'Konfirmasi Logout',
        text: 'Apakah Anda Ingin Logout?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#16a34a',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Ya, Logout',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'logout.php?confirm=yes';
        } else {
            window.location.href = 'dashboard.php'; // kepala_desa dashboard
        }
    });
});
</script>
</body>
</html>
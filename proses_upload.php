<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $rt = mysqli_real_escape_string($conn, $_POST['rt']);
    $rw = mysqli_real_escape_string($conn, $_POST['rw']);
    $no_telepon = mysqli_real_escape_string($conn, $_POST['no_telepon']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $isi_pengaduan = mysqli_real_escape_string($conn, $_POST['isi_pengaduan']);
    
    // Handle file upload
    $foto = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $target_dir = "uploads/";
        $file_extension = strtolower(pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION));
        $allowed_extensions = array("jpg", "jpeg", "png", "gif", "pdf", "doc", "docx");
        
        if (in_array($file_extension, $allowed_extensions)) {
            $new_filename = time() . '_' . uniqid() . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;
            
            // Check file size (max 5MB)
            if ($_FILES["foto"]["size"] <= 5000000) {
                if (move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
                    $foto = $new_filename;
                } else {
                    echo "<script>alert('Gagal mengupload file!'); history.back();</script>";
                    exit();
                }
            } else {
                echo "<script>alert('Ukuran file terlalu besar! Maksimal 5MB'); history.back();</script>";
                exit();
            }
        } else {
            echo "<script>alert('Format file tidak didukung!'); history.back();</script>";
            exit();
        }
    }
    
    // Validate required fields
    if (empty($nama) || empty($alamat) || empty($rt) || empty($rw) || empty($no_telepon) || empty($kategori) || empty($isi_pengaduan)) {
        echo "<script>alert('Semua field wajib diisi!'); history.back();</script>";
        exit();
    }
    
    // Validate phone number format
    if (!preg_match('/^[0-9+\-\s()]+$/', $no_telepon)) {
        echo "<script>alert('Format nomor telepon tidak valid!'); history.back();</script>";
        exit();
    }
    
    // Insert to database
    $query = "INSERT INTO pengaduan (nama, alamat, rt, rw, no_telepon, kategori, isi_pengaduan, foto, tanggal, status) 
              VALUES ('$nama', '$alamat', '$rt', '$rw', '$no_telepon', '$kategori', '$isi_pengaduan', '$foto', NOW(), 'menunggu')";
    
    if (mysqli_query($conn, $query)) {
        $pengaduan_id = mysqli_insert_id($conn);
        echo "<script>
                alert('Pengaduan berhasil dikirim! ID Pengaduan: $pengaduan_id');
                window.location.href = 'cetak.php?id=$pengaduan_id';
              </script>";
    } else {
        echo "<script>
                alert('Gagal mengirim pengaduan: " . mysqli_error($conn) . "');
                history.back();
              </script>";
    }
} else {
    header('Location: pengaduan.php');
    exit();
}
?>
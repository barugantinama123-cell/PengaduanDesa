<style>
        :root {
            --primary-color: #16a34a;
            --primary-color-rgb: 22, 163, 74;
            --success-color: #22c55e;
        }
        .text-primary { color: var(--primary-color) !important; }
        .text-success { color: var(--success-color) !important; }
        .btn-light, .btn-outline-light:hover { color: var(--primary-color); }
    </style>
<?php
require_once 'koneksi.php';

$pengaduan_list = [];
$search_performed = false;

// Proses pencarian
if ((isset($_GET['search']) && !empty($_GET['search'])) || (isset($_GET['tanggal']) && !empty($_GET['tanggal']))) {
    $search_performed = true;
    $where = [];
    
    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $search = mysqli_real_escape_string($conn, $_GET['search']);
        // Menggunakan LOWER() untuk pencarian case-insensitive dan LIKE untuk penggalan
        $where[] = "(p.id = '$search' OR 
                    LOWER(p.nomor_pengaduan) LIKE LOWER('%$search%') OR 
                    LOWER(p.nama_pelapor) LIKE LOWER('%$search%') OR 
                    LOWER(p.judul_pengaduan) LIKE LOWER('%$search%'))";
    }
    
    if (isset($_GET['tanggal']) && !empty($_GET['tanggal'])) {
        $tanggal = mysqli_real_escape_string($conn, $_GET['tanggal']);
        $where[] = "DATE(p.created_at) = '$tanggal'";
    }
    
    $where_sql = '';
    if (count($where) > 0) {
        $where_sql = 'WHERE ' . implode(' AND ', $where);
    }
    
    $query = "SELECT p.*, k.nama_kategori 
              FROM pengaduan p 
              JOIN kategori k ON p.kategori_id = k.id 
              $where_sql
              ORDER BY p.created_at DESC";
              
    $result = mysqli_query($conn, $query);
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $pengaduan_list[] = $row;
        }
    }
}

// Fungsi mapping status ke class badge (selaras dengan kelola_pengaduan.php)
function getStatusClass($status) {
    switch (strtolower($status)) {
        case 'menunggu': return 'warning';
        case 'diproses': return 'info';
        case 'selesai': return 'success';
        case 'ditolak': return 'danger';
        default: return 'secondary';
    }
}

// Fungsi mapping status ke progress bar (selaras dengan kelola_pengaduan.php)
function getStatusProgress($status) {
    switch (strtolower($status)) {
        case 'menunggu': return 25;
        case 'diproses': return 50;
        case 'selesai': return 100;
        case 'ditolak': return 100;
        default: return 0;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/lambang.png">
    <title>Riwayat Pengaduan - Sistem Pengaduan Warga</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #16a34a;
            --primary-color-rgb: 22, 163, 74;
            --secondary-color: #059669;
            --success-color: #22c55e;
            --warning-color: #f59e0b;
            --info-color: #38bdf8;
            --danger-color: #ef4444;
            --bg-color: #ffffff;
            --surface-color: #f8fafc;
            --card-color: #ffffff;
            --text-color: #1e293b;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }
        
        [data-theme="dark"] {
            --bg-color: #0f172a;
            --surface-color: #1e293b;
            --card-color: #334155;
            --text-color: #f1f5f9;
            --text-muted: #cbd5e1;
            --border-color: #475569;
        }
        
        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        .navbar {
            min-height: 60px !important;
            padding-top: 0.5rem !important;
            padding-bottom: 0.5rem !important;
        }
        
        .navbar-brand {
            font-weight: 600;
            font-size: 1.25rem;
            padding: 0.25rem 0;
            color: white !important;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .brand-main {
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
        }
        
        .brand-subtitle {
            font-size: 0.9rem;
            font-weight: 400;
            opacity: 0.9;
            color: white;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 0.22rem 0.6rem !important;
            border-radius: 8px;
            font-size: 0.93rem;
        }
        
        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
        }
        
        .navbar-toggler {
            border-color: rgba(255,255,255,0.7);
            box-shadow: 0 2px 8px 0 rgba(255,255,255,0.10);
            transition: all 0.3s ease;
            position: relative;
            z-index: 1001;
        }
        
        .navbar-toggler:focus, .navbar-toggler:hover {
            box-shadow: 0 4px 16px 0 rgba(255,255,255,0.13);
            border-color: rgba(255,255,255,0.9);
        }
        
        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255,255,255,1%29' stroke-width='2' stroke-linecap='round' stroke-miterlimit='10' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
        
        .navbar-collapse {
            background: transparent;
            backdrop-filter: none;
            border-radius: 0;
            margin-top: 0;
            padding: 0;
        }
        
        @media (max-width: 991.98px) {
            .navbar-collapse {
                margin-top: 10px;
                padding: 10px 0;
            }
            
            .navbar-nav {
                background: transparent;
            }
            
            .nav-link {
                padding: 0.5rem 0 !important;
                margin: 0.2rem 0;
                background: transparent !important;
                border-radius: 0;
            }
            
            .nav-link:hover, .nav-link.active {
                background: transparent !important;
                color: rgba(255, 255, 255, 0.95) !important;
            }
        }
        
        .theme-toggle {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .theme-toggle:hover {
            background: rgba(255,255,255,0.2);
            transform: scale(1.1);
        }
        
        .card {
            background-color: var(--card-color);
            border-color: var(--border-color);
            transition: all 0.3s ease;
        }
        
        .form-control {
            background-color: var(--card-color);
            border-color: var(--border-color);
            color: var(--text-color);
        }
        
        .form-control:focus {
            background-color: var(--card-color);
            border-color: var(--primary-color);
            color: var(--text-color);
            box-shadow: 0 0 0 0.2rem rgba(var(--primary-color-rgb), 0.25);
        }
        
        .text-muted {
            color: var(--text-muted) !important;
        }
        
        .bg-light {
            background-color: var(--surface-color) !important;
        }
        
        /* Ripple effect */
        .btn {
            position: relative;
            overflow: hidden;
        }
        
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.4);
            transform: scale(0);
            animation: ripple-animation 0.6s linear;
            pointer-events: none;
        }
        
        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
        
        @media (max-width: 768px) {
            .navbar-brand {
                font-size: 1.1rem;
            }
            .brand-main {
                font-size: 1.1rem;
            }
            .brand-subtitle {
                font-size: 0.8rem;
            }
            .nav-link {
                font-size: 0.9rem;
                padding: 0.4rem 0.8rem !important;
            }
        }
        
        @media (max-width: 576px) {
            .navbar {
                padding-top: 0.4rem !important;
                padding-bottom: 0.4rem !important;
            }
        }
        
        * {
            transition: color 0.3s ease, background-color 0.3s ease, border-color 0.3s ease;
        }
    </style>
</head>
<body>
    <header class="header">
        <nav class="navbar navbar-expand-lg navbar-dark bg-success fixed-top shadow">
            <div class="container">
                <a class="navbar-brand" href="index.php">
                    <i class="fas fa-home me-2"></i>
                    <span class="brand-main">SIPANDU</span>
                    <span class="brand-subtitle d-none d-md-block">Desa Linggar</span>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                    <ul class="navbar-nav align-items-lg-center mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-home me-1"></i> Beranda
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pengaduan.php"><i class="fas fa-plus-circle me-1"></i> Buat Pengaduan</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="riwayat.php"><i class="fas fa-history me-1"></i> Riwayat</a>
                        </li>
                    </ul>
                    <div class="d-flex align-items-center ms-2 mt-2 mt-lg-0">
                        <!-- <button class="theme-toggle me-2" onclick="toggleTheme()" title="Toggle Dark Mode">
                            <i class="fas fa-moon" id="theme-icon"></i>
                        </button> -->
                        <a href="login.php" class="btn btn-outline-light btn-sm ms-1">
                            <i class="fas fa-sign-in-alt me-1"></i> Pengelola
                        </a>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main class="main-content" style="padding-top: 100px;">
        <div class="container py-5">
            <!-- Header -->
            <div class="row mb-5">
                <div class="col-12 text-center">
                    <div data-aos="fade-down" data-aos-delay="100" data-aos-duration="900">
                        <h1 class="display-4 fw-bold text-success mb-3" data-aos="fade-up" data-aos-delay="300" data-aos-duration="900">
                            <i class="fas fa-history me-3"></i>Riwayat Pengaduan
                        </h1>
                        <p class="lead text-muted" data-aos="fade-up" data-aos-delay="300" data-aos-duration="900">Lacak status pengaduan Anda dengan mudah</p>
                    </div>
                </div>
            </div>

            <!-- Search Form -->
            <div class="row mb-4">
                <div class="col-lg-8 mx-auto">
                    <div class="card shadow-sm border-0" data-aos="fade-up">
                        <div class="card-body">
                            <form method="GET" class="row g-3 align-items-center">
                                <div class="col-md-6">
                                    <label for="search" class="form-label fw-semibold">
                                        <i class="fas fa-search me-1"></i>Cari Pengaduan
                                    </label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           placeholder="Nomor Pengaduan , atau Nama, atau Judul..." 
                                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="tanggal" class="form-label fw-semibold">
                                        <i class="fas fa-calendar me-1"></i>Tanggal Pengaduan
                                    </label>
                                    <input type="date" class="form-control" id="tanggal" name="tanggal" value="<?php echo isset($_GET['tanggal']) ? htmlspecialchars($_GET['tanggal']) : ''; ?>">
                                </div>
                                <div class="col-md-2 align-self-end">
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fas fa-search me-1"></i>Cari
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Results -->
            <?php if ($search_performed): ?>
                <?php if (empty($pengaduan_list)): ?>
                    <!-- No Results -->
                    <div class="row">
                        <div class="col-12">
                            <div class="text-center py-5" data-aos="fade-up">
                                <i class="fas fa-search text-muted" style="font-size: 4rem;"></i>
                                <h4 class="text-muted mt-3">Tidak Ada Hasil</h4>
                                <p class="text-muted">Pengaduan dengan kata kunci "<strong><?php echo htmlspecialchars($_GET['search']); ?></strong>" tidak ditemukan.</p>
                                <a href="riwayat.php" class="btn btn-outline-success">
                                    <i class="fas fa-refresh me-1"></i>Reset Pencarian
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Results Found -->
                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="alert alert-success" data-aos="fade-up">
                                <i class="fas fa-check-circle me-2"></i>
                                Ditemukan <strong><?php echo count($pengaduan_list); ?></strong> pengaduan untuk kata kunci "<strong><?php echo htmlspecialchars($_GET['search']); ?></strong>"
                            </div>
                        </div>
                    </div>

                    <!-- Pengaduan Cards -->
                    <div class="row">
                        <?php foreach ($pengaduan_list as $index => $pengaduan): ?>
                        <div class="col-lg-6 mb-4">
                            <div class="card shadow-sm border-0 h-100" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                                <div class="card-header bg-light">
                                    <div class="row align-items-center">
                                        <div class="col">
                                  
                                    <h6 class="card-title mb-0 text-white fw-bold">
                                        <i class="fas fa-ticket-alt me-2"></i>Nomor: <span class="fw-bold"> <?php echo htmlspecialchars($pengaduan['nomor_pengaduan']); ?></span>
                                    </h6>
                                        </div>
                                        <div class="col-auto">
                                            <span class="badge bg-<?php echo getStatusClass($pengaduan['status']); ?> text-uppercase">
                                                <?php echo $pengaduan['status']; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title text-dark"><?php echo htmlspecialchars($pengaduan['judul_pengaduan']); ?></h5>
                                    
                                    <div class="row mb-3">
                                        <div class="col-sm-6">
                                            <small class="text-muted">
                                                <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($pengaduan['nama_pelapor']); ?>
                                            </small>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i><?php echo date('d/m/Y H:i', strtotime($pengaduan['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-sm-6">
                                            <small class="text-muted">
                                                <i class="fas fa-map-marker-alt me-1"></i>RT <?php echo $pengaduan['rt']; ?>/RW <?php echo $pengaduan['rw']; ?>
                                            </small>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-muted">
                                                <i class="fas fa-tags me-1"></i><?php echo $pengaduan['nama_kategori']; ?>
                                            </small>
                                        </div>
                                    </div>

                                    <!-- Status Progress Bar -->
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <small class="text-muted fw-semibold">Progress Status:</small>
                                            <small class="text-muted"><?php echo getStatusProgress($pengaduan['status']); ?>%</small>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-<?php echo getStatusClass($pengaduan['status']); ?>" 
                                                 role="progressbar" 
                                                 style="width: <?php echo getStatusProgress($pengaduan['status']); ?>%"
                                                 aria-valuenow="<?php echo getStatusProgress($pengaduan['status']); ?>" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="100">
                                            </div>
                                        </div>
                                        <div class="row mt-1">
                                            <div class="col-3 text-center">
                                                <small class="text-muted">Menunggu</small>
                                            </div>
                                            <div class="col-3 text-center">
                                                <small class="text-muted">Diproses</small>
                                            </div>
                                            <div class="col-3 text-center">
                                                <small class="text-muted">Selesai</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Isi Pengaduan -->
                                    <p class="card-text text-muted">
                                        <?php 
                                        $isi = htmlspecialchars($pengaduan['isi_pengaduan']);
                                        echo strlen($isi) > 150 ? substr($isi, 0, 150) . '...' : $isi;
                                        ?>
                                    </p>

                                    <!-- Tanggapan Admin -->
                                    <?php if (!empty($pengaduan['tanggapan'])): ?>
                                    <div class="alert alert-info">
                                        <strong><i class="fas fa-reply me-1"></i>Tanggapan Kepala Dusun:</strong><br>
                                        <?php echo htmlspecialchars($pengaduan['tanggapan']); ?>
                                    </div>
                                    <?php endif; ?>

                                    <!-- File Lampiran -->
                                    <?php if (!empty($pengaduan['file_lampiran'])): ?>
                                    <div class="mb-2">
                                        <small class="text-muted">
                                            <i class="fas fa-paperclip me-1"></i>
                                            <a href="uploads/<?php echo $pengaduan['file_lampiran']; ?>" target="_blank" class="text-success">
                                                Lihat Lampiran
                                            </a>
                                        </small>
                                    </div>
                                    <?php endif; ?>

                                    <!-- Bukti Admin -->
                                    <?php if (!empty($pengaduan['bukti_admin'])): ?>
                                    <div class="mb-2 d-flex justify-content-center">
                                        <div class="bukti-admin-preview p-2 rounded shadow-sm text-center" style="background: linear-gradient(135deg,#e0f7ef 0%,#f8fafc 100%); border:1px solid #22c55e; max-width:240px; margin:auto;">
                                            <div class="mb-1 text-success fw-semibold" style="font-size:0.95rem;"><i class="fas fa-image me-1"></i>Bukti Penanganan Admin</div>
                                            <a href="uploads/bukti/<?php echo htmlspecialchars($pengaduan['bukti_admin']); ?>" target="_blank" style="display:block;">
                                                <img src="uploads/bukti/<?php echo htmlspecialchars($pengaduan['bukti_admin']); ?>" alt="Bukti Admin" class="img-fluid rounded mx-auto d-block" style="max-width:200px; max-height:180px; border:2px solid #22c55e; box-shadow:0 2px 8px rgba(34,197,94,0.12); transition:0.3s;">
                                            </a>
                                            <div class="mt-1 text-center">
                                                <a href="uploads/bukti/<?php echo htmlspecialchars($pengaduan['bukti_admin']); ?>" target="_blank" class="btn btn-outline-success btn-sm mt-1">
                                                    <i class="fas fa-search-plus me-1"></i>Lihat Detail
                                                </a>
                                                <a href="uploads/bukti/<?php echo htmlspecialchars($pengaduan['bukti_admin']); ?>" download class="btn btn-outline-primary btn-sm mt-1">
                                                    <i class="fas fa-download me-1"></i>Download
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <!-- Kontak Kepala Dusun -->
                                    <div class="mt-3 p-2 rounded" style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f7fa 100%); border: 1px solid #0891b2;">
                                        <?php 
                                        $rw = (int)$pengaduan['rw'];
                                        $kepala_dusun = '';
                                        $no_whatsapp = '';
                                        $dusun_nama = '';
                                        
                                        if ($rw >= 1 && $rw <= 3) {
                                            $kepala_dusun = 'Redi, S.Pd.I';
                                            $no_whatsapp = '62895385765945';
                                            $dusun_nama = 'Dusun I';
                                        } elseif ($rw >= 4 && $rw <= 6) {
                                            $kepala_dusun = 'Yana Supriatna';
                                            $no_whatsapp = '6283101012491';
                                            $dusun_nama = 'Dusun II';
                                        } elseif ($rw == 7 || $rw == 8 || $rw == 10) {
                                            $kepala_dusun = 'II Sumirat';
                                            $no_whatsapp = '6285221375428';
                                            $dusun_nama = 'Dusun III';
                                        } elseif ($rw == 9 || $rw >= 11) {
                                            $kepala_dusun = 'Yayat Ruhiyat';
                                            $no_whatsapp = '6282121394845';
                                            $dusun_nama = 'Dusun IV';
                                        }
                                        
                                        if ($kepala_dusun): ?>
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <div class="text-info fw-semibold mb-1" style="font-size: 0.9rem;">
                                                    <i class="fas fa-user-tie me-1"></i><?php echo $dusun_nama; ?>
                                                </div>
                                                <div style="font-size: 0.85rem;">
                                                    <strong><?php echo $kepala_dusun; ?></strong><br>
                                                    <small class="text-muted">Kepala Dusun RW <?php echo sprintf('%02d', $rw); ?></small>
                                                </div>
                                            </div>
                                            <div class="col-auto">
                                                <a href="https://wa.me/<?php echo $no_whatsapp; ?>?text=Assalamualaikum%20Bapak%20<?php echo urlencode($kepala_dusun); ?>%2C%20saya%20ingin%20menanyakan%20tentang%20pengaduan%20nomor%20%23<?php echo $pengaduan['nomor_pengaduan']; ?>%20dengan%20judul%20%22<?php echo urlencode($pengaduan['judul_pengaduan']); ?>%22" 
                                                   target="_blank" 
                                                   class="btn btn-success btn-sm d-flex align-items-center"
                                                   title="Hubungi via WhatsApp">
                                                    <i class="fab fa-whatsapp me-1"></i>
                                                    <span class="d-none d-sm-inline">WhatsApp</span>
                                                </a>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-footer bg-light">
                                    <div class="row">
                                        <div class="col">
                                            <a href="cetak.php?id=<?php echo $pengaduan['id']; ?>" target="_blank" class="btn btn-outline-success btn-sm">
                                                <i class="fas fa-print me-1"></i>Cetak
                                            </a>
                                        </div>
                                        <div class="col-auto">
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                Diperbarui: <?php echo date('d/m/Y', strtotime($pengaduan['updated_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Initial State -->
                <div class="row">
                    <div class="col-12">
                        <div class="text-center py-5" data-aos="fade-up">
                            <i class="fas fa-search-plus text-success" style="font-size: 4rem;"></i>
                            <h4 class="text-success mt-3">Cari Pengaduan Anda</h4>
                            <p class="text-muted">Masukkan ID Pengaduan, nama pelapor, atau judul pengaduan untuk melihat status dan riwayat pengaduan.</p>
                            
                            <div class="row mt-4">
                                <div class="col-md-4 mb-3">
                                    <div class="card border-success">
                                        <div class="card-body text-center">
                                            <i class="fas fa-ticket-alt text-success fs-2 mb-2"></i>
                                            <h6 class="card-title">Berdasarkan ID</h6>
                                            <p class="card-text small text-muted">Masukkan nomor ID pengaduan yang Anda terima saat mengirim pengaduan</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="card border-success">
                                        <div class="card-body text-center">
                                            <i class="fas fa-user text-success fs-2 mb-2"></i>
                                            <h6 class="card-title">Berdasarkan Nama</h6>
                                            <p class="card-text small text-muted">Cari dengan nama pelapor yang terdaftar dalam pengaduan</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="card border-success">
                                        <div class="card-body text-center">
                                            <i class="fas fa-calendar-alt text-success fs-2 mb-2"></i>
                                            <h6 class="card-title">Berdasarkan Tanggal</h6>
                                            <p class="card-text small text-muted">Masukkan Tanggal dibuatnya Pengaduan untuk Mencari Pengaduan yang diajukan</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Status Legend -->
            <div class="row mt-5">
                <div class="col-12">
                    <div class="card border-0 shadow-sm" data-aos="fade-up">
                        <div class="card-header bg-success text-white">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-info-circle me-2"></i>Keterangan Status Pengaduan
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <span class="badge bg-warning text-dark me-2">MENUNGGU</span>
                                    <small class="text-muted">Pengaduan sedang menunggu ditinjau</small>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <span class="badge bg-info me-2">DIPROSES</span>
                                    <small class="text-muted">Pengaduan sedang dalam proses penanganan</small>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <span class="badge bg-success me-2">SELESAI</span>
                                    <small class="text-muted">Pengaduan telah selesai ditangani</small>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <span class="badge bg-danger me-2">DITOLAK</span>
                                    <small class="text-muted">Pengaduan ditolak dengan alasan tertentu</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
 <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-home me-2 fs-4"></i>
                        <div>
                            <h5 class="mb-0">SIPANDU</h5>
                            <small>Desa Linggar - "Linggar Manunggal"</small>
                        </div>
                    </div>
                    <p class="mb-4">SIPANDU (Sistem Informasi Pengaduan Terpadu) adalah platform digital Desa Linggar untuk menyampaikan keluhan, aspirasi, dan laporan kepada Kepala Desa secara online, transparan, dan efisien.</p>
                    <div class="d-flex gap-2">
                        <a href="https://www.instagram.com/desalinggar?igsh=dWdzbzcyM2s5b2dk" class="btn btn-outline-light btn-sm" title="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="https://www.tiktok.com/@desalinggar?_t=ZS-8yb6DAoZLNd&_r=1" class="btn btn-outline-light btn-sm" title="TikTok">
                            <i class="fab fa-tiktok"></i>
                        </a>
                        <a href="https://linggar.desa.id/" class="btn btn-outline-light btn-sm" title="Website" target="_blank">
                            <i class="fas fa-globe"></i>
                        </a>
                            <a href="https://m.youtube.com/@DesaLinggar?fbclid=PAQ0xDSwMaALNleHRuA2FlbQIxMAABpy85-8dOGHd7mYFqKCcKPKam5c_m3wr0-fgptEjtZYIRz6Lh75mOA-5kR5CV_aem_lle7Re3bEpDGwpAvhll4YA" class="btn btn-outline-light btn-sm" title="TikTok" target="_blank">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
                <div class="col-md-3">
                    <h5>Kontak</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fas fa-map-marker-alt me-2"></i>Jl. Warung Cina No.26 Linggar</li>
                        <li class="mb-2"><i class="fas fa-map-marker-alt me-2"></i>Kec. Rancaekek, Kab. Bandung</li>
                        <li class="mb-2"><i class="fas fa-phone me-2"></i>02287834080</li>
                        <li class="mb-2"><i class="fas fa-envelope me-2"></i>Linggardesa@gmail.com</li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Jam Pelayanan</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fas fa-clock me-2"></i>Senin - Jumat: 08.00 - 16.00</li>
                        <li class="mb-2"><i class="fas fa-clock me-2"></i>Sabtu - Minggu: Tutup</li>
                    </ul>
                    <div class="mt-3">
                        <h6>Ikuti Kami</h6>
                        <p class="small text-muted">Dapatkan update terbaru tentang pelayanan desa</p>
                    </div>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center">
                <p class="mb-1">Sistem Pengaduan Warga. Dibuat untuk melayani masyarakat dengan sepenuh hati.</p>
                <p class="small mb-0"><em>"Linggar Manunggal" - Bersatu dalam Membangun Desa</em></p>
            </div>
        </div>
    </footer>
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="js/script.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Theme Toggle Function
        function toggleTheme() {
            const html = document.documentElement;
            const themeIcon = document.getElementById('theme-icon');
            const currentTheme = html.getAttribute('data-theme') || 'light';
            
            if (currentTheme === 'dark') {
                html.setAttribute('data-theme', 'light');
                themeIcon.className = 'fas fa-moon';
                // Store theme preference without localStorage
                sessionStorage.setItem('theme', 'light');
            } else {
                html.setAttribute('data-theme', 'dark');
                themeIcon.className = 'fas fa-sun';
                // Store theme preference without localStorage
                sessionStorage.setItem('theme', 'dark');
            }
        }

        // Load saved theme
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = sessionStorage.getItem('theme') || 'light';
            const html = document.documentElement;
            const themeIcon = document.getElementById('theme-icon');
            
            html.setAttribute('data-theme', savedTheme);
            if (themeIcon) {
                themeIcon.className = savedTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            }
        });

        // Auto-submit jika input search adalah nomor pengaduan (format MAS001 dst)
        document.addEventListener('DOMContentLoaded', function() {
            var searchInput = document.getElementById('search');
            var tanggalInput = document.getElementById('tanggal');
            var form = searchInput && searchInput.form;
            
            if (searchInput && form) {
                searchInput.addEventListener('input', function() {
                    var val = searchInput.value.trim().toUpperCase();
                    // Jika format MAS diikuti 3 digit atau lebih, dan tanggal kosong, submit otomatis
                    if (/^MAS\d{3,}$/.test(val) && (!tanggalInput || !tanggalInput.value)) {
                        form.submit();
                    }
                });
            }

            // Auto focus search input if search was performed
            <?php if ($search_performed): ?>
            if (searchInput) {
                searchInput.focus();
            }
            <?php endif; ?>
        });

        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.header');
            if (window.scrollY > 50) {
                navbar.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.15)';
                navbar.style.backdropFilter = 'blur(10px)';
            } else {
                navbar.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.1)';
                navbar.style.backdropFilter = 'none';
            }
        });

        // Ripple effect for all .btn
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple');
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    if (ripple.parentNode) {
                        ripple.remove();
                    }
                }, 600);
            });
        });

        // Fix navbar toggler
        document.addEventListener('DOMContentLoaded', function() {
            const navbarToggler = document.querySelector('.navbar-toggler');
            const navbarCollapse = document.querySelector('#navbarNav');
            
            if (navbarToggler && navbarCollapse) {
                // Ensure Bootstrap collapse is properly initialized
                const bsCollapse = new bootstrap.Collapse(navbarCollapse, {
                    toggle: false
                });
                
                navbarToggler.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const isExpanded = navbarToggler.getAttribute('aria-expanded') === 'true';
                    
                    if (isExpanded) {
                        bsCollapse.hide();
                    } else {
                        bsCollapse.show();
                    }
                });
                
                // Close navbar when clicking outside
                document.addEventListener('click', function(e) {
                    const isClickInsideNav = navbarCollapse.contains(e.target) || navbarToggler.contains(e.target);
                    
                    if (!isClickInsideNav && navbarCollapse.classList.contains('show')) {
                        bsCollapse.hide();
                    }
                });
                
                // Close navbar when clicking on nav links (mobile)
                document.querySelectorAll('.nav-link').forEach(link => {
                    link.addEventListener('click', function() {
                        if (window.innerWidth < 992 && navbarCollapse.classList.contains('show')) {
                            bsCollapse.hide();
                        }
                    });
                });
            }
        });
    </script>
</body>
</html>
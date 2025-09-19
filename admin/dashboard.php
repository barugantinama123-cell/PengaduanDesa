<?php
session_start();
include '../koneksi.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// SweetAlert: Set flag after successful login (should be set in proses_login.php)
$show_login_success = false;
if (isset($_SESSION['login_success'])) {
    $show_login_success = true;
    unset($_SESSION['login_success']); // Only show once
}

// Get statistics
$total_pengaduan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan"))['total'];
$menunggu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'menunggu'"))['total'];
$diproses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'diproses'"))['total'];
$selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'selesai'"))['total'];
$ditolak = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'ditolak'"))['total'];

// Get monthly data
$monthly_data = mysqli_query($conn, "SELECT MONTH(created_at) as bulan, COUNT(*) as jumlah FROM pengaduan WHERE YEAR(created_at) = YEAR(CURDATE()) GROUP BY MONTH(created_at) ORDER BY bulan");

// Get category data
$category_data = mysqli_query($conn, "SELECT k.nama_kategori AS kategori, COUNT(*) as jumlah FROM pengaduan p JOIN kategori k ON p.kategori_id = k.id GROUP BY k.nama_kategori ORDER BY jumlah DESC");

// Get total users count
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users"))['total'];

// Ambil nama admin untuk pesan selamat datang dari session
$admin_name = $_SESSION['nama_lengkap'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Pengaduan Warga</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        .stats-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }
        
        .stats-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
        }
        
        .progress {
            height: 10px;
            border-radius: 10px;
        }
        
        .progress-bar {
            border-radius: 10px;
        }
        
        .welcome-section {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            animation: fadeInUp 0.8s ease-out;
        }
        
        /* Chart Loading Styles */
        .chart-loader {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 250px;
            flex-direction: column;
        }

        .spinner-border-custom {
            width: 3rem;
            height: 3rem;
            border: 0.25em solid #dee2e6;
            border-top: 0.25em solid #22c55e;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .chart-loaded {
            display: none;
        }

        .chart-error {
            display: none;
            text-align: center;
            color: #6c757d;
            padding: 2rem;
        }

        /* Custom SweetAlert styling */
        .swal2-popup.swal2-toast {
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .swal2-toast .swal2-icon {
            margin: 0 10px 0 0;
        }

        /* Animation for cards */
        .stats-card {
            animation: fadeInUp 0.6s ease-out;
        }

        .stats-card:nth-child(1) { animation-delay: 0.1s; }
        .stats-card:nth-child(2) { animation-delay: 0.2s; }
        .stats-card:nth-child(3) { animation-delay: 0.3s; }
        .stats-card:nth-child(4) { animation-delay: 0.4s; }
        .stats-card:nth-child(5) { animation-delay: 0.5s; }
        .stats-card:nth-child(6) { animation-delay: 0.6s; }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-tachometer-alt me-2"></i>Dashboard Admin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAdmin" aria-controls="navbarAdmin" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
             <div class="collapse navbar-collapse" id="navbarAdmin">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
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
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-2">Selamat datang, <?php echo htmlspecialchars($admin_name); ?>!</h2>
                    <p class="mb-0 opacity-75">Dashboard Admin - Sistem Pengaduan Warga</p>
                    <small class="opacity-75">Login sebagai: <?php echo ucfirst($_SESSION['role']); ?></small>
                </div>
                <div class="col-md-4 text-end">
                    <i class="fas fa-user-shield fa-4x opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-primary text-white stats-card">
                    <div class="card-body text-center">
                        <div class="stats-icon mb-2">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h6 class="card-title">Total Pengaduan</h6>
                        <h3 class="mb-0"><?php echo $total_pengaduan; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-warning text-white stats-card">
                    <div class="card-body text-center">
                        <div class="stats-icon mb-2">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h6 class="card-title">Menunggu</h6>
                        <h3 class="mb-0"><?php echo $menunggu; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-info text-white stats-card">
                    <div class="card-body text-center">
                        <div class="stats-icon mb-2">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <h6 class="card-title">Diproses</h6>
                        <h3 class="mb-0"><?php echo $diproses; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-success text-white stats-card">
                    <div class="card-body text-center">
                        <div class="stats-icon mb-2">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h6 class="card-title">Selesai</h6>
                        <h3 class="mb-0"><?php echo $selesai; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-danger text-white stats-card">
                    <div class="card-body text-center">
                        <div class="stats-icon mb-2">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <h6 class="card-title">Ditolak</h6>
                        <h3 class="mb-0"><?php echo $ditolak; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-secondary text-white stats-card">
                    <div class="card-body text-center">
                        <div class="stats-icon mb-2">
                            <i class="fas fa-users"></i>
                        </div>
                        <h6 class="card-title">Total Users</h6>
                        <h3 class="mb-0"><?php echo $total_users; ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="row mb-4">
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-bar me-2"></i>Pengaduan per Bulan (<?php echo date('Y'); ?>)</h5>
                    </div>
                    <div class="card-body" style="height: 300px; position: relative;">
                        <!-- Loading indicator -->
                        <div id="monthlyLoader" class="chart-loader">
                            <div class="spinner-border-custom"></div>
                            <small class="mt-2 text-muted">Memuat chart...</small>
                        </div>
                        
                        <!-- Chart canvas -->
                        <canvas id="monthlyChart" class="chart-loaded"></canvas>
                        
                        <!-- Error message -->
                        <div id="monthlyError" class="chart-error">
                            <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                            <p>Gagal memuat chart</p>
                            <button class="btn btn-sm btn-outline-primary" onclick="retryCharts()">Coba Lagi</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie me-2"></i>Pengaduan per Kategori</h5>
                    </div>
                    <div class="card-body" style="height: 300px; position: relative;">
                        <!-- Loading indicator -->
                        <div id="categoryLoader" class="chart-loader">
                            <div class="spinner-border-custom"></div>
                            <small class="mt-2 text-muted">Memuat chart...</small>
                        </div>
                        
                        <!-- Chart canvas -->
                        <canvas id="categoryChart" class="chart-loaded"></canvas>
                        
                        <!-- Error message -->
                        <div id="categoryError" class="chart-error">
                            <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                            <p>Gagal memuat chart</p>
                            <button class="btn btn-sm btn-outline-primary" onclick="retryCharts()">Coba Lagi</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Progress -->
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-progress-bar me-2"></i>Progress Penyelesaian</h5>
                    </div>
                    <div class="card-body">
                        <?php 
                        $progress_selesai = $total_pengaduan > 0 ? ($selesai / $total_pengaduan) * 100 : 0;
                        $progress_diproses = $total_pengaduan > 0 ? ($diproses / $total_pengaduan) * 100 : 0;
                        $progress_menunggu = $total_pengaduan > 0 ? ($menunggu / $total_pengaduan) * 100 : 0;
                        $progress_ditolak = $total_pengaduan > 0 ? ($ditolak / $total_pengaduan) * 100 : 0;
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span><i class="fas fa-check-circle text-success me-1"></i>Selesai</span>
                                <span class="fw-bold"><?php echo number_format($progress_selesai, 1); ?>%</span>
                            </div>
                            <div class="progress mb-1">
                                <div class="progress-bar bg-success" style="width: <?php echo $progress_selesai; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span><i class="fas fa-cogs text-info me-1"></i>Diproses</span>
                                <span class="fw-bold"><?php echo number_format($progress_diproses, 1); ?>%</span>
                            </div>
                            <div class="progress mb-1">
                                <div class="progress-bar bg-info" style="width: <?php echo $progress_diproses; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span><i class="fas fa-clock text-warning me-1"></i>Menunggu</span>
                                <span class="fw-bold"><?php echo number_format($progress_menunggu, 1); ?>%</span>
                            </div>
                            <div class="progress mb-1">
                                <div class="progress-bar bg-warning" style="width: <?php echo $progress_menunggu; ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span><i class="fas fa-times-circle text-danger me-1"></i>Ditolak</span>
                                <span class="fw-bold"><?php echo number_format($progress_ditolak, 1); ?>%</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-danger" style="width: <?php echo $progress_ditolak; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-history me-2"></i>Aktivitas Terkini</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $recent_activity = mysqli_query($conn, "
                            SELECT p.judul_pengaduan, p.status, p.created_at, k.nama_kategori 
                            FROM pengaduan p 
                            JOIN kategori k ON p.kategori_id = k.id 
                            ORDER BY p.created_at DESC 
                            LIMIT 5
                        ");
                        
                        if (mysqli_num_rows($recent_activity) > 0):
                        ?>
                        <div class="list-group list-group-flush">
                            <?php while($activity = mysqli_fetch_assoc($recent_activity)): ?>
                            <div class="list-group-item border-0 px-0">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo htmlspecialchars(substr($activity['judul_pengaduan'], 0, 50)); ?><?php echo strlen($activity['judul_pengaduan']) > 50 ? '...' : ''; ?></h6>
                                    <small><?php echo date('d/m/Y H:i', strtotime($activity['created_at'])); ?></small>
                                </div>
                                <p class="mb-1">
                                    <span class="badge bg-secondary"><?php echo $activity['nama_kategori']; ?></span>
                                    <?php
                                    $badge_class = '';
                                    switch($activity['status']) {
                                        case 'menunggu': $badge_class = 'bg-warning'; break;
                                        case 'diproses': $badge_class = 'bg-info'; break;
                                        case 'selesai': $badge_class = 'bg-success'; break;
                                        case 'ditolak': $badge_class = 'bg-danger'; break;
                                        default: $badge_class = 'bg-secondary';
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($activity['status']); ?></span>
                                </p>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center">Belum ada aktivitas</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts - Load in proper order -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    
    <!-- SweetAlert Login Success -->
    <script>
        // Global variables
        let chartInitialized = false;
        
        // Function to show login success alert
        function showLoginSuccess() {
            Swal.fire({
                icon: 'success',
                title: 'Login Berhasil!',
                html: `
                    <div style="text-align: center;">
                        <p style="margin: 10px 0;"><strong>Selamat datang, <?php echo str_replace("'", "\'", htmlspecialchars($admin_name)); ?>!</strong></p>
                        <p style="margin: 5px 0; color: #6c757d;">Anda berhasil masuk sebagai Administrator</p>
                        <div style="margin-top: 15px;">
                            <i class="fas fa-user-shield" style="font-size: 2rem; color: #28a745;"></i>
                        </div>
                    </div>
                `,
                timer: 4000,
                timerProgressBar: true,
                showConfirmButton: true,
                confirmButtonText: 'Mulai Bekerja',
                confirmButtonColor: '#28a745',
                allowOutsideClick: false,
                allowEscapeKey: false,
                position: 'center',
                showClass: {
                    popup: 'animate__animated animate__fadeInDown animate__faster'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOutUp animate__faster'
                },
                customClass: {
                    popup: 'swal2-large',
                    title: 'swal2-title-custom',
                    content: 'swal2-content-custom'
                }
            }).then((result) => {
                // Initialize charts after alert is closed
                if (!chartInitialized) {
                    initializeCharts();
                    chartInitialized = true;
                }
            });
        }

        // Check if we should show login success alert
        <?php if ($show_login_success): ?>
        document.addEventListener('DOMContentLoaded', function() {
            // Small delay to ensure everything is loaded
            setTimeout(showLoginSuccess, 300);
        });
        <?php else: ?>
        // If no login success alert, initialize charts directly
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                if (!chartInitialized) {
                    initializeCharts();
                    chartInitialized = true;
                }
            }, 500);
        });
        <?php endif; ?>
    </script>

    <!-- Load Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

    <!-- Chart initialization script -->
    <script>
    function initializeCharts() {
        try {
            // Check if Chart.js is loaded
            if (typeof Chart === 'undefined') {
                console.error('Chart.js not loaded');
                showChartError();
                return;
            }
            
            // Hide loaders and show canvas
            hideLoaders();
            showCharts();
            
            // Monthly Chart Data
            const monthlyData = [<?php 
                $months = array_fill(0, 12, 0);
                if (isset($monthly_data) && $monthly_data) {
                    mysqli_data_seek($monthly_data, 0);
                    while($row = mysqli_fetch_assoc($monthly_data)) {
                        $months[$row['bulan']-1] = (int)$row['jumlah'];
                    }
                }
                echo implode(',', $months);
            ?>];
            
            // Create Monthly Chart
            const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
            new Chart(monthlyCtx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                    datasets: [{
                        label: 'Jumlah Pengaduan',
                        data: monthlyData,
                        borderColor: 'rgb(34, 197, 94)',
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        tension: 0.4,
                        fill: true,
                        borderWidth: 3,
                        pointBackgroundColor: 'rgb(34, 197, 94)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            },
                            grid: {
                                color: 'rgba(0, 0, 0, 0.1)'
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(0, 0, 0, 0.1)'
                            }
                        }
                    },
                    elements: {
                        point: {
                            hoverBackgroundColor: 'rgb(34, 197, 94)'
                        }
                    }
                }
            });
            
            // Category Chart Data
            const categoryLabels = [<?php 
                $labels = [];
                if (isset($category_data) && $category_data && mysqli_num_rows($category_data) > 0) {
                    mysqli_data_seek($category_data, 0);
                    while($row = mysqli_fetch_assoc($category_data)) {
                        $labels[] = '"' . str_replace('"', '\"', $row['kategori']) . '"';
                    }
                }
                if (empty($labels)) {
                    $labels[] = '"Belum ada data"';
                }
                echo implode(',', $labels);
            ?>];
            
            const categoryValues = [<?php 
                $values = [];
                if (isset($category_data) && $category_data && mysqli_num_rows($category_data) > 0) {
                    mysqli_data_seek($category_data, 0);
                    while($row = mysqli_fetch_assoc($category_data)) {
                        $values[] = (int)$row['jumlah'];
                    }
                }
                if (empty($values)) {
                    $values[] = 1;
                }
                echo implode(',', $values);
            ?>];
            
            // Create Category Chart
            const categoryCtx = document.getElementById('categoryChart').getContext('2d');
            new Chart(categoryCtx, {
                type: 'doughnut',
                data: {
                    labels: categoryLabels,
                    datasets: [{
                        data: categoryValues,
                        backgroundColor: [
                            '#22c55e',
                            '#3b82f6', 
                            '#f59e0b',
                            '#ef4444',
                            '#8b5cf6',
                            '#06b6d4',
                            '#f97316',
                            '#84cc16',
                            '#ec4899',
                            '#6366f1'
                        ],
                        borderWidth: 2,
                        borderColor: '#fff',
                        hoverBorderWidth: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 15,
                                usePointStyle: true,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#22c55e',
                            borderWidth: 1,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((context.parsed * 100) / total).toFixed(1);
                                    return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                }
                            }
                        }
                    },
                    cutout: '60%',
                    animation: {
                        animateRotate: true,
                        duration: 1000
                    }
                }
            });
            
        } catch (error) {
            console.error('Error initializing charts:', error);
            showChartError();
        }
    }

    // Helper functions
    function hideLoaders() {
        document.getElementById('monthlyLoader').style.display = 'none';
        document.getElementById('categoryLoader').style.display = 'none';
    }

    function showCharts() {
        document.getElementById('monthlyChart').style.display = 'block';
        document.getElementById('categoryChart').style.display = 'block';
    }

    function showChartError() {
        document.getElementById('monthlyError').style.display = 'block';
        document.getElementById('categoryError').style.display = 'block';
    }

    // Retry function for error buttons
    function retryCharts() {
        // Reset chart states
        chartInitialized = false;
        
        // Show loaders again
        document.getElementById('monthlyLoader').style.display = 'flex';
        document.getElementById('categoryLoader').style.display = 'flex';
        document.getElementById('monthlyError').style.display = 'none';
        document.getElementById('categoryError').style.display = 'none';
        document.getElementById('monthlyChart').style.display = 'none';
        document.getElementById('categoryChart').style.display = 'none';
        
        // Retry initialization
        setTimeout(function() {
            initializeCharts();
            chartInitialized = true;
        }, 500);
    }

    // Additional SweetAlert functions for future use
    function showSuccessAlert(title, message) {
        Swal.fire({
            icon: 'success',
            title: title,
            text: message,
            timer: 3000,
            timerProgressBar: true,
            showConfirmButton: false,
            position: 'top-end',
            toast: true,
            customClass: {
                popup: 'swal2-toast-custom'
            }
        });
    }

    function showErrorAlert(title, message) {
        Swal.fire({
            icon: 'error',
            title: title,
            text: message,
            confirmButtonText: 'OK',
            confirmButtonColor: '#dc3545'
        });
    }

    function showConfirmAlert(title, message, callback) {
        Swal.fire({
            title: title,
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#dc3545',
            confirmButtonText: 'Ya, Lanjutkan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed && callback) {
                callback();
            }
        });
    }
    </script>

    <!-- Custom CSS for enhanced SweetAlert styling -->
    <style>
        .swal2-large {
            width: 500px !important;
            max-width: 90vw !important;
        }

        .swal2-title-custom {
            color: #28a745 !important;
            font-size: 1.8rem !important;
            font-weight: 600 !important;
        }

        .swal2-content-custom {
            color: #495057 !important;
            font-size: 1rem !important;
        }

        .swal2-toast-custom {
            border-left: 4px solid #28a745 !important;
        }

        /* Animate.css for SweetAlert */
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translate3d(0, -100%, 0);
            }
            to {
                opacity: 1;
                transform: translate3d(0, 0, 0);
            }
        }

        @keyframes fadeOutUp {
            from {
                opacity: 1;
            }
            to {
                opacity: 0;
                transform: translate3d(0, -100%, 0);
            }
        }

        .animate__animated {
            animation-duration: 0.5s;
            animation-fill-mode: both;
        }

        .animate__faster {
            animation-duration: 0.3s;
        }

        .animate__fadeInDown {
            animation-name: fadeInDown;
        }

        .animate__fadeOutUp {
            animation-name: fadeOutUp;
        }

        /* Enhanced card animations */
        .card {
            opacity: 0;
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .card:nth-child(1) { animation-delay: 0.1s; }
        .card:nth-child(2) { animation-delay: 0.2s; }
        .card:nth-child(3) { animation-delay: 0.3s; }
        .card:nth-child(4) { animation-delay: 0.4s; }

        /* Progress bar animations */
        .progress-bar {
            animation: progressFill 1.5s ease-out;
        }

        @keyframes progressFill {
            from {
                width: 0%;
            }
        }
    </style>

    <!-- Load external script if needed -->
    <script src="../js/script.js"></script>

</body>
</html>
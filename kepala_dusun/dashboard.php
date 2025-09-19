<?php
session_start();
include '../koneksi.php';

// Check if user is logged in and has kepala_dusun role
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['kepala_dusun_1', 'kepala_dusun_2', 'kepala_dusun_3', 'kepala_dusun_4'])) {
    header('Location: ../login.php');
    exit();
}

// Check for login success message
$show_login_success = false;
if (isset($_SESSION['login_success']) && $_SESSION['login_success'] === true) {
    $show_login_success = true;
    unset($_SESSION['login_success']); // Remove the flag after showing
}

// Determine which RW this kepala dusun manages based on role
$rw_list = [];
$dusun_name = '';
switch ($_SESSION['role']) {
    case 'kepala_dusun_1':
        $rw_list = ['01', '02', '03'];
        $dusun_name = 'Dusun I';
        break;
    case 'kepala_dusun_2':
        $rw_list = ['04', '05', '06'];
        $dusun_name = 'Dusun II';
        break;
    case 'kepala_dusun_3':
        $rw_list = ['07', '08', '10'];
        $dusun_name = 'Dusun III';
        break;
    case 'kepala_dusun_4':
        $rw_list = ['09', '11', '12'];
        $dusun_name = 'Dusun IV';
        break;
}

$rw_condition = "'" . implode("','", $rw_list) . "'";

// Get statistics for this kepala dusun's RW
$total_pengaduan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE rw IN ($rw_condition)"))['total'];
$menunggu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE rw IN ($rw_condition) AND status = 'menunggu'"))['total'];
$diproses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE rw IN ($rw_condition) AND status = 'diproses'"))['total'];
$selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE rw IN ($rw_condition) AND status = 'selesai'"))['total'];
$ditolak = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE rw IN ($rw_condition) AND status = 'ditolak'"))['total'];

// Get data per RW for chart
$rw_data = mysqli_query($conn, "SELECT rw, COUNT(*) as jumlah FROM pengaduan WHERE rw IN ($rw_condition) GROUP BY rw ORDER BY rw");

// Get monthly data for this year
$monthly_data = mysqli_query($conn, "SELECT MONTH(created_at) as bulan, COUNT(*) as jumlah FROM pengaduan WHERE rw IN ($rw_condition) AND YEAR(created_at) = YEAR(CURDATE()) GROUP BY MONTH(created_at) ORDER BY bulan");

// Get category data
$category_data = mysqli_query($conn, "SELECT k.nama_kategori AS kategori, COUNT(*) as jumlah FROM pengaduan p JOIN kategori k ON p.kategori_id = k.id WHERE p.rw IN ($rw_condition) GROUP BY k.nama_kategori ORDER BY jumlah DESC");

$kepala_dusun_name = $_SESSION['nama_lengkap'] ?? 'Kepala Dusun';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard <?php echo $dusun_name; ?> - Sistem Pengaduan Warga</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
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
        }
        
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

        .chart-loaded {
            display: none;
        }

        .chart-error {
            display: none;
            text-align: center;
            color: #6c757d;
            padding: 2rem;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard <?php echo $dusun_name; ?></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarKepala" aria-controls="navbarKepala" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarKepala">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <!-- <button class="btn btn-outline-light me-2" id="themeToggle" onclick="toggleTheme()">
                            <i class="fas fa-moon" id="themeIcon"></i>
                        </button> -->
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kelola_pengaduan.php"><i class="fas fa-list me-1"></i>Kelola Pengaduan</a>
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
                    <h2 class="mb-2">Selamat datang, <?php echo htmlspecialchars($kepala_dusun_name); ?>!</h2>
                    <p class="mb-0 opacity-75">Dashboard <?php echo $dusun_name; ?> - RW <?php echo implode(', ', $rw_list); ?></p>
                    <small class="opacity-75">Login sebagai: <?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?></small>
                </div>
                <div class="col-md-4 text-end">
                    <i class="fas fa-user-tie fa-4x opacity-50"></i>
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
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <h6 class="card-title">Total RW</h6>
                        <h3 class="mb-0"><?php echo count($rw_list); ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="row mb-4">
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-bar me-2"></i>Pengaduan per RW</h5>
                    </div>
                    <div class="card-body" style="height: 300px; position: relative;">
                        <div id="rwLoader" class="chart-loader">
                            <div class="spinner-border-custom"></div>
                            <small class="mt-2 text-muted">Memuat chart...</small>
                        </div>
                        <canvas id="rwChart" class="chart-loaded"></canvas>
                        <div id="rwError" class="chart-error">
                            <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                            <p>Gagal memuat chart</p>
                            <button class="btn btn-sm btn-outline-primary" onclick="initializeCharts()">Coba Lagi</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-line me-2"></i>Pengaduan per Bulan (<?php echo date('Y'); ?>)</h5>
                    </div>
                    <div class="card-body" style="height: 300px; position: relative;">
                        <div id="monthlyLoader" class="chart-loader">
                            <div class="spinner-border-custom"></div>
                            <small class="mt-2 text-muted">Memuat chart...</small>
                        </div>
                        <canvas id="monthlyChart" class="chart-loaded"></canvas>
                        <div id="monthlyError" class="chart-error">
                            <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                            <p>Gagal memuat chart</p>
                            <button class="btn btn-sm btn-outline-primary" onclick="initializeCharts()">Coba Lagi</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Progress and Category Chart -->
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
            
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie me-2"></i>Pengaduan per Kategori</h5>
                    </div>
                    <div class="card-body" style="height: 300px; position: relative;">
                        <div id="categoryLoader" class="chart-loader">
                            <div class="spinner-border-custom"></div>
                            <small class="mt-2 text-muted">Memuat chart...</small>
                        </div>
                        <canvas id="categoryChart" class="chart-loaded"></canvas>
                        <div id="categoryError" class="chart-error">
                            <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                            <p>Gagal memuat chart</p>
                            <button class="btn btn-sm btn-outline-primary" onclick="initializeCharts()">Coba Lagi</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/script.js"></script>

    <script>
        let rwChartInstance = null;
        let monthlyChartInstance = null;
        let categoryChartInstance = null;
        let isChartsInitialized = false;

        // Show login success alert
        <?php if ($show_login_success): ?>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Login Berhasil!',
                html: `<div style="text-align: center;">
                        <i class="fas fa-user-tie" style="font-size: 2.5rem; color: #28a745; margin-bottom: 10px;"></i>
                        <p style="margin-bottom: 5px;">Selamat datang, <strong><?php echo htmlspecialchars($kepala_dusun_name); ?></strong></p>
                        <p style="margin-bottom: 5px; color: #6c757d;">Dashboard <?php echo $dusun_name; ?></p>
                        <p style="margin-bottom: 0; color: #6c757d; font-size: 0.9em;">Login sebagai: <?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?></p>
                       </div>`,
                showConfirmButton: true,
                confirmButtonText: 'Mulai Bekerja',
                confirmButtonColor: '#28a745',
                timer: 5000,
                timerProgressBar: true,
                allowOutsideClick: true,
                allowEscapeKey: true,
                background: '#fff',
                customClass: {
                    popup: 'animated fadeInDown'
                },
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer)
                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Optional: Focus on specific element or scroll to stats
                    document.querySelector('.stats-card').scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'nearest' 
                    });
                }
            });
        });
        <?php endif; ?>

        function destroyExistingCharts() {
            if (rwChartInstance) {
                rwChartInstance.destroy();
                rwChartInstance = null;
            }
            if (monthlyChartInstance) {
                monthlyChartInstance.destroy();
                monthlyChartInstance = null;
            }
            if (categoryChartInstance) {
                categoryChartInstance.destroy();
                categoryChartInstance = null;
            }
        }

        function initializeCharts() {
            if (isChartsInitialized) {
                console.log('Charts already initialized, skipping...');
                return;
            }
            
            try {
                if (typeof Chart === 'undefined') {
                    console.error('Chart.js not loaded');
                    showChartError();
                    return;
                }
                
                const rwCanvas = document.getElementById('rwChart');
                const monthlyCanvas = document.getElementById('monthlyChart');
                const categoryCanvas = document.getElementById('categoryChart');
                
                if (!rwCanvas || !monthlyCanvas || !categoryCanvas) {
                    console.error('Canvas elements not found');
                    showChartError();
                    return;
                }
                
                hideLoadersAndErrors();
                
                rwCanvas.style.display = 'block';
                monthlyCanvas.style.display = 'block';
                categoryCanvas.style.display = 'block';
                
                destroyExistingCharts();
                
                // RW Chart Data
                const rwLabels = [];
                const rwValues = [];
                <?php 
                $rw_chart_data = [];
                foreach ($rw_list as $rw) {
                    $rw_chart_data[$rw] = 0;
                }
                if ($rw_data && mysqli_num_rows($rw_data) > 0) {
                    mysqli_data_seek($rw_data, 0);
                    while($row = mysqli_fetch_assoc($rw_data)) {
                        $rw_chart_data[$row['rw']] = (int)$row['jumlah'];
                    }
                }
                foreach ($rw_chart_data as $rw => $count) {
                    echo "rwLabels.push('RW $rw');\n";
                    echo "rwValues.push($count);\n";
                }
                ?>
                
                // Create RW Chart
                const rwCtx = rwCanvas.getContext('2d');
                rwChartInstance = new Chart(rwCtx, {
                    type: 'bar',
                    data: {
                        labels: rwLabels,
                        datasets: [{
                            label: 'Jumlah Pengaduan',
                            data: rwValues,
                            backgroundColor: [
                                'rgba(34, 197, 94, 0.8)',
                                'rgba(59, 130, 246, 0.8)',
                                'rgba(245, 158, 11, 0.8)'
                            ],
                            borderColor: [
                                'rgb(34, 197, 94)',
                                'rgb(59, 130, 246)',
                                'rgb(245, 158, 11)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });

                // Monthly Chart Data
                const monthlyData = [<?php 
                    $months = array_fill(0, 12, 0);
                    if (isset($monthly_data) && $monthly_data && mysqli_num_rows($monthly_data) > 0) {
                        mysqli_data_seek($monthly_data, 0);
                        while($row = mysqli_fetch_assoc($monthly_data)) {
                            $months[$row['bulan']-1] = (int)$row['jumlah'];
                        }
                    }
                    echo implode(',', $months);
                ?>];
                
                // Create Monthly Chart
                const monthlyCtx = monthlyCanvas.getContext('2d');
                monthlyChartInstance = new Chart(monthlyCtx, {
                    type: 'line',
                    data: {
                        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                        datasets: [{
                            label: 'Jumlah Pengaduan',
                            data: monthlyData,
                            borderColor: 'rgb(34, 197, 94)',
                            backgroundColor: 'rgba(34, 197, 94, 0.1)',
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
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
                            $labels[] = '"' . addslashes($row['kategori']) . '"';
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
                const categoryCtx = categoryCanvas.getContext('2d');
                categoryChartInstance = new Chart(categoryCtx, {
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
                                '#84cc16'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
                
                isChartsInitialized = true;
                console.log('Charts initialized successfully');
                
            } catch (error) {
                console.error('Error initializing charts:', error);
                showChartError();
                isChartsInitialized = false;
            }
        }

        function hideLoadersAndErrors() {
            const elements = ['rwLoader', 'monthlyLoader', 'categoryLoader', 'rwError', 'monthlyError', 'categoryError'];
            elements.forEach(id => {
                const element = document.getElementById(id);
                if (element) element.style.display = 'none';
            });
        }

        function showChartError() {
            const rwError = document.getElementById('rwError');
            const monthlyError = document.getElementById('monthlyError');
            const categoryError = document.getElementById('categoryError');
            
            if (rwError) rwError.style.display = 'block';
            if (monthlyError) monthlyError.style.display = 'block';
            if (categoryError) categoryError.style.display = 'block';
        }

        function startChartInitialization() {
            if (typeof Chart === 'undefined') {
                setTimeout(startChartInitialization, 200);
                return;
            }
            initializeCharts();
        }

        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(startChartInitialization, 100);
        });

        window.addEventListener('beforeunload', function() {
            destroyExistingCharts();
        });
    </script>
</body>
</html>
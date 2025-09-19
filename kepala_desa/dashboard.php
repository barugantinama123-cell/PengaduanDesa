<?php
session_start();
include '../koneksi.php';

// Check if user is logged in and has kepala_desa role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'kepala_desa') {
    header('Location: ../login.php');
    exit();
}

// SweetAlert: Set flag after successful login
$show_login_success = false;
if (isset($_SESSION['login_success'])) {
    $show_login_success = true;
    unset($_SESSION['login_success']);
}

// Get nama kepala desa
$kepala_desa_name = $_SESSION['nama_lengkap'] ?? 'Kepala Desa';

// Function to get RW range for each Kepala Dusun
function getRWForKepalasDusun($dusun_number) {
    switch($dusun_number) {
        case 1: return ['01', '02', '03'];
        case 2: return ['04', '05', '06'];
        case 3: return ['07', '08', '10'];
        case 4: return ['09', '11', '12'];
        default: return [];
    }
}

// Get statistics for each Kepala Dusun
$kepala_dusun_stats = [];
for ($i = 1; $i <= 4; $i++) {
    $rw_list = getRWForKepalasDusun($i);
    $rw_condition = "'" . implode("','", $rw_list) . "'";
    
    // Total pengaduan per Kepala Dusun
    $total_query = "SELECT COUNT(*) as total FROM pengaduan WHERE rw IN ($rw_condition)";
    $total_result = mysqli_query($conn, $total_query);
    $total = mysqli_fetch_assoc($total_result)['total'];
    
    // Status breakdown
    $status_query = "SELECT 
        status,
        COUNT(*) as jumlah 
        FROM pengaduan 
        WHERE rw IN ($rw_condition) 
        GROUP BY status";
    $status_result = mysqli_query($conn, $status_query);
    
    $status_data = [
        'menunggu' => 0,
        'diproses' => 0,
        'selesai' => 0,
        'ditolak' => 0
    ];
    
    while ($row = mysqli_fetch_assoc($status_result)) {
        $status_data[$row['status']] = (int)$row['jumlah'];
    }
    
    $kepala_dusun_stats[$i] = [
        'total' => $total,
        'rw_areas' => $rw_list,
        'status' => $status_data,
        'completion_rate' => $total > 0 ? round(($status_data['selesai'] / $total) * 100, 1) : 0
    ];
}

// Get monthly data for comparison chart
$monthly_comparison = [];
for ($i = 1; $i <= 4; $i++) {
    $rw_list = getRWForKepalasDusun($i);
    $rw_condition = "'" . implode("','", $rw_list) . "'";
    
    $monthly_query = "SELECT 
        MONTH(created_at) as bulan, 
        COUNT(*) as jumlah 
        FROM pengaduan 
        WHERE rw IN ($rw_condition) 
        AND YEAR(created_at) = YEAR(CURDATE())
        AND status = 'selesai'
        GROUP BY MONTH(created_at) 
        ORDER BY bulan";
    
    $monthly_result = mysqli_query($conn, $monthly_query);
    $months_data = array_fill(0, 12, 0);
    
    while ($row = mysqli_fetch_assoc($monthly_result)) {
        $months_data[$row['bulan']-1] = (int)$row['jumlah'];
    }
    
    $monthly_comparison[$i] = $months_data;
}

// Get recent activities
$recent_activities = [];
for ($i = 1; $i <= 4; $i++) {
    $rw_list = getRWForKepalasDusun($i);
    $rw_condition = "'" . implode("','", $rw_list) . "'";
    
    $activity_query = "SELECT 
        p.judul_pengaduan,
        p.status,
        p.rw,
        p.updated_at,
        k.nama_kategori
        FROM pengaduan p
        JOIN kategori k ON p.kategori_id = k.id
        WHERE p.rw IN ($rw_condition)
        ORDER BY p.updated_at DESC
        LIMIT 3";
    
    $activity_result = mysqli_query($conn, $activity_query);
    $activities = [];
    
    while ($row = mysqli_fetch_assoc($activity_result)) {
        $activities[] = $row;
    }
    
    $recent_activities[$i] = $activities;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kepala Desa - Monitoring Kinerja Kepala Dusun</title>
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
        
        .welcome-section {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
        }
        
        .dusun-card {
            border-left: 4px solid #28a745;
            margin-bottom: 1rem;
        }
        
        .dusun-card-1 { border-left-color: #28a745; }
        .dusun-card-2 { border-left-color: #17a2b8; }
        .dusun-card-3 { border-left-color: #ffc107; }
        .dusun-card-4 { border-left-color: #dc3545; }
        
        .progress {
            height: 8px;
            border-radius: 10px;
        }
        
        .chart-container {
            position: relative;
            height: 400px;
        }
        
        .completion-badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
        }
        
        .activity-item {
            border-left: 3px solid #28a745;
            padding-left: 1rem;
            margin-bottom: 0.5rem;
        }
        
        .rw-badge {
            display: inline-block;
            background: #e9ecef;
            color: #495057;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
            margin-right: 0.25rem;
            margin-bottom: 0.25rem;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <?php if ($show_login_success): ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Login Berhasil!',
                text: 'Selamat datang, <?php echo addslashes($kepala_desa_name); ?>.',
                timer: 2000,
                showConfirmButton: false
            });
        });
        </script>
        <?php endif; ?>
        
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-chart-line me-2"></i>Dashboard Kepala Desa</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarKepdes" aria-controls="navbarKepdes" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarKepdes">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <!-- <button class="btn btn-outline-light me-2" id="themeToggle" onclick="toggleTheme()">
                            <i class="fas fa-moon" id="themeIcon"></i>
                        </button> -->
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php"><i class="fas fa-chart-line me-1"></i>Dashboard</a>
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
                    <h2 class="mb-2">Selamat datang Bapak <?php echo htmlspecialchars($kepala_desa_name); ?>!</h2>
                    <p class="mb-0 opacity-75">Dashboard Monitoring Kinerja Kepala Dusun</p>
                    <small class="opacity-75">Pantau kinerja penanganan pengaduan masyarakat</small>
                </div>
                <div class="col-md-4 text-end">
                    <i class="fas fa-users-cog fa-4x opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Overview Cards -->
        <div class="row mb-4">
            <?php 
            $colors = ['success', 'info', 'warning', 'danger'];
            $icons = ['fa-users', 'fa-users', 'fa-users', 'fa-users'];
            for ($i = 1; $i <= 4; $i++): 
                $stats = $kepala_dusun_stats[$i];
            ?>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="card bg-<?php echo $colors[$i-1]; ?> text-white stats-card">
                    <div class="card-body text-center">
                        <div class="stats-icon mb-2">
                            <i class="fas <?php echo $icons[$i-1]; ?>"></i>
                        </div>
                        <h6 class="card-title">Kepala Dusun <?php echo $i; ?></h6>
                        <h3 class="mb-1"><?php echo $stats['total']; ?></h3>
                        <small>Total Pengaduan</small>
                        <div class="mt-2">
                            <span class="completion-badge badge bg-light text-dark">
                                <?php echo $stats['completion_rate']; ?>% Selesai
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endfor; ?>
        </div>

        <!-- Detailed Performance -->
        <div class="row mb-4">
            <?php for ($i = 1; $i <= 4; $i++): 
                $stats = $kepala_dusun_stats[$i];
            ?>
            <div class="col-md-6 mb-4">
                <div class="card dusun-card dusun-card-<?php echo $i; ?>">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Kepala Dusun <?php echo $i; ?></h5>
                        <span class="badge bg-<?php echo $colors[$i-1]; ?>"><?php echo $stats['completion_rate']; ?>% Selesai</span>
                    </div>
                    <div class="card-body">
                        <!-- RW Coverage -->
                        <div class="mb-3">
                            <small class="text-muted">Area RW yang dikelola:</small><br>
                            <?php foreach ($stats['rw_areas'] as $rw): ?>
                                <span class="rw-badge">RW <?php echo $rw; ?></span>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Status Breakdown -->
                        <div class="row text-center mb-3">
                            <div class="col-3">
                                <div class="text-warning">
                                    <i class="fas fa-clock"></i><br>
                                    <strong><?php echo $stats['status']['menunggu']; ?></strong><br>
                                    <small>Menunggu</small>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="text-info">
                                    <i class="fas fa-cogs"></i><br>
                                    <strong><?php echo $stats['status']['diproses']; ?></strong><br>
                                    <small>Diproses</small>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="text-success">
                                    <i class="fas fa-check-circle"></i><br>
                                    <strong><?php echo $stats['status']['selesai']; ?></strong><br>
                                    <small>Selesai</small>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="text-danger">
                                    <i class="fas fa-times-circle"></i><br>
                                    <strong><?php echo $stats['status']['ditolak']; ?></strong><br>
                                    <small>Ditolak</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Progress Bar -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <small>Progress Penyelesaian</small>
                                <small class="fw-bold"><?php echo $stats['completion_rate']; ?>%</small>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-<?php echo $colors[$i-1]; ?>" style="width: <?php echo $stats['completion_rate']; ?>%"></div>
                            </div>
                        </div>
                        
                        <!-- Recent Activity -->
                        <div>
                            <small class="text-muted">Aktivitas Terkini:</small>
                            <?php if (!empty($recent_activities[$i])): ?>
                                <?php foreach ($recent_activities[$i] as $activity): ?>
                                <div class="activity-item">
                                    <small class="d-block">
                                        <strong><?php echo htmlspecialchars(substr($activity['judul_pengaduan'], 0, 30)); ?>...</strong>
                                        <span class="badge bg-secondary ms-1">RW <?php echo $activity['rw']; ?></span>
                                        <?php
                                        $badge_class = '';
                                        switch($activity['status']) {
                                            case 'menunggu': $badge_class = 'bg-warning'; break;
                                            case 'diproses': $badge_class = 'bg-info'; break;
                                            case 'selesai': $badge_class = 'bg-success'; break;
                                            case 'ditolak': $badge_class = 'bg-danger'; break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?> ms-1"><?php echo ucfirst($activity['status']); ?></span>
                                    </small>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted small">Belum ada aktivitas</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endfor; ?>
        </div>

        <!-- Comparison Charts -->
        <div class="row mb-4">
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-bar me-2"></i>Perbandingan Pengaduan Selesai per Bulan</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="monthlyComparisonChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie me-2"></i>Tingkat Penyelesaian Kepala Dusun</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="completionRateChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="row mb-4">
            <div class="col-12 text-center">
                <a href="export_pdf.php" target="_blank" class="btn btn-success btn-lg me-3">
                    <i class="fas fa-file-pdf me-2"></i>Export Laporan PDF
                </a>
                <button type="button" class="btn btn-outline-success btn-lg" onclick="window.print()">
                    <i class="fas fa-print me-2"></i>Print Dashboard
                </button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/script.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Monthly Comparison Chart
        const monthlyCtx = document.getElementById('monthlyComparisonChart').getContext('2d');
        const monthlyComparisonChart = new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                datasets: [
                    {
                        label: 'Kepala Dusun I',
                        data: [<?php echo implode(',', $monthly_comparison[1]); ?>],
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Kepala Dusun II',
                        data: [<?php echo implode(',', $monthly_comparison[2]); ?>],
                        borderColor: '#17a2b8',
                        backgroundColor: 'rgba(23, 162, 184, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Kepala Dusun III',
                        data: [<?php echo implode(',', $monthly_comparison[3]); ?>],
                        borderColor: '#ffc107',
                        backgroundColor: 'rgba(255, 193, 7, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Kepala Dusun IV',
                        data: [<?php echo implode(',', $monthly_comparison[4]); ?>],
                        borderColor: '#dc3545',
                        backgroundColor: 'rgba(220, 53, 69, 0.1)',
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    },
                    title: {
                        display: true,
                        text: 'Perbandingan Pengaduan Selesai per Bulan (<?php echo date('Y'); ?>)'
                    }
                },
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
        
        // Completion Rate Chart
        const completionCtx = document.getElementById('completionRateChart').getContext('2d');
        const completionRateChart = new Chart(completionCtx, {
            type: 'doughnut',
            data: {
                labels: ['Kepala Dusun I', 'Kepala Dusun II', 'Kepala Dusun III', 'Kepala Dusun IV'],
                datasets: [{
                    data: [
                        <?php echo $kepala_dusun_stats[1]['completion_rate']; ?>,
                        <?php echo $kepala_dusun_stats[2]['completion_rate']; ?>,
                        <?php echo $kepala_dusun_stats[3]['completion_rate']; ?>,
                        <?php echo $kepala_dusun_stats[4]['completion_rate']; ?>
                    ],
                    backgroundColor: [
                        '#28a745',
                        '#17a2b8',
                        '#ffc107',
                        '#dc3545'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    title: {
                        display: true,
                        text: 'Persentase Tingkat Penyelesaian'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed + '%';
                            }
                        }
                    }
                }
            }
        });
    });
    </script>
</body>
</html>
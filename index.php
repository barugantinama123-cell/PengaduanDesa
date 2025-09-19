<?php
session_start();
require_once 'koneksi.php';
$stats = get_stats($conn);

// Fetch Kepala Desa data
$kepala_desa_query = "SELECT * FROM kepala_desa ORDER BY created_at DESC LIMIT 1";
$kepala_desa_result = mysqli_query($conn, $kepala_desa_query);
$kepala_desa = mysqli_fetch_assoc($kepala_desa_result);

// Fetch Kepala Dusun data
$kepala_dusun_query = "SELECT * FROM kepala_dusun ORDER BY dusun";
$kepala_dusun_result = mysqli_query($conn, $kepala_dusun_query);
$kepala_dusun_list = [];
while ($row = mysqli_fetch_assoc($kepala_dusun_result)) {
    $kepala_dusun_list[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
   <link rel="icon" type="image/png" href="images/lambang.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPANDU - Sistem Informasi Pengaduan Terpadu Desa Linggar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Stats card background always white */
        .stats-card {
            background: #fff !important;
            box-shadow: 0 4px 24px rgba(0,0,0,0.07);
            border-radius: 1.2rem;
        }
        /* Make burger menu icon (navbar-toggler-icon) white */
        .navbar-toggler {
            border-color: rgba(255,255,255,0.7);
            box-shadow: 0 2px 8px 0 rgba(255,255,255,0.10); /* soft white shadow */
            transition: box-shadow 0.2s;
        }
        .navbar-toggler:focus, .navbar-toggler:hover {
            box-shadow: 0 4px 16px 0 rgba(255,255,255,0.13); /* slightly stronger but still soft */
        }
        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255,255,255,1%29' stroke-width='2' stroke-linecap='round' stroke-miterlimit='10' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
        .stats-number {
            font-size: 2.5rem;
            font-weight: bold;
        }
        :root {
            --primary-color: #16a34a;
            --primary-color-rgb: 22, 163, 74;
            --secondary-color: #059669;
            --secondary-color-rgb: 5, 150, 105;
            --accent-color: #10b981;
            --success-color: #22c55e;
            --warning-color: #f59e0b;
            --error-color: #ef4444;
            --dark-bg: #0f172a;
            --dark-surface: #1e293b;
            --dark-card: #334155;
            --dark-text: #f1f5f9;
            --dark-text-muted: #94a3b8;
            --light-bg: #ffffff;
            --light-surface: #f8fafc;
            --light-card: #ffffff;
            --light-text: #1e293b;
            --light-text-muted: #64748b;
        }

        /* Dark Theme Variables */
        [data-theme="dark"] {
            --bg-color: var(--dark-bg);
            --surface-color: var(--dark-surface);
            --card-color: var(--dark-card);
            --text-color: var(--dark-text);
            --text-muted: var(--dark-text-muted);
            --border-color: #475569;
        }

        /* Ensure all text and label in about-section and vision-box readable in dark mode */
        [data-theme="dark"] .about-section,
        [data-theme="dark"] .about-section *,
        [data-theme="dark"] .vision-box,
        [data-theme="dark"] .vision-box *,
        [data-theme="dark"] .feature-label,
        [data-theme="dark"] .feature-label.fw-bold,
        [data-theme="dark"] .feature-label.text-dark {
            color: var(--text-color) !important;
        }

        /* About Section: force white text for all description in dark mode */
        [data-theme="dark"] .bg-light,
        [data-theme="dark"] .bg-light h2,
        [data-theme="dark"] .bg-light p,
        [data-theme="dark"] .bg-light span,
        [data-theme="dark"] .bg-light .fw-semibold,
        [data-theme="dark"] .bg-light .vision-box,
        [data-theme="dark"] .bg-light .vision-box *,
        [data-theme="dark"] .bg-light .lead {
            color: #fff !important;
        }

        /* Services Section: force white text for all description in dark mode */
        [data-theme="dark"] .py-5:not(.cta-section),
        [data-theme="dark"] .py-5:not(.cta-section) h2,
        [data-theme="dark"] .py-5:not(.cta-section) p,
        [data-theme="dark"] .py-5:not(.cta-section) span,
        [data-theme="dark"] .py-5:not(.cta-section) .fw-semibold,
        [data-theme="dark"] .py-5:not(.cta-section) .card-title,
        [data-theme="dark"] .py-5:not(.cta-section) .card-text,
        [data-theme="dark"] .py-5:not(.cta-section) .lead {
            color: #fff !important;
        }

        [data-theme="dark"] .text-success,
        [data-theme="dark"] .text-warning,
        [data-theme="dark"] .text-info {
            filter: brightness(1.2) contrast(1.2);
        }
        /* Light Theme Variables */
        [data-theme="light"] {
            --bg-color: var(--light-bg);
            --surface-color: var(--light-surface);
            --card-color: var(--light-card);
            --text-color: var(--light-text);
            --text-muted: var(--light-text-muted);
            --border-color: #e2e8f0;
        }

        /* Global Styles */
        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }

        /* Header Styles - FIXED NAVBAR */
        .header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        /* Fixed Navbar Height */
        .navbar {
            min-height: 60px !important;
            padding-top: 0.5rem !important;
            padding-bottom: 0.5rem !important;
        }

        /* Brand Styling - FIXED LAYOUT */
      .navbar-brand {
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            font-size: 1.25rem;
            color: white !important;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0;
            letter-spacing: 0.2px;
        }

        .brand-text {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .brand-main {
            font-family: 'Inter', sans-serif;
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
            letter-spacing: 0.5px;
        }

       .brand-subtitle {
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            font-weight: 400;
            opacity: 0.9;
            color: white;
            margin-left: 0.1rem;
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
            .brand-text {
                flex-direction: column;
                gap: 0.25rem;
                align-items: flex-start;
            }
            .navbar {
                padding-top: 0.4rem !important;
                padding-bottom: 0.4rem !important;
            }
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

        .theme-toggle {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .theme-toggle:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: scale(1.1);
        }

        /* Enhanced Hero Section - REMOVED PARALLAX EFFECT */
        .enhanced-hero {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            position: relative;
            overflow: hidden;
            min-height: 70vh;
            display: flex;
            align-items: center;
        }

        .enhanced-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><polygon fill="rgba(255,255,255,0.05)" points="0,0 1000,300 1000,1000 0,700"/><circle cx="200" cy="200" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="800" cy="600" r="3" fill="rgba(255,255,255,0.1)"/><circle cx="600" cy="100" r="1" fill="rgba(255,255,255,0.1)"/></svg>');
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .hero-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: white;
        }

        .hero-content h1 {
            font-size: 4rem;
            font-weight: 800;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .hero-content .lead {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            opacity: 0.95;
        }

        /* Stats Section */
        .stats-enhanced {
            background: var(--card-color);
            margin-top: -50px;
            position: relative;
            z-index: 10;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            padding: 30px;
            border: 1px solid var(--border-color);
        }

        [data-theme="dark"] .stats-enhanced {
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .stats-card {
            padding: 1.5rem;
            border-radius: 15px;
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        [data-theme="dark"] .stats-card:hover {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary-color);
        }

        .stats-label {
            color: var(--text-muted);
            font-weight: 500;
            margin-top: 0.5rem;
        }

        /* Village Information Section */
        .village-info-section {
            background: var(--surface-color);
            background-image: 
                radial-gradient(circle at 25% 25%, rgba(22, 163, 74, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 75% 75%, rgba(5, 150, 105, 0.1) 0%, transparent 50%);
            padding: 80px 0;
            position: relative;
        }

        [data-theme="dark"] .village-info-section {
            background-image: 
                radial-gradient(circle at 25% 25%, rgba(22, 163, 74, 0.2) 0%, transparent 50%),
                radial-gradient(circle at 75% 75%, rgba(5, 150, 105, 0.2) 0%, transparent 50%);
        }
        
        .village-card {
            background: var(--card-color);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        [data-theme="dark"] .village-card {
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }
        
        .village-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
        }
        
        .village-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }
        
        .village-name {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            position: relative;
            z-index: 1;
        }
        
        .village-slogan {
            font-size: 1.2rem;
            font-style: italic;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        
        .kades-section {
            padding: 40px;
            color: var(--text-color);
        }
        
        .kades-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid var(--primary-color);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s ease;
        }
        
        .kades-photo:hover {
            transform: scale(1.05);
        }

        /* Kepala Dusun Styles */
        .kepala-dusun-section {
            background: var(--bg-color);
            padding: 80px 0;
        }

        .kepala-dusun-card {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
        }

        [data-theme="dark"] .kepala-dusun-card {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .kepala-dusun-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        [data-theme="dark"] .kepala-dusun-card:hover {
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
        }

        .dusun-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary-color);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
        }

        .dusun-photo:hover {
            transform: scale(1.1);
            border-color: var(--secondary-color);
        }

        .dusun-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
        }

        .dusun-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="20" cy="20" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="80" cy="80" r="1" fill="rgba(255,255,255,0.1)"/></svg>');
            opacity: 0.3;
        }

        .dusun-name {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
            position: relative;
            z-index: 1;
        }

        .dusun-contact {
            font-size: 0.9rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        
        .office-photo {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        [data-theme="dark"] .office-photo {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        
        .office-photo:hover {
            transform: translateY(-5px);
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding: 15px;
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .contact-item:hover {
            background: var(--primary-color);
            color: white;
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(22, 163, 74, 0.3);
        }
        
        .contact-icon {
            width: 45px;
            height: 45px;
            background: var(--primary-color);
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .contact-item:hover .contact-icon {
            background: white;
            color: var(--primary-color);
        }

        /* Cards */
        .card {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        [data-theme="dark"] .card:hover {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        /* Background Sections */
        .bg-light {
            background-color: var(--surface-color) !important;
        }

        /* Buttons */
        .btn-light {
            background-color: white;
            border-color: white;
            color: var(--primary-color);
        }

        .btn-light:hover {
            background-color: var(--surface-color);
            border-color: var(--surface-color);
            color: var(--primary-color);
        }

        .btn-outline-light:hover {
            background-color: white;
            border-color: white;
            color: var(--primary-color);
        }

        /* Footer */
        .footer {
            background: linear-gradient(135deg, var(--dark-bg), var(--dark-surface));
            color: var(--dark-text);
            padding: 60px 0 30px;
        }

        .footer a {
            color: var(--dark-text-muted);
            transition: color 0.3s ease;
        }

        .footer a:hover {
            color: white;
        }

        /* Text Colors */
        .text-muted {
            color: var(--text-muted) !important;
        }

        /* Vision Box */
        .vision-box {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-left: 4px solid var(--primary-color);
        }

        /* Service Icons Colors */
        .text-primary {
            color: var(--primary-color) !important;
        }

        .text-success {
            color: var(--success-color) !important;
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }

        /* Enhanced scrollbar for webkit browsers */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: var(--surface-color);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--secondary-color);
        }

        /* Default Photo Placeholder */
        .photo-placeholder {
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, #f0f0f0, #e0e0e0);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 2rem;
            border-radius: inherit;
        }

        [data-theme="dark"] .photo-placeholder {
            background: linear-gradient(45deg, #374151, #4b5563);
            color: #9ca3af;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-content h1 {
                font-size: 2.5rem;
            }
            
            .village-name {
                font-size: 2rem;
            }
            
            .kades-section {
                padding: 20px;
            }
            
            .kades-photo {
                width: 120px;
                height: 120px;
            }

            .dusun-photo {
                width: 100px;
                height: 100px;
            }

            .stats-enhanced {
                margin-top: -30px;
                padding: 20px;
            }

            .contact-item {
                padding: 12px;
            }
        }

        @media (max-width: 576px) {
            .kepala-dusun-card {
                margin-bottom: 20px;
            }
            
            .dusun-name {
                font-size: 1.3rem;
            }
        }

        /* Ripple effect styles */
        .btn {
            position: relative;
            overflow: hidden;
        }
        
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            animation: ripple-animation 0.6s linear;
            pointer-events: none;
        }
        
        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* Loading animation */
        .loading {
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.6s ease;
        }
        
        .loaded {
            opacity: 1;
            transform: translateY(0);
        }

        /* Smooth Transitions */
        * {
            transition: color 0.3s ease, background-color 0.3s ease, border-color 0.3s ease;
        }
    </style>
</head>
<body>
<?php if (isset($_SESSION['logout_success'])): ?>
<script>
Swal.fire({
    icon: 'success',
    title: 'Logout Berhasil!',
    text: 'Anda telah berhasil logout.',
    timer: 2500,
    timerProgressBar: true,
    showConfirmButton: false,
    toast: true,
    position: 'center'
});
</script>
<?php unset($_SESSION['logout_success']); endif; ?>
    <!-- Header -->
    <header class="header">
        <nav class="navbar navbar-expand-lg navbar-dark bg-success fixed-top shadow">
            <div class="container">
                <a class="navbar-brand" href="index.php">
                    <i class="fas fa-home me-2"></i>
                    <span>SIPANDU</span>
                    <small class="d-block">Desa Linggar</small>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                    <ul class="navbar-nav align-items-lg-center mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link active" href="index.php">
                                <i class="fas fa-home me-1"></i> Beranda
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pengaduan.php"><i class="fas fa-plus-circle me-1"></i> Buat Pengaduan</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="riwayat.php"><i class="fas fa-history me-1"></i> Riwayat</a>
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

    <!-- Enhanced Hero Section -->
    <section class="enhanced-hero hero">
        <div class="container">
            <div class="hero-content">
                <div class="mb-3" data-aos="fade-up">
                    <img src="images/lambang.png" alt="Logo Desa Linggar" style="height:80px;width:auto;display:block;margin-left:auto;margin-right:auto;">
                </div>
                <h1 data-aos="fade-up">SIPANDU</h1>
                <p data-aos="fade-up" data-aos-delay="200">
                    Sistem Informasi Pengaduan Terpadu Desa Linggar<br>
                    <em>"Linggar Manunggal"</em> - Bersatu dalam Membangun Desa
                </p>
                <p data-aos="fade-up" data-aos-delay="300" class="lead">
                    Sampaikan keluhan, aspirasi, dan laporan Anda kepada Kepala Dusun dengan mudah dan transparan
                </p>
                <div data-aos="fade-up" data-aos-delay="400">
                    <a href="pengaduan.php" class="btn btn-light btn-lg me-3">
                        <i class="fas fa-plus-circle me-2"></i>
                        Buat Pengaduan
                    </a>
                    <a href="riwayat.php" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-search me-2"></i>
                        Cek Status
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Enhanced Stats Section -->
    <section class="py-5">
        <div class="container">
            <div class="stats-enhanced" data-aos="fade-up">
                <div class="row g-4">
                    <div class="col-md-3">
                        <div class="stats-card text-center">
                            <div class="stats-number"><?= $stats['total_pengaduan'] ?></div>
                            <div class="stats-label">Total Pengaduan</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card text-center">
                            <div class="stats-number text-warning"><?= $stats['menunggu'] ?></div>
                            <div class="stats-label">Menunggu</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card text-center">
                            <div class="stats-number text-info"><?= $stats['diproses'] ?></div>
                            <div class="stats-label">Diproses</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card text-center">
                            <div class="stats-number text-success"><?= $stats['selesai'] ?></div>
                            <div class="stats-label">Selesai</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Village Information Section -->
    <section class="village-info-section">
        <div class="container">
            <div class="village-card fadein-up" id="villageCard">
                <div class="village-header fadein-up" style="animation-delay:0.1s;">
                    <h1 class="village-name fadein-up" style="animation-delay:0.2s;">TENTANG KANTOR DESA LINGGAR</h1>
                    <p class="village-slogan fadein-up" style="animation-delay:0.3s;">"Linggar Manunggal"</p>
                </div>
                <div class="kades-section">
                    <div class="row align-items-center">
                        <div class="col-lg-4 text-center mb-4 mb-lg-0 fadein-up" style="animation-delay:0.4s;">
                            <?php if($kepala_desa && !empty($kepala_desa['foto'])): ?>
                                <img src="uploads/kepala_desa/<?= htmlspecialchars($kepala_desa['foto']) ?>" alt="Foto Kepala Desa" class="kades-photo mb-3 fadein-up" style="animation-delay:0.5s;">
                            <?php else: ?>
                                <div class="kades-photo mb-3 fadein-up photo-placeholder" style="animation-delay:0.5s;">
                                    <i class="fas fa-user"></i>
                                </div>
                            <?php endif; ?>
                            <h4 class="mb-1 fadein-up" style="animation-delay:0.6s;">
                                <?= $kepala_desa ? htmlspecialchars($kepala_desa['nama']) : 'Bapak Udung Hidayat' ?>
                            </h4>
                            <p class="text-muted mb-0 fadein-up" style="animation-delay:0.7s;">
                                <?= $kepala_desa ? htmlspecialchars($kepala_desa['jabatan']) : 'Kepala Desa Linggar' ?>
                            </p>
                        </div>
                        <div class="col-lg-4 mb-4 mb-lg-0 fadein-up" style="animation-delay:0.8s;">
                            <img src="images/desa.jpg" alt="Kantor Desa Linggar" class="office-photo fadein-up" style="animation-delay:0.9s;">
                            <h5 class="mt-3 mb-2 fadein-up" style="animation-delay:1.0s;">Kantor Desa Linggar</h5>
                            <p class="text-muted small fadein-up" style="animation-delay:1.1s;">Pusat pelayanan masyarakat yang modern dan terpadu</p>
                        </div>
                        <div class="col-lg-4 fadein-up" style="animation-delay:1.2s;">
                            <h5 class="mb-4" style="color: var(--primary-color);">Kontak & Alamat</h5>
                            <ul class="list-unstyled" style="font-size:1.15rem;">
                                <li class="mb-2 d-flex align-items-center village-contact-item fadein-up" style="animation-delay:1.3s;">
                                    <i class="fas fa-map-marker-alt me-2 village-contact-icon"></i>
                                    <span>Jl. Warung Cina No.26 Linggar</span>
                                </li>
                                <li class="mb-2 d-flex align-items-center village-contact-item fadein-up" style="animation-delay:1.4s;">
                                    <i class="fas fa-map-marker-alt me-2 village-contact-icon"></i>
                                    <span>Kec. Rancaekek, Kab. Bandung</span>
                                </li>
                                <li class="mb-2 d-flex align-items-center village-contact-item fadein-up" style="animation-delay:1.5s;">
                                    <i class="fas fa-phone me-2 village-contact-icon"></i>
                                    <span>02287834080</span>
                                </li>
                                <li class="mb-2 d-flex align-items-center village-contact-item fadein-up" style="animation-delay:1.6s;">
                                    <i class="fas fa-envelope me-2 village-contact-icon"></i>
                                    <span class="village-contact-email">Linggardesa@gmail.com</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Kepala Dusun Section -->
    <section class="kepala-dusun-section">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <div class="kategori-green-box d-inline-block px-4 py-3 mb-2">
                    <h2 class="kategori-title mb-1">Kepala Dusun</h2>
                    <p class="lead kategori-lead mb-0">Mengenal Para Kepala Dusun di Desa Linggar</p>
                </div>
            </div>
            
            <div class="row g-4">
                <?php if(empty($kepala_dusun_list)): ?>
                    <!-- Default Kepala Dusun if no data in database -->
                    <?php
                    $default_dusun = [
                        ['dusun' => 'Dusun I', 'nama' => 'Kepala Dusun I', 'no_telepon' => '-', 'alamat' => 'Desa Linggar'],
                        ['dusun' => 'Dusun II', 'nama' => 'Kepala Dusun II', 'no_telepon' => '-', 'alamat' => 'Desa Linggar'],
                        ['dusun' => 'Dusun III', 'nama' => 'Kepala Dusun III', 'no_telepon' => '-', 'alamat' => 'Desa Linggar'],
                        ['dusun' => 'Dusun IV', 'nama' => 'Kepala Dusun IV', 'no_telepon' => '-', 'alamat' => 'Desa Linggar']
                    ];
                    ?>
                    <?php foreach($default_dusun as $index => $dusun): ?>
                        <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="<?= ($index + 1) * 100 ?>">
                            <div class="kepala-dusun-card">
                                <div class="dusun-header">
                                    <h4 class="dusun-name"><?= htmlspecialchars($dusun['dusun']) ?></h4>
                                    <p class="dusun-contact mb-0">
                                        <i class="fas fa-phone me-1"></i><?= htmlspecialchars($dusun['no_telepon']) ?>
                                    </p>
                                </div>
                                <div class="card-body text-center p-4">
                                    <div class="dusun-photo photo-placeholder mx-auto mb-3">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <h5 class="card-title mb-2"><?= htmlspecialchars($dusun['nama']) ?></h5>
                                    <p class="card-text text-muted">
                                        <i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($dusun['alamat']) ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php foreach($kepala_dusun_list as $index => $dusun): ?>
                        <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="<?= ($index + 1) * 100 ?>">
                            <div class="kepala-dusun-card">
                                <div class="dusun-header">
                                    <h4 class="dusun-name"><?= htmlspecialchars($dusun['dusun']) ?></h4>
                                    <p class="dusun-contact mb-0">
                                        <i class="fas fa-phone me-1"></i><?= htmlspecialchars($dusun['no_telepon']) ?>
                                    </p>
                                </div>
                                <div class="card-body text-center p-4">
                                    <?php if(!empty($dusun['foto'])): ?>
                                        <img src="uploads/kepala_dusun/<?= htmlspecialchars($dusun['foto']) ?>" alt="Foto <?= htmlspecialchars($dusun['nama']) ?>" class="dusun-photo mx-auto mb-3">
                                    <?php else: ?>
                                        <div class="dusun-photo photo-placeholder mx-auto mb-3">
                                            <i class="fas fa-user"></i>
                                        </div>
                                    <?php endif; ?>
                                    <h5 class="card-title mb-2"><?= htmlspecialchars($dusun['nama']) ?></h5>
                                    <p class="card-text text-muted">
                                        <i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($dusun['alamat']) ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <style>
        /* Smooth fade-in-up animation for all elements in village-info-section */
        .fadein-up {
            opacity: 0;
            transform: translateY(40px);
            animation: fadeinUpVillage 1s cubic-bezier(.23,1.02,.32,1) forwards;
        }
        @keyframes fadeinUpVillage {
            to {
                opacity: 1;
                transform: none;
            }
        }
        
        .kategori-green-box {
            background: linear-gradient(135deg, #16a34a 80%, #22c55e 100%);
            color: #fff;
            border-radius: 1rem;
            box-shadow: 0 4px 16px rgba(22,163,74,0.10);
            border: 2px solid #16a34a;
            font-family: 'Inter', sans-serif;
            max-width: 480px;
        }
        .kategori-green-box .kategori-title,
        .kategori-green-box .kategori-lead {
            color: #fff !important;
            text-shadow: 0 1px 4px rgba(0,0,0,0.10);
        }
        </style>
        <script>
        // On DOMContentLoaded, trigger fade-in for all .fadein-up elements with their delays
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.village-info-section .fadein-up').forEach(function(el) {
                el.style.animationPlayState = 'running';
            });
        });
        </script>
    </section>

    <!-- About Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6" data-aos="slide-left">
                    <h2 class="mb-4">Tentang SIPANDU</h2>
                    <p class="lead mb-4">
                        SIPANDU (Sistem Informasi Pengaduan Terpadu) adalah platform digital yang memudahkan masyarakat Desa Linggar untuk menyampaikan keluhan, aspirasi, dan laporan kepada Kepala Desa secara online.
                    </p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-check-circle text-success me-3 fs-4"></i>
                                <span class="fw-semibold">Mudah Digunakan</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-clock text-primary me-3 fs-4"></i>
                                <span class="fw-semibold">Respon Cepat</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-eye text-info me-3 fs-4"></i>
                                <span class="fw-semibold">Transparan</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-shield-alt text-warning me-3 fs-4"></i>
                                <span class="fw-semibold">Aman & Terpercaya</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 p-4 vision-box rounded-3 shadow-sm">
                        <h5 class="text-primary mb-3">
                            <i class="fas fa-quote-left me-2"></i>Visi Desa Linggar
                        </h5>
                        <p class="mb-0 fst-italic">
                            "Mewujudkan Desa Linggar yang maju, sejahtera, dan berkarakter dengan semangat Linggar Manunggal"
                        </p>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="slide-right">
                    <div class="position-relative">
                        <img src="images/pemandangan.jpg" alt="Pemandangan Desa Linggar" class="img-fluid rounded-3 shadow-lg">
                        <div class="position-absolute bottom-0 start-0 end-0 bg-dark bg-opacity-75 text-white p-3 rounded-bottom-3">
                            <h6 class="mb-1">Pemandangan Desa Linggar</h6>
                            <small>Desa yang asri dan sejahtera</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5 kategori-section-header" data-aos="fade-up">
                <div class="kategori-green-box d-inline-block px-4 py-3 mb-2">
                    <h2 class="kategori-title mb-1">Kategori Pengaduan</h2>
                    <p class="lead kategori-lead mb-0">Berbagai jenis pengaduan yang dapat Anda sampaikan</p>
                </div>
            </div>
            
            <div class="row g-4">
                <?php
                $result = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");
                $kategori = [];
                if ($result) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $kategori[] = $row;
                    }
                    mysqli_free_result($result);
                }
                $icons = [
                    'Infrastruktur' => 'fas fa-road',
                    'Air Bersih' => 'fas fa-tint',
                    'Kebersihan' => 'fas fa-broom',
                    'Keamanan' => 'fas fa-shield-alt',
                    'Kesehatan' => 'fas fa-heartbeat',
                    'Pendidikan' => 'fas fa-graduation-cap',
                    'Ekonomi' => 'fas fa-coins',
                    'Lainnya' => 'fas fa-ellipsis-h'
                ];
                foreach ($kategori as $index => $kat):
                    $delay = ($index + 1) * 100;
                ?>
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
                    <div class="card h-100 text-center kategori-card">
                        <div class="card-body">
                            <i class="<?= $icons[$kat['nama_kategori']] ?? 'fas fa-info-circle' ?> fa-3x text-primary mb-3"></i>
                            <h5 class="card-title"><?= $kat['nama_kategori'] ?></h5>
                            <p class="card-text"><?= $kat['deskripsi'] ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5 cta-section">
        <div class="container text-center text-white">
            <div data-aos="fade-up">
                <h2 class="mb-4">Siap Menyampaikan Pengaduan?</h2>
                <p class="lead mb-4">
                    Jangan ragu untuk menyampaikan keluhan, aspirasi, atau laporan Anda. 
                    Kami siap membantu menyelesaikan permasalahan di Desa Linggar dengan semangat "Linggar Manunggal".
                </p>
                <a href="pengaduan.php" class="btn btn-light btn-lg me-3">
                    <i class="fas fa-plus-circle me-2"></i>
                    Buat Pengaduan Sekarang
                </a>
                <a href="riwayat.php" class="btn btn-outline-light btn-lg">
                    <i class="fas fa-search me-2"></i>
                    Cek Status Pengaduan
                </a>
            </div>
        </div>
    </section>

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
                        <a href="https://www.instagram.com/desalinggar?igsh=dWdzbzcyM2s5b2dk" class="btn btn-outline-light btn-sm" title="Instagram" target="_blank">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="https://www.tiktok.com/@desalinggar?_t=ZS-8yb6DAoZLNd&_r=1" class="btn btn-outline-light btn-sm" title="TikTok" target="_blank">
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
                <div class="col-md-2">
                    <h5>Menu</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-decoration-none">Beranda</a></li>
                        <li class="mb-2"><a href="pengaduan.php" class="text-decoration-none">Buat Pengaduan</a></li>
                        <li class="mb-2"><a href="riwayat.php" class="text-decoration-none">Riwayat</a></li>
                    </ul>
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
            const currentTheme = html.getAttribute('data-theme');
            
            if (currentTheme === 'dark') {
                html.setAttribute('data-theme', 'light');
                themeIcon.className = 'fas fa-moon';
                localStorage.setItem('theme', 'light');
            } else {
                html.setAttribute('data-theme', 'dark');
                themeIcon.className = 'fas fa-sun';
                localStorage.setItem('theme', 'dark');
            }
        }
        
        // Load saved theme
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            const html = document.documentElement;
            const themeIcon = document.getElementById('theme-icon');
            
            html.setAttribute('data-theme', savedTheme);
            themeIcon.className = savedTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        });
        
        // Counter animation
        function animateCounter(element, target) {
            let current = 0;
            const increment = target / 50;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    current = target;
                    clearInterval(timer);
                }
                element.textContent = Math.floor(current);
            }, 30);
        }
        
        // Animate counters when in view
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const target = parseInt(entry.target.textContent);
                    animateCounter(entry.target, target);
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.5
        });
        
        document.querySelectorAll('.stats-number').forEach(counter => {
            observer.observe(counter);
        });
        
        // Enhanced hover effects for contact items
        document.querySelectorAll('.contact-item').forEach(item => {
            item.addEventListener('mouseenter', function() {
                this.style.transform = 'translateX(10px) scale(1.02)';
                this.style.boxShadow = '0 8px 25px rgba(22, 163, 74, 0.3)';
            });
            
            item.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0) scale(1)';
                this.style.boxShadow = '';
            });
        });
        
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Add loading animation for images
        document.querySelectorAll('img').forEach(img => {
            img.addEventListener('load', function() {
                this.style.opacity = '0';
                this.style.transition = 'opacity 0.3s ease';
                setTimeout(() => {
                    this.style.opacity = '1';
                }, 100);
            });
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
        
        // Add ripple effect to buttons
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
                    ripple.remove();
                }, 600);
            });
        });
    </script>
</body>
</html>
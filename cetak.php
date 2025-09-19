<?php
require_once 'koneksi.php';

// Ambil ID pengaduan dari parameter
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id == 0) {
    die('ID Pengaduan tidak valid');
}

// Ambil data pengaduan
$query = "SELECT p.*, k.nama_kategori 
          FROM pengaduan p 
          JOIN kategori k ON p.kategori_id = k.id 
          WHERE p.id = $id";

$result = mysqli_query($conn, $query);
$pengaduan = mysqli_fetch_assoc($result);

if (!$pengaduan) {
    die('Pengaduan tidak ditemukan');
}

// Function untuk status dalam bahasa Indonesia
function getStatusText($status) {
    switch($status) {
        case 'menunggu': return 'Menunggu';
        case 'diproses': return 'Sedang Diproses';
        case 'selesai': return 'Selesai';
        case 'ditolak': return 'Ditolak';
        default: return 'Tidak Diketahui';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/lambang.png">
    <title>Bukti Laporan Pengaduan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
        }
        
        .cetak-container {
            max-width: 21cm;
            margin: 1rem auto;
            background: white;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
            min-height: 29.7cm;
        }
        
        .header-section {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 1rem;
            text-align: center;
        }
        
        .content-section {
            padding: 1.5rem;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .info-item {
            margin-bottom: 0.75rem;
        }
        
        .info-label {
            font-weight: 600;
            color: #495057;
            font-size: 12px;
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            color: #212529;
            font-size: 13px;
            word-wrap: break-word;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10px;
        }
        
        .status-menunggu { background-color: #fff3cd; color: #856404; }
        .status-diproses { background-color: #d1ecf1; color: #0c5460; }
        .status-selesai { background-color: #d4edda; color: #155724; }
        .status-ditolak { background-color: #f8d7da; color: #721c24; }
        
        .section-title {
            color: #28a745;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 0.75rem;
            padding-bottom: 0.25rem;
            border-bottom: 2px solid #28a745;
        }
        
        .pengaduan-content {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            border-left: 4px solid #28a745;
            font-size: 12px;
            line-height: 1.4;
            max-height: 8cm;
            overflow: hidden;
        }
        
        .nomor-pengaduan {
            background-color: #28a745;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            text-align: center;
            margin-bottom: 1rem;
            font-weight: bold;
            font-size: 16px;
        }
        
        .footer-section {
            background-color: #f8f9fa;
            padding: 1rem;
            border-top: 1px solid #dee2e6;
            text-align: center;
            font-size: 11px;
            color: #6c757d;
        }
        
        @media print {
            body {
                background-color: white;
                margin: 0;
                padding: 0;
                font-size: 12px;
            }
            
            .cetak-container {
                box-shadow: none;
                margin: 0;
                border-radius: 0;
                min-height: auto;
                page-break-inside: avoid;
            }
            
            .no-print {
                display: none !important;
            }
            
            .header-section {
                background: none !important;
                color: #222 !important;
                border-bottom: 2px solid #28a745;
                padding: 0.5rem;
            }
            
            .header-section h3, .header-section h4 {
                color: #222 !important;
                margin: 0.25rem 0;
            }
            
            .content-section {
                padding: 1rem;
            }
            
            .info-grid {
                gap: 0.5rem;
            }
            
            .info-item {
                margin-bottom: 0.5rem;
            }
            
            .pengaduan-content {
                max-height: none;
                page-break-inside: avoid;
            }
            
            .footer-section {
                padding: 0.5rem;
                font-size: 10px;
            }
        }
        
        @page {
            margin: 1cm;
            size: A4;
        }
    </style>
</head>
<body>
    <!-- Print Controls -->
    <div class="container-fluid no-print">
        <div class="row mb-3">
            <div class="col-12 text-center mt-3">
                <div class="btn-group">
                    <button onclick="window.print()" class="btn btn-success">
                        <i class="fas fa-print me-1"></i>Cetak Dokumen
                    </button>
                    <button onclick="window.close()" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-1"></i>Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script>
    function closeAndGoRiwayat() {
        if (window.opener) {
            window.opener.location.href = 'riwayat.php';
            window.close();
        } else {
            window.location.href = 'riwayat.php';
        }
    }
    </script>

    <!-- Document Content -->
    <div class="cetak-container">
        <!-- Header -->
        <div class="header-section">
            <div class="d-flex align-items-center justify-content-center">
                <img src="images/lambang.png" alt="Logo Desa" style="height:40px;width:auto;margin-right:15px;">
                <div>
                    <h3 class="mb-0" style="font-size: 16px;">PEMERINTAHAN DESA LINGGAR</h3>
                    <h4 class="mb-0" style="font-size: 14px;">BUKTI LAPORAN PENGADUAN</h4>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="content-section">
            <!-- Nomor Pengaduan -->
            <div class="nomor-pengaduan">
                <i class="fas fa-ticket-alt me-2"></i>
                NOMOR: MAS<?php echo str_pad($pengaduan['id'], 3, '0', STR_PAD_LEFT); ?>
            </div>

            <!-- Data dalam Grid -->
            <div class="info-grid">
                <!-- Kolom Kiri -->
                <div>
                    <div class="section-title">
                        <i class="fas fa-user me-1"></i>Data Pelapor
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Nama Lengkap:</div>
                        <div class="info-value fw-bold"><?php echo htmlspecialchars($pengaduan['nama_pelapor']); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Alamat:</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengaduan['alamat']); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">RT/RW:</div>
                        <div class="info-value">RT <?php echo $pengaduan['rt']; ?> / RW <?php echo $pengaduan['rw']; ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">No. Telepon:</div>
                        <div class="info-value"><?php echo htmlspecialchars($pengaduan['no_telepon'] ?: '-'); ?></div>
                    </div>
                </div>
                
                <!-- Kolom Kanan -->
                <div>
                    <div class="section-title">
                        <i class="fas fa-clipboard-list me-1"></i>Info Pengaduan
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Tanggal:</div>
                        <div class="info-value fw-bold"><?php echo date('d/m/Y H:i', strtotime($pengaduan['created_at'])); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Kategori:</div>
                        <div class="info-value">
                            <span class="badge bg-primary" style="font-size: 10px;"><?php echo htmlspecialchars($pengaduan['nama_kategori']); ?></span>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Status:</div>
                        <div class="info-value">
                            <span class="status-badge status-<?php echo $pengaduan['status']; ?>">
                                <?php echo getStatusText($pengaduan['status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Diperbarui:</div>
                        <div class="info-value"><?php echo date('d/m/Y H:i', strtotime($pengaduan['updated_at'])); ?></div>
                    </div>
                </div>
            </div>

            <!-- Detail Pengaduan -->
            <div class="section-title mt-3">
                <i class="fas fa-file-alt me-1"></i>Detail Pengaduan
            </div>
            
            <div class="info-item">
                <div class="info-label">Judul:</div>
                <div class="info-value fw-bold text-primary"><?php echo htmlspecialchars($pengaduan['judul_pengaduan']); ?></div>
            </div>
            
            <div class="info-item">
                <div class="info-label">Isi Pengaduan:</div>
                <div class="pengaduan-content">
                    <?php echo nl2br(htmlspecialchars($pengaduan['isi_pengaduan'])); ?>
                </div>
            </div>

            <?php if (!empty($pengaduan['file_lampiran'])): ?>
            <div class="info-item">
                <div class="info-label">Lampiran:</div>
                <div class="info-value">
                    <i class="fas fa-paperclip me-1 text-success"></i>
                    <?php echo htmlspecialchars($pengaduan['file_lampiran']); ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Tanggapan (jika ada) -->
            <?php if (!empty($pengaduan['tanggapan'])): ?>
            <div class="section-title mt-2">
                <i class="fas fa-reply me-1"></i>Tanggapan Petugas
            </div>
            <div class="pengaduan-content" style="border-left-color: #17a2b8;">
                <?php echo nl2br(htmlspecialchars($pengaduan['tanggapan'])); ?>
            </div>
            <?php endif; ?>

            <!-- Petunjuk Singkat -->
            <div class="mt-3 p-2 bg-warning bg-opacity-25 border border-warning rounded">
                <small>
                    <strong><i class="fas fa-info-circle me-1"></i>Petunjuk:</strong>
                    Gunakan nomor <strong>MAS<?php echo str_pad($pengaduan['id'], 3, '0', STR_PAD_LEFT); ?></strong> untuk melacak status pengaduan. 
                    Simpan dokumen ini sebagai bukti.
                </small>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer-section">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <strong>Sistem Pengaduan Online</strong><br>
                    Dicetak: <?php echo date('d/m/Y H:i'); ?> WIB
                </div>
                <div>
                    <i class="fas fa-shield-alt me-1"></i>
                    Dokumen terverifikasi sistem
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Keyboard shortcut for print (Ctrl+P)
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            window.print();
        }
    });
    </script>
</body>
</html>
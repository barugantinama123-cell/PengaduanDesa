<?php
session_start();
include '../koneksi.php';

// Check if user is logged in and has kepala_desa role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'kepala_desa') {
    header('Location: ../login.php');
    exit();
}

// Composer autoload for Dompdf (pastikan sudah menginstall via composer install)
require_once '../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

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

// Function to convert image to base64
function getLogoBase64($imagePath) {
    if (file_exists($imagePath)) {
        $imageData = file_get_contents($imagePath);
        $base64 = base64_encode($imageData);
        $mimeType = mime_content_type($imagePath);
        return 'data:' . $mimeType . ';base64,' . $base64;
    }
    return null;
}

// Get logo path (sesuaikan dengan nama file logo Anda)
$logoPath = '../images/lambang.png'; // Ganti dengan nama file logo yang sesuai
$logoBase64 = getLogoBase64($logoPath);

// Get detailed data for each Kepala Dusun
$kepala_dusun_data = [];
for ($i = 1; $i <= 4; $i++) {
    $rw_list = getRWForKepalasDusun($i);
    $rw_condition = "'" . implode("','", $rw_list) . "'";
    
    // Get detailed pengaduan data
    $detail_query = "SELECT 
        p.id,
        p.nomor_pengaduan,
        p.judul_pengaduan,
        p.nama_pelapor,
        p.rw,
        p.status,
        p.created_at,
        p.updated_at,
        k.nama_kategori,
        p.tanggapan,
        p.bukti_admin
        FROM pengaduan p
        JOIN kategori k ON p.kategori_id = k.id
        WHERE p.rw IN ($rw_condition)
        ORDER BY p.created_at DESC";
    
    $detail_result = mysqli_query($conn, $detail_query);
    $pengaduan_list = [];
    
    while ($row = mysqli_fetch_assoc($detail_result)) {
        $pengaduan_list[] = $row;
    }
    
    // Get statistics
    $total_query = "SELECT COUNT(*) as total FROM pengaduan WHERE rw IN ($rw_condition)";
    $total_result = mysqli_query($conn, $total_query);
    $total = mysqli_fetch_assoc($total_result)['total'];
    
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
    
    $kepala_dusun_data[$i] = [
        'total' => $total,
        'rw_areas' => $rw_list,
        'status' => $status_data,
        'completion_rate' => $total > 0 ? round(($status_data['selesai'] / $total) * 100, 1) : 0,
        'pengaduan_list' => $pengaduan_list
    ];
}

// Generate PDF content
$kepala_desa_name = $_SESSION['nama_lengkap'] ?? 'Kepala Desa';
$current_date = date('d F Y');
$current_time = date('H:i:s');

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Monitoring Kinerja Kepala Dusun</title>
    <style>
        @page {
            margin: 20mm;
            size: A4;
        }
        
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10pt;
            line-height: 1.2;
            color: #333;
        }
        
        .header {
            position: relative;
            text-align: center;
            border-bottom: 3px solid #28a745;
            padding-bottom: 15px;
            margin-bottom: 20px;
            min-height: 80px;
        }
        
        .logo-container {
            position: absolute;
            left: 0;
            top: 0;
            width: 70px;
            height: 70px;
        }
        
        .logo-container img {
            width: 70px;
            height: 70px;
            object-fit: contain;
        }
        
        .header-content {
            margin-left: 80px;
            padding-top: 5px;
        }
        
        .header h1 {
            color: #28a745;
            font-size: 18pt;
            margin: 0;
            font-weight: bold;
        }
        
        .header h2 {
            color: #666;
            font-size: 14pt;
            margin: 5px 0;
            font-weight: normal;
        }
        
        .header .meta {
            color: #888;
            font-size: 9pt;
            margin-top: 10px;
        }
        
        .summary-section {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }
        
        .summary-title {
            color: #28a745;
            font-size: 12pt;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .summary-grid {
            display: table;
            width: 100%;
        }
        
        .summary-row {
            display: table-row;
        }
        
        .summary-cell {
            display: table-cell;
            padding: 5px 10px;
            border: 1px solid #ddd;
            text-align: center;
        }
        
        .summary-header {
            background-color: #28a745;
            color: white;
            font-weight: bold;
        }
        
        .dusun-section {
            page-break-before: auto;
            margin-bottom: 30px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .dusun-header {
            background-color: #28a745;
            color: white;
            padding: 10px 15px;
            font-size: 12pt;
            font-weight: bold;
        }
        
        .dusun-header-1 { background-color: #28a745; }
        .dusun-header-2 { background-color: #17a2b8; }
        .dusun-header-3 { background-color: #ffc107; color: #333; }
        .dusun-header-4 { background-color: #dc3545; }
        
        .dusun-content {
            padding: 15px;
        }
        
        .stats-row {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }
        
        .stats-cell {
            display: table-cell;
            width: 25%;
            text-align: center;
            padding: 10px;
            border: 1px solid #ddd;
        }
        
        .stats-number {
            font-size: 14pt;
            font-weight: bold;
            color: #28a745;
        }
        
        .stats-label {
            font-size: 8pt;
            color: #666;
            margin-top: 2px;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 8pt;
        }
        
        .table th,
        .table td {
            border: 1px solid #ddd;
            padding: 6px 4px;
            text-align: left;
        }
        
        .table th {
            background-color: #f8f9fa;
            font-weight: bold;
            text-align: center;
        }
        
        .status-badge {
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7pt;
            font-weight: bold;
        }
        
        .badge-menunggu { background-color: #ffc107; color: #333; }
        .badge-diproses { background-color: #17a2b8; color: white; }
        .badge-selesai { background-color: #28a745; color: white; }
        .badge-ditolak { background-color: #dc3545; color: white; }
        
        .completion-rate {
            background-color: #e9f7ef;
            border: 1px solid #28a745;
            padding: 8px;
            text-align: center;
            margin-bottom: 15px;
            border-radius: 3px;
        }
        
        .completion-number {
            font-size: 16pt;
            font-weight: bold;
            color: #28a745;
        }
        
        .rw-list {
            background-color: #f8f9fa;
            padding: 8px;
            margin-bottom: 10px;
            border-radius: 3px;
        }
        
        .rw-badge {
            background-color: #6c757d;
            color: white;
            padding: 2px 6px;
            border-radius: 3px;
            margin-right: 5px;
            font-size: 8pt;
        }
        
        .footer {
            position: fixed;
            bottom: 15mm;
            left: 20mm;
            right: 20mm;
            text-align: center;
            font-size: 8pt;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 5mm;
        }
        
        .page-break {
            page-break-before: always;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">';

// Add logo if exists
if ($logoBase64) {
    $html .= '
        <div class="logo-container">
            <img src="' . $logoBase64 . '" alt="Logo Desa">
        </div>';
}

$html .= '
        <div class="header-content">
            <h1>LAPORAN MONITORING KINERJA KEPALA DUSUN</h1>
            <h2>Sistem Pengaduan Warga di Desa Linggar Rancaekek</h2>
            <div class="meta">
                <strong>Kepala Desa:</strong> ' . htmlspecialchars($kepala_desa_name) . '<br>
                <strong>Tanggal Laporan:</strong> ' . $current_date . ' | <strong>Waktu:</strong> ' . $current_time . '
            </div>
        </div>
    </div>

    <!-- Executive Summary -->
    <div class="summary-section">
        <div class="summary-title">RINGKASAN</div>
        <div class="summary-grid">
            <div class="summary-row">
                <div class="summary-cell summary-header">Kepala Dusun</div>
                <div class="summary-cell summary-header">Area RW</div>
                <div class="summary-cell summary-header">Total Pengaduan</div>
                <div class="summary-cell summary-header">Selesai</div>
                <div class="summary-cell summary-header">Tingkat Penyelesaian</div>
            </div>';

for ($i = 1; $i <= 4; $i++) {
    $data = $kepala_dusun_data[$i];
    $html .= '
            <div class="summary-row">
                <div class="summary-cell">Kepala Dusun ' . $i . '</div>
                <div class="summary-cell">RW ' . implode(', ', $data['rw_areas']) . '</div>
                <div class="summary-cell">' . $data['total'] . '</div>
                <div class="summary-cell">' . $data['status']['selesai'] . '</div>
                <div class="summary-cell">' . $data['completion_rate'] . '%</div>
            </div>';
}

$html .= '
        </div>
    </div>';

// Detail each Kepala Dusun
for ($i = 1; $i <= 4; $i++) {
    $data = $kepala_dusun_data[$i];
    $colors = ['', '1', '2', '3', '4'];
    
    if ($i > 1) {
        $html .= '<div class="page-break"></div>';
    }
    
    $html .= '
    <div class="dusun-section">
        <div class="dusun-header dusun-header-' . $i . '">
            KEPALA DUSUN ' . $i . ' - AREA RW ' . implode(', ', $data['rw_areas']) . '
        </div>
        <div class="dusun-content">
            <!-- Completion Rate -->
            <div class="completion-rate">
                <div class="completion-number">' . $data['completion_rate'] . '%</div>
                <div>Tingkat Penyelesaian Pengaduan</div>
            </div>
            
            <!-- Statistics -->
            <div class="stats-row">
                <div class="stats-cell">
                    <div class="stats-number" style="color: #ffc107;">' . $data['status']['menunggu'] . '</div>
                    <div class="stats-label">Menunggu</div>
                </div>
                <div class="stats-cell">
                    <div class="stats-number" style="color: #17a2b8;">' . $data['status']['diproses'] . '</div>
                    <div class="stats-label">Diproses</div>
                </div>
                <div class="stats-cell">
                    <div class="stats-number" style="color: #28a745;">' . $data['status']['selesai'] . '</div>
                    <div class="stats-label">Selesai</div>
                </div>
                <div class="stats-cell">
                    <div class="stats-number" style="color: #dc3545;">' . $data['status']['ditolak'] . '</div>
                    <div class="stats-label">Ditolak</div>
                </div>
            </div>
            
            <!-- Detailed Table -->
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 8%;">No</th>
                        <th style="width: 12%;">Nomor</th>
                        <th style="width: 25%;">Judul Pengaduan</th>
                        <th style="width: 15%;">Pelapor</th>
                        <th style="width: 5%;">RW</th>
                        <th style="width: 10%;">Kategori</th>
                        <th style="width: 8%;">Status</th>
                        <th style="width: 10%;">Tanggal</th>
                        <th style="width: 7%;">Update</th>
                    </tr>
                </thead>
                <tbody>';
    
    if (!empty($data['pengaduan_list'])) {
        $no = 1;
        foreach ($data['pengaduan_list'] as $pengaduan) {
            $status_class = 'badge-' . $pengaduan['status'];
            $html .= '
                    <tr>
                        <td style="text-align: center;">' . $no . '</td>
                        <td>' . htmlspecialchars($pengaduan['nomor_pengaduan']) . '</td>
                        <td>' . htmlspecialchars($pengaduan['judul_pengaduan']) . '</td>
                        <td>' . htmlspecialchars($pengaduan['nama_pelapor']) . '</td>
                        <td style="text-align: center;">' . htmlspecialchars($pengaduan['rw']) . '</td>
                        <td>' . htmlspecialchars($pengaduan['nama_kategori']) . '</td>
                        <td style="text-align: center;"><span class="status-badge ' . $status_class . '">' . ucfirst($pengaduan['status']) . '</span></td>
                        <td style="text-align: center;">' . date('d/m/Y', strtotime($pengaduan['created_at'])) . '</td>
                        <td style="text-align: center;">' . date('d/m/Y', strtotime($pengaduan['updated_at'])) . '</td>
                    </tr>';
            $no++;
        }
    } else {
        $html .= '
                    <tr>
                        <td colspan="9" style="text-align: center; color: #666;">Belum ada data pengaduan</td>
                    </tr>';
    }
    
    $html .= '
                </tbody>
            </table>
        </div>
    </div>';
}

// Summary and Recommendations
$html .= '
    <div class="page-break"></div>
    <div class="summary-section">
        <div class="summary-title">KESIMPULAN DAN REKOMENDASI</div>
        
        <h3>Kesimpulan:</h3>
        <ul>
            <li>Total pengaduan yang masuk: <strong>' . array_sum(array_column($kepala_dusun_data, 'total')) . '</strong> pengaduan</li>
            <li>Tingkat penyelesaian tertinggi: <strong>Kepala Dusun ' . array_search(max(array_column($kepala_dusun_data, 'completion_rate')), array_column($kepala_dusun_data, 'completion_rate')) . '</strong> (' . max(array_column($kepala_dusun_data, 'completion_rate')) . '%)</li>
            <li>Rata-rata tingkat penyelesaian: <strong>' . round(array_sum(array_column($kepala_dusun_data, 'completion_rate')) / 4, 1) . '%</strong></li>
        </ul>
        
        <h3>Rekomendasi:</h3>
        <ul>
            <li>Meningkatkan koordinasi antara Kepala Dusun untuk berbagi best practice</li>
            <li>Memberikan pelatihan tambahan untuk Kepala Dusun dengan tingkat penyelesaian rendah</li>
            <li>Monitoring berkala setiap bulan untuk memastikan konsistensi pelayanan</li>
            <li>Implementasi sistem reward untuk Kepala Dusun dengan kinerja terbaik</li>
        </ul>
    </div>
    
    <!-- Footer -->
    <div class="footer">
        <strong>Dokumen ini dibuat secara otomatis oleh Sistem Pengaduan Warga</strong><br>
        Dicetak pada: ' . $current_date . ' ' . $current_time . ' | Halaman {PAGE_NUM} dari {PAGE_COUNT}
    </div>
</body>
</html>';

// Configure Dompdf
$options = new Options();
$options->set('defaultFont', 'DejaVu Sans');
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

// Initialize Dompdf
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);

// Set paper size and orientation
$dompdf->setPaper('A4', 'portrait');

// Render PDF
$dompdf->render();

// Generate filename
$filename = 'Laporan_Monitoring_Kepala_Dusun_' . date('Y-m-d') . '.pdf';

// Output PDF
$dompdf->stream($filename, ["Attachment" => false]);
exit();
?>
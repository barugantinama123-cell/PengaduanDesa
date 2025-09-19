<?php
session_start();
require_once '../koneksi.php';

// Check if user is logged in and has kepala_dusun role
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['kepala_dusun_1', 'kepala_dusun_2', 'kepala_dusun_3', 'kepala_dusun_4'])) {
    header('Location: ../login.php');
    exit();
}

// Determine which RW this kepala dusun manages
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

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "ID pengaduan tidak valid!";
    exit();
}

$id = intval($_GET['id']);

// Get pengaduan detail with authorization check
$query = "SELECT p.*, k.nama_kategori 
          FROM pengaduan p 
          LEFT JOIN kategori k ON p.kategori_id = k.id 
          WHERE p.id = ? AND p.rw IN ($rw_condition)";
          
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    echo "Pengaduan tidak ditemukan atau Anda tidak berwenang mengaksesnya!";
    exit();
}

$row = mysqli_fetch_assoc($result);

// Get admin name
$admin_name = '-';
if (!is_null($row['admin_id'])) {
    $admin_query = mysqli_query($conn, "SELECT nama_lengkap FROM users WHERE id = " . intval($row['admin_id']));
    if ($admin_query && $admin_row = mysqli_fetch_assoc($admin_query)) {
        $admin_name = $admin_row['nama_lengkap'];
    }
}

// Set headers for PDF download
header('Content-Type: text/html; charset=utf-8');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pengaduan - <?php echo htmlspecialchars($row['nomor_pengaduan'] ?? $row['id']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            margin: 20px;
            color: #333;
        }
        
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .header h1 {
            margin: 0;
            font-size: 18px;
            color: #2c3e50;
        }
        
        .header h2 {
            margin: 5px 0;
            font-size: 16px;
            color: #27ae60;
        }
        
        .header p {
            margin: 5px 0;
            font-size: 11px;
            color: #7f8c8d;
        }
        
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        
        .section-title {
            background-color: #ecf0f1;
            padding: 8px;
            font-weight: bold;
            border-left: 4px solid #27ae60;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        .data-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }
        
        .data-table td:first-child {
            width: 150px;
            font-weight: bold;
            background-color: #f8f9fa;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            color: white;
        }
        
        .status-menunggu { background-color: #f39c12; }
        .status-diproses { background-color: #3498db; }
        .status-selesai { background-color: #27ae60; }
        .status-ditolak { background-color: #e74c3c; }
        
        .content-box {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #dee2e6;
            margin-bottom: 15px;
        }
        
        .response-box {
            background-color: #e8f5e8;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #27ae60;
            margin-bottom: 15px;
        }
        
        .footer {
            margin-top: 50px;
            text-align: right;
            page-break-inside: avoid;
        }
        
        .signature-area {
            margin-top: 30px;
            text-align: right;
        }
        
        .signature-line {
            display: inline-block;
            width: 200px;
            border-bottom: 1px solid #333;
            margin-top: 50px;
        }
        
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
        
        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: #27ae60;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            z-index: 1000;
        }
        
        .print-btn:hover {
            background-color: #229954;
        }
    </style>
    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</head>
<body>
    <button class="print-btn no-print" onclick="window.print()">
        <i class="fas fa-print"></i> Print/Save PDF
    </button>

    <div class="header">
        <h1>SISTEM PENGADUAN WARGA</h1>
        <h2>LAPORAN PENGADUAN <?php echo strtoupper($dusun_name); ?></h2>
        <p>RW <?php echo implode(', ', $rw_list); ?></p>
        <p>Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>

    <div class="section">
        <div class="section-title">INFORMASI PENGADUAN</div>
        <table class="data-table">
            <tr>
                <td>Nomor Pengaduan</td>
                <td>: <?php echo htmlspecialchars($row['nomor_pengaduan'] ?? 'ADU-' . str_pad($row['id'], 6, '0', STR_PAD_LEFT)); ?></td>
            </tr>
            <tr>
                <td>Tanggal Pengaduan</td>
                <td>: <?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
            </tr>
            <tr>
                <td>Kategori</td>
                <td>: <?php echo htmlspecialchars($row['nama_kategori'] ?? '-'); ?></td>
            </tr>
            <tr>
                <td>Status</td>
                <td>: <span class="status-badge status-<?php echo $row['status']; ?>"><?php echo strtoupper($row['status']); ?></span></td>
            </tr>
            <?php if ($row['updated_at']): ?>
            <tr>
                <td>Terakhir Diupdate</td>
                <td>: <?php echo date('d/m/Y H:i', strtotime($row['updated_at'])); ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="section">
        <div class="section-title">DATA PELAPOR</div>
        <table class="data-table">
            <tr>
                <td>NIK</td>
                <td>: <?php echo htmlspecialchars($row['nik'] ?? '-'); ?></td>
            </tr>
            <tr>
                <td>Nama Lengkap</td>
                <td>: <?php echo htmlspecialchars($row['nama_pelapor']); ?></td>
            </tr>
            <tr>
                <td>No. Telepon</td>
                <td>: <?php echo htmlspecialchars($row['no_telepon']); ?></td>
            </tr>
            <tr>
                <td>Alamat</td>
                <td>: <?php echo htmlspecialchars($row['alamat']); ?></td>
            </tr>
            <tr>
                <td>RT / RW</td>
                <td>: <?php echo $row['rt'] . ' / ' . $row['rw']; ?></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">JUDUL PENGADUAN</div>
        <div class="content-box">
            <?php echo htmlspecialchars($row['judul_pengaduan'] ?? '-'); ?>
        </div>
    </div>

    <div class="section">
        <div class="section-title">ISI PENGADUAN</div>
        <div class="content-box">
            <?php echo nl2br(htmlspecialchars($row['isi_pengaduan'])); ?>
        </div>
    </div>

    <?php if (!empty($row['file_lampiran'])): ?>
    <div class="section">
        <div class="section-title">LAMPIRAN</div>
        <div class="content-box">
            <p><strong>File:</strong> <?php echo htmlspecialchars($row['file_lampiran']); ?></p>
            <p><em>Catatan: Lampiran dapat dilihat pada sistem digital</em></p>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($row['tanggapan'])): ?>
    <div class="section">
        <div class="section-title">TANGGAPAN</div>
        <div class="response-box">
            <?php echo nl2br(htmlspecialchars($row['tanggapan'])); ?>
            <?php if ($admin_name != '-'): ?>
            <p style="margin-top: 15px; font-style: italic; font-size: 11px;">
                <strong>Ditanggapi oleh:</strong> <?php echo htmlspecialchars($admin_name); ?>
            </p>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($row['bukti_admin'])): ?>
    <div class="section">
        <div class="section-title">BUKTI PENANGANAN</div>
        <div class="content-box">
            <p><strong>File Bukti:</strong> <?php echo htmlspecialchars($row['bukti_admin']); ?></p>
            <p><em>Catatan: Bukti penanganan dapat dilihat pada sistem digital</em></p>
        </div>
    </div>
    <?php endif; ?>

    <div class="footer">
        <div class="signature-area">
            <p><?php echo $dusun_name; ?>, <?php echo date('d F Y'); ?></p>
            <p style="margin-top: 5px;">
                <strong><?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?></strong>
            </p>
            <div class="signature-line"></div>
            <p style="margin-top: 5px;">
                <strong><?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? ''); ?></strong>
            </p>
        </div>
    </div>
</body>
</html>
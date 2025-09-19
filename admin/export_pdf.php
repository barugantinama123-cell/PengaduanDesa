<?php
require_once '../vendor/autoload.php';
require_once '../koneksi.php'; // pastikan koneksi database tersedia
use Dompdf\Dompdf;
use Dompdf\Options;

// Get filter parameters
$filter_rt = isset($_GET['rt']) ? $_GET['rt'] : '';
$filter_rw = isset($_GET['rw']) ? $_GET['rw'] : '';
$filter_kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$where_conditions = [];
if ($filter_rt) $where_conditions[] = "rt = '$filter_rt'";
if ($filter_rw) $where_conditions[] = "rw = '$filter_rw'";
if ($filter_kategori) $where_conditions[] = "kategori = '$filter_kategori'";
if ($filter_status) $where_conditions[] = "status = '$filter_status'";
if ($search) $where_conditions[] = "(nama_pelapor LIKE '%$search%' OR isi_pengaduan LIKE '%$search%')";

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

$query = "SELECT p.*, k.nama_kategori FROM pengaduan p LEFT JOIN kategori k ON p.kategori_id = k.id $where_clause ORDER BY p.created_at DESC";
$result = mysqli_query($conn, $query);
if (!$result) {
    die('Query error: ' . mysqli_error($conn));
}
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Pengaduan Warga</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { position: relative; margin-bottom: 30px; }
        .logo {
            position: absolute;
            top: 0;
            left: 0;
            width: 70px;
            height: 70px;
        }
        .header-content {
            text-align: center;
        }
        .header h1 { color: #000; margin-bottom: 5px; }
        .header p { margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }
        th { background-color: #28a745; color: white; }
        .status-menunggu { background-color: #fff3cd; }
        .status-diproses { background-color: #cff4fc; }
        .status-selesai { background-color: #d1e7dd; }
        .footer { margin-top: 30px; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <?php
        // Embed logo as base64 for Dompdf compatibility
        $logoPath = realpath(__DIR__ . '/../images/lambang.png');
        $logoData = '';
        if ($logoPath && file_exists($logoPath)) {
            $logoType = pathinfo($logoPath, PATHINFO_EXTENSION);
            $logoBase64 = base64_encode(file_get_contents($logoPath));
            $logoData = 'data:image/' . $logoType . ';base64,' . $logoBase64;
        }
        ?>
        <img src="<?php echo $logoData; ?>" class="logo" alt="Logo" />
        <div class="header-content">
            <h1>LAPORAN PENGADUAN WARGA</h1>
            <p>Sistem Pengaduan Warga Desa</p>
            <p>Tanggal Cetak: <?php echo date('d F Y'); ?></p>
            <?php if (!empty($where_conditions)): ?>
                <p><strong>Filter:</strong> 
                    <?php
                    $filter_text = [];
                    if ($filter_rt) $filter_text[] = "RT $filter_rt";
                    if ($filter_rw) $filter_text[] = "RW $filter_rw";
                    if ($filter_kategori) $filter_text[] = "Kategori: $filter_kategori";
                    if ($filter_status) $filter_text[] = "Status: " . ucfirst($filter_status);
                    if ($search) $filter_text[] = "Pencarian: $search";
                    echo implode(', ', $filter_text);
                    ?>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="10%">No. Pengaduan</th>
                <th width="12%">Tanggal</th>
                <th width="15%">Nama</th>
                <th width="8%">RT/RW</th>
                <th width="12%">Kategori</th>
                <th width="25%">Isi Pengaduan</th>
                <th width="8%">Status</th>
                <th width="10%">No. HP</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            if (mysqli_num_rows($result) > 0):
                while($row = mysqli_fetch_assoc($result)): 
            ?>
                <tr class="status-<?php echo $row['status']; ?>">
                    <td><?php echo $no++; ?></td>
                    <td><?php echo $row['nomor_pengaduan']; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                    <td><?php echo $row['nama_pelapor']; ?></td>
                    <td><?php echo $row['rt'] . '/' . $row['rw']; ?></td>
                    <td><?php echo $row['nama_kategori']; ?></td>
                    <td><?php echo substr($row['isi_pengaduan'], 0, 100) . (strlen($row['isi_pengaduan']) > 100 ? '...' : ''); ?></td>
                    <td><?php echo ucfirst($row['status']); ?></td>
                    <td><?php echo $row['no_telepon']; ?></td>
                </tr>
            <?php 
                endwhile;
            else:
            ?>
                <tr>
                    <td colspan="9" style="text-align: center; font-style: italic;">Tidak ada data yang ditemukan</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        <p>Total Data: <?php echo mysqli_num_rows($result); ?> pengaduan</p>
        <br><br>
        <p>_______________________</p>
        <p><strong></strong></p>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();
$options = new \Dompdf\Options();
$options->set('isRemoteEnabled', true);
$dompdf = new \Dompdf\Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('laporan_pengaduan_' . date('Y-m-d') . '.pdf', ['Attachment' => true]);
exit;
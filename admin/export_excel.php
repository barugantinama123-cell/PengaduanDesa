<?php
require_once '../koneksi.php';

// Get filter parameters
$filter_rt = isset($_GET['rt']) ? $_GET['rt'] : '';
$filter_rw = isset($_GET['rw']) ? $_GET['rw'] : '';
$filter_kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query with filters
$where_conditions = [];
if ($filter_rt) $where_conditions[] = "rt = '$filter_rt'";
if ($filter_rw) $where_conditions[] = "rw = '$filter_rw'";
if ($filter_kategori) $where_conditions[] = "kategori = '$filter_kategori'";
if ($filter_status) $where_conditions[] = "status = '$filter_status'";
if ($search) $where_conditions[] = "(nama LIKE '%$search%' OR isi_pengaduan LIKE '%$search%')";

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

$query = "SELECT p.*, k.nama_kategori FROM pengaduan p LEFT JOIN kategori k ON p.kategori_id = k.id $where_clause ORDER BY p.created_at DESC";
$result = mysqli_query($conn, $query);

// Set headers for CSV download
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="laporan_pengaduan_' . date('Y-m-d') . '.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
// Header row
fputcsv($output, [
    'No', 'Nomor Pengaduan', 'Tanggal', 'Nama Pelapor', 'Alamat', 'RT', 'RW', 'No. Telepon', 'Kategori', 'Isi Pengaduan', 'Status', 'Tanggapan', 'Foto'
]);


$no = 1;
if (mysqli_num_rows($result) > 0) {
    while($row = mysqli_fetch_assoc($result)) {
        fputcsv($output, [
            $no++, $row['nomor_pengaduan'], date('d/m/Y H:i', strtotime($row['created_at'])),
            $row['nama_pelapor'], $row['alamat'], $row['rt'], $row['rw'], $row['no_telepon'],
            $row['nama_kategori'], $row['isi_pengaduan'], ucfirst($row['status']),
            $row['tanggapan'] ?: '-', (isset($row['foto']) && $row['foto'] ? 'Ada' : 'Tidak ada')
        ]);
    }
} else {
    fputcsv($output, ['Tidak ada data yang ditemukan']);
}

fclose($output);
exit;
?>
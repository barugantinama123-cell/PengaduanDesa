<?php
require_once 'koneksi.php';

// Ambil data kategori untuk dropdown
$query_kategori = "SELECT * FROM kategori ORDER BY nama_kategori";
$result_kategori = mysqli_query($conn, $query_kategori);

$success_message = '';
$error_message = '';

// Proses form jika ada submission
if ($_POST) {
    // Validasi NIK hanya angka dan 16 digit
    $nik = isset($_POST['nik']) ? trim($_POST['nik']) : '';
    if (!preg_match('/^\d{16}$/', $nik)) {
        $error_message = "NIK harus berupa 16 digit angka.";
    }
    
    // Validasi nama pelapor harus huruf besar semua
    $nama_pelapor = isset($_POST['nama_pelapor']) ? trim($_POST['nama_pelapor']) : '';
    if ($nama_pelapor !== mb_strtoupper($nama_pelapor, 'UTF-8')) {
        $error_message = "Nama lengkap harus ditulis dengan huruf besar semua.";
    }
    
    // Validasi no_telepon hanya angka
    $no_telepon = isset($_POST['no_telepon']) ? trim($_POST['no_telepon']) : '';
    if (!preg_match('/^\d{10,15}$/', $no_telepon)) {
        $error_message = "No telepon harus berupa angka 10-15 digit.";
    }
    
    // Validasi RT dan RW
    $rt = isset($_POST['rt']) ? $_POST['rt'] : '';
    $rw = isset($_POST['rw']) ? $_POST['rw'] : '';
    
    if (empty($rt)) {
        $error_message = "RT harus dipilih.";
    }
    if (empty($rw)) {
        $error_message = "RW harus dipilih.";
    }
    
    // Validasi alamat
    $warga_luar_desa = isset($_POST['warga_luar_desa']) ? true : false;
    $alamat = '';
    
    if ($warga_luar_desa) {
        $alamat = isset($_POST['alamat_luar_desa']) ? trim($_POST['alamat_luar_desa']) : '';
        if (empty($alamat)) {
            $error_message = "Alamat luar desa harus diisi.";
        }
    } else {
        $alamat = isset($_POST['alamat_domisili']) ? trim($_POST['alamat_domisili']) : '';
        if (empty($alamat)) {
            $error_message = "Alamat domisili harus diisi.";
        }
    }
    
    // Validasi kategori, judul, dan isi pengaduan
    $kategori_id = isset($_POST['kategori_id']) ? (int)$_POST['kategori_id'] : 0;
    $judul_pengaduan = isset($_POST['judul_pengaduan']) ? trim($_POST['judul_pengaduan']) : '';
    $isi_pengaduan = isset($_POST['isi_pengaduan']) ? trim($_POST['isi_pengaduan']) : '';
    
    if (empty($kategori_id)) {
        $error_message = "Kategori pengaduan harus dipilih.";
    }
    if (empty($judul_pengaduan) || strlen($judul_pengaduan) < 5) {
        $error_message = "Judul pengaduan harus diisi minimal 5 karakter.";
    }
    if (empty($isi_pengaduan) || strlen($isi_pengaduan) < 10) {
        $error_message = "Isi pengaduan harus diisi minimal 10 karakter.";
    }
    
    // Jika tidak ada error, proses insert
    if (empty($error_message)) {
        // Cek apakah NIK sudah ada
        $check_nik = mysqli_real_escape_string($conn, $nik);
        $check_query = "SELECT id FROM pengaduan WHERE nik = '$check_nik'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error_message = "NIK sudah pernah membuat pengaduan sebelumnya.";
        } else {
            $nama_pelapor = mysqli_real_escape_string($conn, mb_strtoupper($nama_pelapor, 'UTF-8'));
            $alamat = mysqli_real_escape_string($conn, $alamat);
            $rt = mysqli_real_escape_string($conn, $rt);
            $rw = mysqli_real_escape_string($conn, $rw);
            $no_telepon = mysqli_real_escape_string($conn, $no_telepon);
            $judul_pengaduan = mysqli_real_escape_string($conn, $judul_pengaduan);
            $isi_pengaduan = mysqli_real_escape_string($conn, $isi_pengaduan);
            $file_lampiran = '';
            
            // Handle file upload
            if (isset($_FILES['file_lampiran']) && $_FILES['file_lampiran']['error'] == 0) {
                $target_dir = "uploads/";
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                $file_extension = pathinfo($_FILES['file_lampiran']['name'], PATHINFO_EXTENSION);
                $file_name = 'pengaduan_' . time() . '.' . $file_extension;
                $target_file = $target_dir . $file_name;
                $allowed_types = array('jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx');
                if (in_array(strtolower($file_extension), $allowed_types)) {
                    if (move_uploaded_file($_FILES['file_lampiran']['tmp_name'], $target_file)) {
                        $file_lampiran = $file_name;
                    }
                }
            }
            
            // Generate nomor pengaduan dengan format MAS-YYYYMMDD-XXXXXX
            $tanggal_hari_ini = date('Ymd'); // Format: 20250901
            
            // Cari nomor urut untuk hari ini
            $query_count_today = "SELECT COUNT(*) as total FROM pengaduan WHERE DATE(created_at) = CURDATE()";
            $result_count = mysqli_query($conn, $query_count_today);
            $count_today = 0;
            
            if ($result_count) {
                $row_count = mysqli_fetch_assoc($result_count);
                $count_today = (int)$row_count['total'];
            }
            
            // Nomor urut berikutnya untuk hari ini (dimulai dari 1)
            $nomor_urut_hari_ini = $count_today + 1;
            
            // Format nomor urut menjadi 6 digit dengan padding 0 di depan
            $nomor_urut_formatted = str_pad($nomor_urut_hari_ini, 6, '0', STR_PAD_LEFT);
            
            // Generate nomor pengaduan final: MAS-YYYYMMDD-XXXXXX
            $nomor_pengaduan = 'MAS/' . $tanggal_hari_ini . '/' . $nomor_urut_formatted;
            
            // Cari ID kosong dari 1 sampai MAX(id) untuk konsistensi dengan sistem lama
            $missing_id = null;
            $result_all = mysqli_query($conn, "SELECT id FROM pengaduan ORDER BY id ASC");
            $used_ids = array();
            if ($result_all) {
                while ($row = mysqli_fetch_assoc($result_all)) {
                    $used_ids[] = (int)$row['id'];
                }
            }
            $max_id = !empty($used_ids) ? max($used_ids) : 0;
            
            // Cari id kosong dari 1 sampai max_id
            for ($i = 1; $i <= $max_id; $i++) {
                if (!in_array($i, $used_ids)) {
                    $missing_id = $i;
                    break;
                }
            }
            
            // Jika tidak ada id kosong, cek jika tabel kosong (id=1 harus diisi)
            if ($missing_id === null && !in_array(1, $used_ids)) {
                $missing_id = 1;
            }
            
            // Jika tidak ada id kosong sama sekali, gunakan id berikutnya
            if ($missing_id === null) {
                $missing_id = $max_id + 1;
            }
            
            // Insert ke tabel pengaduan dengan semua field yang sesuai dengan struktur database
            $query = "INSERT INTO pengaduan (
                id, nik, nomor_pengaduan, nama_pelapor, alamat, rt, rw, no_telepon, 
                kategori_id, judul_pengaduan, isi_pengaduan, file_lampiran, 
                status, tanggapan, admin_id, created_at, updated_at
            ) VALUES (
                $missing_id, '$nik', '$nomor_pengaduan', '$nama_pelapor', '$alamat', '$rt', '$rw', '$no_telepon',
                $kategori_id, '$judul_pengaduan', '$isi_pengaduan', '$file_lampiran',
                'menunggu', NULL, NULL, NOW(), NOW()
            )";
            
          if (mysqli_query($conn, $query)) {
    // Redirect agar tidak double submit saat refresh
    // Tambahkan parameter rw ke URL redirect
    header("Location: pengaduan.php?sukses=" . urlencode($nomor_pengaduan) . "&rw=" . urlencode($rw));
    exit;
} else {
    $error_message = "Terjadi kesalahan: " . mysqli_error($conn);
}
        }
    }
}

// Tampilkan SweetAlert jika pengaduan berhasil lewat parameter GET
if (isset($_GET['sukses']) && !empty($_GET['sukses'])) {
    $nomor_pengaduan = htmlspecialchars($_GET['sukses']);
    
    // Get RW from URL parameter or session (adjust based on your implementation)
    $rw_pengadu = '';
    if (isset($_GET['rw'])) {
        $rw_pengadu = htmlspecialchars($_GET['rw']);
    } elseif (isset($_SESSION['rw_pengadu'])) {
        $rw_pengadu = $_SESSION['rw_pengadu'];
    }
    
    // Mapping RW to Kepala Dusun dengan nomor WhatsApp
    $kepala_dusun = [
        // Dusun I (RW 01-03)
        '01' => ['nama' => 'Redi, S.Pd.I', 'whatsapp' => '6289538576945', 'dusun' => 'Dusun I'],
        '02' => ['nama' => 'Redi, S.Pd.I', 'whatsapp' => '6289538576945', 'dusun' => 'Dusun I'],
        '03' => ['nama' => 'Redi, S.Pd.I', 'whatsapp' => '6289538576945', 'dusun' => 'Dusun I'],
        
        // Dusun II (RW 04-06)
        '04' => ['nama' => 'Yana Supriatna', 'whatsapp' => '6283101012491', 'dusun' => 'Dusun II'],
        '05' => ['nama' => 'Yana Supriatna', 'whatsapp' => '6283101012491', 'dusun' => 'Dusun II'],
        '06' => ['nama' => 'Yana Supriatna', 'whatsapp' => '6283101012491', 'dusun' => 'Dusun II'],
        
        // Dusun III (RW 07-08, 10)
        '07' => ['nama' => 'II Sumirat', 'whatsapp' => '6285221375428', 'dusun' => 'Dusun III'],
        '08' => ['nama' => 'II Sumirat', 'whatsapp' => '6285221375428', 'dusun' => 'Dusun III'],
        '10' => ['nama' => 'II Sumirat', 'whatsapp' => '6285221375428', 'dusun' => 'Dusun III'],
        
        // Dusun IV (RW 09, 11-12)
        '09' => ['nama' => 'Yayat Ruhiyat', 'whatsapp' => '6282121394845', 'dusun' => 'Dusun IV'],
        '11' => ['nama' => 'Yayat Ruhiyat', 'whatsapp' => '6282121394845', 'dusun' => 'Dusun IV'],
        '12' => ['nama' => 'Yayat Ruhiyat', 'whatsapp' => '6282121394845', 'dusun' => 'Dusun IV']
    ];
    
    // Tentukan kepala dusun berdasarkan RW
    $kadus_info = null;
    if ($rw_pengadu && array_key_exists($rw_pengadu, $kepala_dusun)) {
        $kadus_info = $kepala_dusun[$rw_pengadu];
    }
    
    $success_message = "Pengaduan berhasil dikirim! INGAT Nomor Pengaduan ini: " . $nomor_pengaduan;
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>\n";
    echo "<script>\n";
    echo "document.addEventListener('DOMContentLoaded', function() {\n";
    
    // Pass data kepala dusun ke JavaScript
    if ($kadus_info) {
        echo "  const kadusInfo = {\n";
        echo "    nama: '" . addslashes($kadus_info['nama']) . "',\n";
        echo "    whatsapp: '" . addslashes($kadus_info['whatsapp']) . "',\n";
        echo "    dusun: '" . addslashes($kadus_info['dusun']) . "',\n";
        echo "    rw: '" . addslashes($rw_pengadu) . "'\n";
        echo "  };\n";
    } else {
        echo "  const kadusInfo = null;\n";
    }
    
    echo "  Swal.fire({\n";
    echo "    icon: 'success',\n";
    echo "    title: 'Pengaduan Berhasil Dikirim!',\n";
    echo "    html: `\n";
    echo "      <div class='text-center'>\n";
    echo "        <p class='mb-3'>Nomor Pengaduan Anda adalah:</p>\n";
    echo "        <div class='alert alert-info d-inline-block px-4 py-3 mb-3' style='font-family: monospace; font-size: 1.1rem; font-weight: bold; background: linear-gradient(135deg, #e3f2fd, #bbdefb); border: 2px solid #2196f3; border-radius: 10px;'>\n";
    echo "          <span id='nomorPengaduan'>" . addslashes($nomor_pengaduan) . "</span>\n";
    echo "        </div>\n";
    echo "        <br>\n";
    echo "        <button type='button' id='copyButton' class='btn btn-outline-primary btn-sm me-2' onclick='copyNomorPengaduan()' title='Salin nomor pengaduan'>\n";
    echo "          <i class='fas fa-copy me-1'></i> Salin Nomor\n";
    echo "        </button>\n";
    
    if ($kadus_info) {
        echo "        <button type='button' id='whatsappButton' class='btn btn-outline-success btn-sm' onclick='shareToWhatsApp()' title='Kirim ke " . addslashes($kadus_info['nama']) . " (" . addslashes($kadus_info['dusun']) . ")'>\n";
        echo "          <i class='fab fa-whatsapp me-1'></i> Hubungi Kadus\n";
        echo "        </button>\n";
    } else {
        echo "        <button type='button' id='whatsappButton' class='btn btn-outline-success btn-sm' onclick='shareToWhatsApp()' title='Bagikan ke WhatsApp'>\n";
        echo "          <i class='fab fa-whatsapp me-1'></i> Bagikan\n";
        echo "        </button>\n";
    }
    
    echo "        <div class='mt-3'>\n";
    echo "          <small class='text-muted'>Simpan nomor ini untuk melacak status pengaduan Anda di halaman <strong>Riwayat</strong></small>\n";
    
    if ($kadus_info) {
        echo "          <br><small class='text-success mt-2 d-block'><i class='fas fa-info-circle me-1'></i>Klik \"Hubungi Kadus\" untuk langsung menghubungi " . addslashes($kadus_info['nama']) . " (" . addslashes($kadus_info['dusun']) . ")</small>\n";
    }
    
    echo "        </div>\n";
    echo "      </div>\n";
    echo "    `,\n";
    echo "    showConfirmButton: true,\n";
    echo "    confirmButtonColor: '#16a34a',\n";
    echo "    confirmButtonText: '<i class=\"fas fa-check me-1\"></i> Mengerti',\n";
    echo "    allowOutsideClick: false,\n";
    echo "    allowEscapeKey: false,\n";
    echo "    width: '500px',\n";
    echo "    customClass: {\n";
    echo "      popup: 'swal-wide',\n";
    echo "      confirmButton: 'btn-lg px-4'\n";
    echo "    },\n";
    echo "    didOpen: () => {\n";
    echo "      // Add animation to the complaint number\n";
    echo "      const nomorElement = document.getElementById('nomorPengaduan');\n";
    echo "      nomorElement.style.animation = 'pulse 2s infinite';\n";
    echo "    }\n";
    echo "  });\n";
    echo "  \n";
    echo "  // Function to copy complaint number to clipboard\n";
    echo "  window.copyNomorPengaduan = function() {\n";
    echo "    const nomorPengaduan = document.getElementById('nomorPengaduan').textContent;\n";
    echo "    const copyButton = document.getElementById('copyButton');\n";
    echo "    \n";
    echo "    if (navigator.clipboard && navigator.clipboard.writeText) {\n";
    echo "      navigator.clipboard.writeText(nomorPengaduan).then(() => {\n";
    echo "        // Success feedback\n";
    echo "        const originalContent = copyButton.innerHTML;\n";
    echo "        copyButton.innerHTML = '<i class=\"fas fa-check me-1\"></i> Tersalin!';\n";
    echo "        copyButton.classList.remove('btn-outline-primary');\n";
    echo "        copyButton.classList.add('btn-success');\n";
    echo "        \n";
    echo "        setTimeout(() => {\n";
    echo "          copyButton.innerHTML = originalContent;\n";
    echo "          copyButton.classList.remove('btn-success');\n";
    echo "          copyButton.classList.add('btn-outline-primary');\n";
    echo "        }, 2000);\n";
    echo "        \n";
    echo "        // Show toast notification\n";
    echo "        Swal.fire({\n";
    echo "          toast: true,\n";
    echo "          position: 'top-end',\n";
    echo "          icon: 'success',\n";
    echo "          title: 'Nomor pengaduan berhasil disalin!',\n";
    echo "          showConfirmButton: false,\n";
    echo "          timer: 3000,\n";
    echo "          timerProgressBar: true\n";
    echo "        });\n";
    echo "      }).catch(() => {\n";
    echo "        // Fallback for older browsers\n";
    echo "        fallbackCopy(nomorPengaduan);\n";
    echo "      });\n";
    echo "    } else {\n";
    echo "      // Fallback for older browsers\n";
    echo "      fallbackCopy(nomorPengaduan);\n";
    echo "    }\n";
    echo "  };\n";
    echo "  \n";
    echo "  // Fallback copy function for older browsers\n";
    echo "  function fallbackCopy(text) {\n";
    echo "    const textArea = document.createElement('textarea');\n";
    echo "    textArea.value = text;\n";
    echo "    textArea.style.position = 'fixed';\n";
    echo "    textArea.style.left = '-999999px';\n";
    echo "    textArea.style.top = '-999999px';\n";
    echo "    document.body.appendChild(textArea);\n";
    echo "    textArea.focus();\n";
    echo "    textArea.select();\n";
    echo "    \n";
    echo "    try {\n";
    echo "      const successful = document.execCommand('copy');\n";
    echo "      const copyButton = document.getElementById('copyButton');\n";
    echo "      \n";
    echo "      if (successful) {\n";
    echo "        const originalContent = copyButton.innerHTML;\n";
    echo "        copyButton.innerHTML = '<i class=\"fas fa-check me-1\"></i> Tersalin!';\n";
    echo "        copyButton.classList.remove('btn-outline-primary');\n";
    echo "        copyButton.classList.add('btn-success');\n";
    echo "        \n";
    echo "        setTimeout(() => {\n";
    echo "          copyButton.innerHTML = originalContent;\n";
    echo "          copyButton.classList.remove('btn-success');\n";
    echo "          copyButton.classList.add('btn-outline-primary');\n";
    echo "        }, 2000);\n";
    echo "        \n";
    echo "        Swal.fire({\n";
    echo "          toast: true,\n";
    echo "          position: 'top-end',\n";
    echo "          icon: 'success',\n";
    echo "          title: 'Nomor pengaduan berhasil disalin!',\n";
    echo "          showConfirmButton: false,\n";
    echo "          timer: 3000,\n";
    echo "          timerProgressBar: true\n";
    echo "        });\n";
    echo "      } else {\n";
    echo "        Swal.fire({\n";
    echo "          toast: true,\n";
    echo "          position: 'top-end',\n";
    echo "          icon: 'error',\n";
    echo "          title: 'Gagal menyalin. Silakan salin manual.',\n";
    echo "          showConfirmButton: false,\n";
    echo "          timer: 3000\n";
    echo "        });\n";
    echo "      }\n";
    echo "    } catch (err) {\n";
    echo "      Swal.fire({\n";
    echo "        toast: true,\n";
    echo "        position: 'top-end',\n";
    echo "        icon: 'error',\n";
    echo "        title: 'Gagal menyalin. Silakan salin manual.',\n";
    echo "        showConfirmButton: false,\n";
    echo "        timer: 3000\n";
    echo "      });\n";
    echo "    }\n";
    echo "    \n";
    echo "    document.body.removeChild(textArea);\n";
    echo "  }\n";
    echo "  \n";
    // PERBAIKAN: Function to share to WhatsApp with RW-based routing (menggunakan template literals yang benar)
    echo "  // Function to share to WhatsApp with RW-based routing\n";
    echo "  window.shareToWhatsApp = function() {\n";
    echo "    const nomorPengaduan = document.getElementById('nomorPengaduan').textContent;\n";
    echo "    let whatsappUrl;\n";
    echo "    \n";
    echo "    if (kadusInfo) {\n";
    echo "      // Kirim ke kepala dusun yang sesuai dengan RW\n";
    echo "      const message = `Assalamu'alaikum Bapak \${kadusInfo.nama}.\\n\\nSaya warga RW \${kadusInfo.rw} telah membuat pengaduan di SIPANDU Desa Linggar dengan nomor: \${nomorPengaduan}\\n\\nMohon bantuan Bapak untuk menindaklanjuti pengaduan ini.\\n\\nTerima kasih.\\n\\nSalam,\\nWarga \${kadusInfo.dusun}`;\n";
    echo "      whatsappUrl = `https://wa.me/\${kadusInfo.whatsapp}?text=\${encodeURIComponent(message)}`;\n";
    echo "    } else {\n";
    echo "      // Default message jika RW tidak diketahui\n";
    echo "      const message = `Saya telah membuat pengaduan di SIPANDU Desa Linggar dengan nomor: \${nomorPengaduan}\\n\\nMohon bantuan untuk menindaklanjuti pengaduan ini.\\n\\nTerima kasih.`;\n";
    echo "      whatsappUrl = `https://wa.me/?text=\${encodeURIComponent(message)}`;\n";
    echo "    }\n";
    echo "    \n";
    echo "    // Buka WhatsApp di tab baru\n";
    echo "    window.open(whatsappUrl, '_blank');\n";
    echo "    \n";
    echo "    // Berikan feedback visual\n";
    echo "    const whatsappButton = document.getElementById('whatsappButton');\n";
    echo "    const originalContent = whatsappButton.innerHTML;\n";
    echo "    whatsappButton.innerHTML = '<i class=\"fas fa-check me-1\"></i> Dikirim!';\n";
    echo "    whatsappButton.classList.remove('btn-outline-success');\n";
    echo "    whatsappButton.classList.add('btn-success');\n";
    echo "    \n";
    echo "    setTimeout(() => {\n";
    echo "      whatsappButton.innerHTML = originalContent;\n";
    echo "      whatsappButton.classList.remove('btn-success');\n";
    echo "      whatsappButton.classList.add('btn-outline-success');\n";
    echo "    }, 3000);\n";
    echo "  };\n";
    echo "  \n";
    echo "});\n";
    echo "</script>\n";
    
    // Add CSS for pulse animation and enhanced styling
    echo "<style>\n";
    echo "@keyframes pulse {\n";
    echo "  0% { transform: scale(1); }\n";
    echo "  50% { transform: scale(1.05); }\n";
    echo "  100% { transform: scale(1); }\n";
    echo "}\n";
    echo ".swal-wide {\n";
    echo "  font-family: 'Inter', sans-serif;\n";
    echo "}\n";
    echo "#nomorPengaduan {\n";
    echo "  user-select: all;\n";
    echo "  cursor: pointer;\n";
    echo "  transition: all 0.3s ease;\n";
    echo "}\n";
    echo "#nomorPengaduan:hover {\n";
    echo "  background: linear-gradient(135deg, #bbdefb, #90caf9) !important;\n";
    echo "  transform: scale(1.02);\n";
    echo "}\n";
    echo ".btn:hover {\n";
    echo "  transform: translateY(-2px);\n";
    echo "  box-shadow: 0 4px 12px rgba(0,0,0,0.15);\n";
    echo "}\n";
    echo "#whatsappButton:hover {\n";
    echo "  background-color: #25d366 !important;\n";
    echo "  border-color: #25d366 !important;\n";
    echo "  color: white !important;\n";
    echo "}\n";
    echo "</style>\n";
}
?>
<style>
        html {
            color-scheme: light dark;
        }
        :root {
            --primary-color: #16a34a;
            --primary-color-rgb: 22, 163, 74;
            --success-color: #22c55e;
            --warning-color: #f59e0b;
            --info-color: #38bdf8;
            --danger-color: #ef4444;
            --light-bg: #ffffff;
            --light-surface: #f8fafc;
            --light-card: #ffffff;
            --light-text: #1e293b;
            --light-text-muted: #64748b;
            --dark-bg: #0f172a;
            --dark-surface: #1e293b;
            --dark-card: #334155;
            --dark-text: #f1f5f9;
            --dark-text-muted: #94a3b8;
            --dark-border: #475569;
        }
        [data-theme="light"] {
            --bg-color: var(--light-bg);
            --surface-color: var(--light-surface);
            --card-color: var(--light-card);
            --text-color: var(--light-text);
            --text-muted: var(--light-text-muted);
            --border-color: #e2e8f0;
        }
        [data-theme="dark"] {
            --bg-color: var(--dark-bg);
            --surface-color: var(--dark-surface);
            --card-color: var(--dark-card);
            --text-color: var(--dark-text);
            --text-muted: var(--dark-text-muted);
            --border-color: var(--dark-border);
        }
        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            transition: background-color 0.3s, color 0.3s;
            font-family: 'Inter', sans-serif;
        }
        h1, h2, h3, h4, h5, h6 {
            color: var(--text-color);
            transition: color 0.3s;
        }
        p, span, .lead, .fw-semibold, .fw-bold, .card-title, .card-text {
            color: var(--text-color);
            transition: color 0.3s;
        }
        .text-muted, .small, .text-muted * {
            color: var(--text-muted) !important;
            opacity: 0.85;
        }
        .text-primary { color: var(--primary-color) !important; }
        .text-success { color: var(--success-color) !important; }
        .btn-light, .btn-outline-light:hover { color: var(--primary-color); }
        .header {
            background: linear-gradient(135deg, var(--primary-color), #059669);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        .navbar {
            min-height: 60px !important;
            padding-top: 0.5rem !important;
            padding-bottom: 0.5rem !important;
            background: transparent !important;
        }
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
        .navbar-brand .fa-home {
            font-size: 1.25rem;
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
        .nav-link {
            font-family: 'Inter', sans-serif;
        }
        .brand-main {
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
        }
      .brand-subtitle {
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            font-weight: 400;
            opacity: 0.9;
            color: white;
            margin-left: 0.1rem;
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
            transition: box-shadow 0.2s;
        }
        .navbar-toggler:focus, .navbar-toggler:hover {
            box-shadow: 0 4px 16px 0 rgba(255,255,255,0.13);
        }
        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255,255,255,1%29' stroke-width='2' stroke-linecap='round' stroke-miterlimit='10' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
        @media (max-width: 768px) {
            .navbar-brand {
                font-size: 1.1rem;
                gap: 0.5rem;
                padding: 0.18rem 0;
            }
            .navbar-brand .fa-home {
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
        .theme-toggle {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s, box-shadow 0.3s, transform 0.3s;
            position: relative;
            overflow: hidden;
        }
        .theme-toggle:active {
            transform: scale(0.92) rotate(-15deg);
            box-shadow: 0 0 0 4px rgba(34,197,94,0.15);
        }
        .theme-toggle:hover {
            background: rgba(255,255,255,0.2);
            transform: scale(1.1) rotate(10deg);
        }
        .theme-toggle i {
            transition: transform 0.4s cubic-bezier(.4,2,.6,1), color 0.3s;
        }
        .theme-toggle.rotating i {
            transform: rotate(180deg);
        }
        .main-content {
            background: var(--surface-color);
            color: var(--text-color);
            transition: background 0.3s, color 0.3s;
        }
        .card, .card-header, .card-footer {
            background: var(--card-color) !important;
            color: var(--text-color) !important;
            border-color: var(--border-color) !important;
            transition: background 0.3s, color 0.3s, border-color 0.3s;
        }
        .card-title, .card-text {
            color: var(--text-color) !important;
        }
        .form-control, .form-select {
            background: var(--surface-color) !important;
            color: var(--text-color) !important;
            border-color: var(--border-color) !important;
            transition: background 0.3s, color 0.3s, border-color 0.3s;
        }
        .form-control:focus, .form-select:focus {
            background: var(--surface-color) !important;
            color: var(--text-color) !important;
            border-color: var(--primary-color) !important;
            box-shadow: 0 0 0 0.2rem rgba(22,163,74,0.15) !important;
        }
        .form-label, label, .form-text, .lead {
            color: var(--text-color) !important;
        }
        .form-control::placeholder, .form-select::placeholder {
            color: var(--text-muted) !important;
            opacity: 1;
        }
        .alert {
            background: var(--surface-color) !important;
            color: var(--text-color) !important;
            border-color: var(--border-color) !important;
        }
        .alert-success {
            background: rgba(34,197,94,0.12) !important;
            color: var(--success-color) !important;
            border-color: var(--success-color) !important;
        }
        .alert-info {
            background: rgba(56,189,248,0.12) !important;
            color: var(--info-color) !important;
            border-color: var(--info-color) !important;
        }
        .alert-warning {
            background: rgba(245,158,11,0.12) !important;
            color: var(--warning-color) !important;
            border-color: var(--warning-color) !important;
        }
        .alert-danger {
            background: rgba(239,68,68,0.12) !important;
            color: var(--danger-color) !important;
            border-color: var(--danger-color) !important;
        }
        .btn-success {
            background: var(--primary-color) !important;
            border-color: var(--primary-color) !important;
            color: #fff !important;
            transition: background 0.3s, color 0.3s, border-color 0.3s;
        }
        .btn-success:hover {
            background: #12813c !important;
            border-color: #12813c !important;
        }
        .btn-outline-success {
            color: var(--primary-color) !important;
            border-color: var(--primary-color) !important;
            background: transparent !important;
        }
        .btn-outline-success:hover {
            background: var(--primary-color) !important;
            color: #fff !important;
        }
        .btn-outline-light:hover {
            background: #fff !important;
            color: var(--primary-color) !important;
        }
        .form-check-input:checked {
            background-color: var(--primary-color) !important;
            border-color: var(--primary-color) !important;
        }
        .form-check-label {
            color: var(--text-color) !important;
        }
        .progress {
            background: var(--surface-color) !important;
        }
        .progress-bar {
            color: #fff !important;
        }
        .badge {
            color: #fff !important;
        }
        .bg-success {
            background: var(--primary-color) !important;
            color: #fff !important;
        }
        .bg-info {
            background: var(--info-color) !important;
            color: #fff !important;
        }
        .bg-warning {
            background: var(--warning-color) !important;
            color: #232526 !important;
        }
        .bg-danger {
            background: var(--danger-color) !important;
            color: #fff !important;
        }
        .footer {
            background: linear-gradient(135deg, var(--dark-bg), var(--dark-surface));
            color: #fff;
            padding: 60px 0 30px;
            transition: background 0.3s, color 0.3s;
        }
        .footer a {
            color: #e0e0e0;
            transition: color 0.3s;
        }
        .footer a:hover {
            color: var(--primary-color);
        }
        .footer h5, .footer h6, .footer p, .footer small {
            color: #fff;
        }
        .footer .text-muted {
            color: #bdbdbd !important;
        }
        .footer i, .footer svg {
            color: #fff !important;
        }
        
        /* Animasi untuk transisi alamat */
        .alamat-transition {
            transition: all 0.3s ease-in-out;
        }
        
        .fade-out {
            opacity: 0;
            transform: translateX(-10px);
        }
        
        .fade-in {
            opacity: 1;
            transform: translateX(0);
        }
        
        /* Enhanced Form Validation Styles */
        .invalid-feedback {
            font-size: 0.875rem;
            font-weight: 500;
            margin-top: 0.25rem;
            animation: fadeInError 0.3s ease-in-out;
        }

        @keyframes fadeInError {
            from {
                opacity: 0;
                transform: translateY(-5px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Enhanced invalid state styling */
        .form-control.is-invalid, .form-select.is-invalid {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
        }

        .form-control.is-invalid:focus, .form-select.is-invalid:focus {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
        }

        /* Enhanced valid state styling */
        .form-control.is-valid, .form-select.is-valid {
            border-color: #28a745 !important;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.15) !important;
        }

        .form-control.is-valid:focus, .form-select.is-valid:focus {
            border-color: #28a745 !important;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25) !important;
        }

        /* Form error summary styling */
        #form-error-summary {
            margin-bottom: 1.5rem;
            border-left: 4px solid #dc3545;
            font-weight: 500;
        }

        /* DARK THEME: Semua elemen berubah total saat dark mode */
        [data-bs-theme="dark"] body, body[data-bs-theme="dark"], html[data-bs-theme="dark"] {
            background-color: #181a1b !important;
            color: #f1f3f4 !important;
        }
        [data-bs-theme="dark"] .btn-outline-success:hover {
            background-color: #28a745 !important;
            border-color: #28a745 !important;
            color: #fff !important;
        }
        [data-bs-theme="dark"] .btn-close {
            filter: invert(1);
        }
        [data-bs-theme="dark"] .shadow-lg {
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.5) !important;
        }
        [data-bs-theme="dark"] .shadow {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.3) !important;
        }
        [data-bs-theme="dark"] .card-title,
        [data-bs-theme="dark"] .card-text,
        [data-bs-theme="dark"] .display-4,
        [data-bs-theme="dark"] h1, [data-bs-theme="dark"] h2, [data-bs-theme="dark"] h3, [data-bs-theme="dark"] h4, [data-bs-theme="dark"] h5, [data-bs-theme="dark"] h6 {
            color: #fff !important;
        }
        [data-bs-theme="dark"] .form-control::placeholder,
        [data-bs-theme="dark"] .form-select::placeholder {
            color: #bdbdbd !important;
            opacity: 1;
        }
        [data-bs-theme="dark"] .form-check-input:checked {
            background-color: #28a745 !important;
            border-color: #28a745 !important;
        }
        [data-bs-theme="dark"] .form-check-label {
            color: #e0e0e0 !important;
        }
        [data-bs-theme="dark"] .border-0 {
            border: none !important;
        }
        [data-bs-theme="dark"] .border {
            border-color: #3a3a3a !important;
        }
        [data-bs-theme="dark"] .form-text {
            color: #bdbdbd !important;
        }
        /* LIGHT THEME: Pastikan tetap bersih di mode terang */
        [data-bs-theme="light"] body,
        body:not([data-bs-theme="dark"]) {
            background-color: #ffffff;
            color: #212529;
        }
        [data-bs-theme="light"] .card,
        body:not([data-bs-theme="dark"]) .card {
            background-color: #ffffff;
            border-color: #dee2e6;
            color: #212529;
        }
        /* High contrast mode support */
        @media (prefers-contrast: high) {
            .form-control,
            .form-select {
                border-width: 2px !important;
            }
            .btn {
                border-width: 2px !important;
                font-weight: bold !important;
            }
        }
        .fw-semibold {
            font-weight: 600 !important;
        }
        .display-4 {
            font-weight: 700 !important;
        }
        @media (prefers-color-scheme: dark) {
            .form-control::placeholder,
            .form-select::placeholder {
                color: #adb5bd !important;
                opacity: 1;
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-content {
                padding-top: 80px !important;
            }
            .footer {
                padding: 40px 0 20px;
            }
        }
        * {
            transition: color 0.3s, background-color 0.3s, border-color 0.3s;
        }
        /* Hilangkan outline/border pada icon bulat (contoh: moon icon) */
        .icon-circle, .icon-circle:focus, .icon-circle:active {
            outline: none !important;
            border: none !important;
            box-shadow: none !important;
        }
    </style>
    <script>
    // Theme Toggle Function
    function toggleTheme() {
        const html = document.documentElement;
        const themeIcon = document.getElementById('theme-icon');
        const toggleBtn = themeIcon.closest('.theme-toggle');
        const currentTheme = html.getAttribute('data-theme');
        // Tambahkan efek rotate pada ikon
        if (toggleBtn) {
            toggleBtn.classList.add('rotating');
            setTimeout(() => toggleBtn.classList.remove('rotating'), 400);
        }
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
    // Auto Theme Detection & Load saved theme
    document.addEventListener('DOMContentLoaded', function() {
        const html = document.documentElement;
        const themeIcon = document.getElementById('theme-icon');
        let savedTheme = localStorage.getItem('theme');
        if (!savedTheme) {
            savedTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        html.setAttribute('data-theme', savedTheme);
        themeIcon.className = savedTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
            if (!localStorage.getItem('theme')) {
                const newTheme = e.matches ? 'dark' : 'light';
                html.setAttribute('data-theme', newTheme);
                themeIcon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            }
        });
    });
    </script>

<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">
<head>
    <meta charset="UTF-8">
    <!-- Favicon/Logo Website -->
    <link rel="icon" type="image/png" href="images/lambang.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Pengaduan - Sistem Pengaduan Warga</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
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
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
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
                            <a class="nav-link active" href="pengaduan.php"><i class="fas fa-plus-circle me-1"></i> Buat Pengaduan</a>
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

    <!-- Main Content -->
    <main class="main-content" style="padding-top: 100px;">
        <div class="container py-5">
            <!-- Header -->
            <div class="row mb-5">
                <div class="col-12 text-center" data-aos="fade-down">
                    <h1 class="display-4 fw-bold text-success mb-3">
                        <i class="fas fa-edit me-3"></i>Form Pengaduan
                    </h1>
                    <p class="lead text-muted">Sampaikan keluhan, aspirasi, atau laporan Anda kepada Kepala Dusun</p>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert" data-aos="fade-up">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert" data-aos="fade-up">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>

            <!-- Form Pengaduan -->
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card shadow-lg border-0" data-aos="fade-up">
                        <div class="card-header bg-success text-white py-3">
                            <h5 class="card-title mb-0" style="color:#fff !important;">
                                <i class="fas fa-file-alt me-2"></i>Formulir Pengaduan Warga
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST" enctype="multipart/form-data" id="pengaduanForm">
                                <!-- Data Pelapor -->
                                <div class="row mb-4">
                                    <div class="col-12">
                                        <h6 class="text-success fw-bold mb-3">
                                            <i class="fas fa-user me-2"></i>Data Pelapor
                                        </h6>
                                    </div>
                                    
                                   <!-- NIK -->
                                    <div class="col-md-6 mb-3">
                                        <label for="nik" class="form-label fw-semibold">
                                            <i class="fas fa-id-card me-1"></i>NIK (Nomor Induk Kependudukan)
                                            <span class="text-danger" style="font-size:0.9em;">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="nik" name="nik" 
                                            required 
                                            pattern="[0-9]{16}" 
                                            title="NIK harus 16 digit angka"
                                            placeholder="327xxxxxxxxx1234"
                                            maxlength="16"
                                            autocomplete="off"
                                            value="<?php echo isset($_POST['nik']) ? htmlspecialchars($_POST['nik']) : ''; ?>">
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    
                                    <!-- Nama Pelapor -->
                                    <div class="col-md-6 mb-3">
                                        <label for="nama_pelapor" class="form-label fw-semibold">
                                            <i class="fas fa-user me-1"></i>Nama Lengkap  
                                            <span class="text-danger" style="font-size:0.9em;">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="nama_pelapor" name="nama_pelapor" 
                                               required 
                                               style="text-transform:uppercase" 
                                               autocomplete="off" 
                                               pattern="[A-Z\s]+" 
                                               title="Nama lengkap harus huruf besar semua, tidak boleh mengandung angka atau simbol"
                                               maxlength="100"
                                               value="<?php echo isset($_POST['nama_pelapor']) ? htmlspecialchars($_POST['nama_pelapor']) : ''; ?>">
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    
                                    <!-- No Telepon -->
                                    <div class="col-md-6 mb-3">
                                        <label for="no_telepon" class="form-label fw-semibold">
                                            <i class="fas fa-phone me-1"></i>No. WhatsApp 
                                            <span class="text-danger" style="font-size:0.9em;">*</span>
                                        </label>
                                        <input type="tel" class="form-control" id="no_telepon" name="no_telepon" 
                                               required
                                               pattern="[0-9]+" 
                                               title="Nomor WhatsApp hanya boleh angka" 
                                               autocomplete="off" 
                                               inputmode="numeric"
                                               maxlength="15"
                                               minlength="10"
                                               value="<?php echo isset($_POST['no_telepon']) ? htmlspecialchars($_POST['no_telepon']) : ''; ?>">
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    
                                    <!-- RT RW -->
                                    <div class="col-md-6 mb-3">
                                        <div class="row">
                                            <div class="col-6">
                                                <label for="rt" class="form-label fw-semibold">
                                                    <i class="fas fa-home me-1"></i>RT
                                                    <span class="text-danger" style="font-size:0.9em;">*</span>
                                                </label>
                                                <select class="form-select" id="rt" name="rt" required>
                                                    <option value="">Pilih RT</option>
                                                    <?php for ($i=1; $i<=12; $i++): 
                                                        $val = str_pad($i, 2, '0', STR_PAD_LEFT); 
                                                        $selected = (isset($_POST['rt']) && $_POST['rt'] == $val) ? 'selected' : '';
                                                    ?>
                                                        <option value="<?= $val ?>" <?= $selected ?>><?= $val ?></option>
                                                    <?php endfor; ?>
                                                </select>
                                                <div class="invalid-feedback"></div>
                                            </div>
                                            <div class="col-6">
                                                <label for="rw" class="form-label fw-semibold">
                                                    <i class="fas fa-building me-1"></i>RW
                                                    <span class="text-danger" style="font-size:0.9em;">*</span>
                                                </label>
                                                <select class="form-select" id="rw" name="rw" required>
                                                    <option value="">Pilih RW</option>
                                                    <?php for ($i=1; $i<=12; $i++): 
                                                        $val = str_pad($i, 2, '0', STR_PAD_LEFT); 
                                                        $selected = (isset($_POST['rw']) && $_POST['rw'] == $val) ? 'selected' : '';
                                                    ?>
                                                        <option value="<?= $val ?>" <?= $selected ?>><?= $val ?></option>
                                                    <?php endfor; ?>
                                                </select>
                                                <div class="invalid-feedback"></div>
                                            </div>
                                        </div>
                                    </div>
                                 <!-- Checkbox Warga Luar Desa -->
                                    <div class="col-12 mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="warga_luar_desa" name="warga_luar_desa" onchange="toggleAlamat()" <?php echo isset($_POST['warga_luar_desa']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label fw-semibold" for="warga_luar_desa">
                                                  
                                                <i class="fas fa-map-marker-alt me-1"></i>
                                                Warga luar Desa Linggar
                                                <span class="text-danger" style="font-size:0.9em;">(Centang jika domisili di luar Desa Linggar)</span>
                                            </label>
                                        </div>
                                        <div class="form-text">
                                            <small></small>
                                        </div>
                                    </div>
                                           
                                    <!-- Alamat (Dynamic) -->
                                    <div class="col-12 mb-3">
                                        <div id="alamat-container" class="alamat-transition">
                                            <?php 
                                                $isWargaLuar = isset($_POST['warga_luar_desa']);
                                                $alamatValue = $isWargaLuar ? 
                                                    (isset($_POST['alamat_luar_desa']) ? $_POST['alamat_luar_desa'] : '') : 
                                                    (isset($_POST['alamat_domisili']) ? $_POST['alamat_domisili'] : '');
                                            ?>
                                            <label for="<?php echo $isWargaLuar ? 'alamat_luar_desa' : 'alamat_domisili'; ?>" class="form-label fw-semibold" id="alamat-label">
                                                <i class="fas fa-map-marker-alt me-1"></i><?php echo $isWargaLuar ? 'Alamat Luar Desa' : 'Alamat Domisili'; ?>
                                                <span class="text-danger" style="font-size:0.9em;">*</span>
                                            </label>
                                            <textarea class="form-control" 
                                                      id="<?php echo $isWargaLuar ? 'alamat_luar_desa' : 'alamat_domisili'; ?>" 
                                                      name="<?php echo $isWargaLuar ? 'alamat_luar_desa' : 'alamat_domisili'; ?>" 
                                                      rows="3" 
                                                      required 
                                                      placeholder="<?php echo $isWargaLuar ? 'Masukkan alamat lengkap di luar Desa Linggar' : 'Masukkan alamat lengkap di Desa Linggar'; ?>"
                                                      maxlength="500"><?php echo htmlspecialchars($alamatValue); ?></textarea>
                                            <div class="invalid-feedback" id="alamat-feedback">
                                                <?php echo $isWargaLuar ? 'Alamat luar desa wajib diisi' : 'Alamat domisili wajib diisi'; ?>
                                            </div>
                                            <div class="form-text">
                                                <small id="alamat-help"><?php echo $isWargaLuar ? 'Alamat lengkap domisili di luar Desa Linggar' : 'Alamat lengkap domisili di Desa Linggar'; ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Data Pengaduan -->
                                <div class="row mb-4">
                                    <div class="col-12">
                                        <h6 class="text-success fw-bold mb-3">
                                            <i class="fas fa-clipboard-list me-2"></i>Data Pengaduan
                                        </h6>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label for="kategori_id" class="form-label fw-semibold">
                                            <i class="fas fa-tags me-1"></i>Kategori Pengaduan 
                                            <span class="text-danger" style="font-size:0.9em;">*</span>
                                        </label>
                                        <select class="form-select" id="kategori_id" name="kategori_id" required>
                                            <option value="">Pilih Kategori</option>
                                            <?php 
                                            mysqli_data_seek($result_kategori, 0); // Reset pointer
                                            while ($kategori = mysqli_fetch_assoc($result_kategori)): ?>
                                                <option value="<?= $kategori['id'] ?>" <?= (isset($_POST['kategori_id']) && $_POST['kategori_id'] == $kategori['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($kategori['nama_kategori']) ?> - <?= htmlspecialchars($kategori['deskripsi']) ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label for="judul_pengaduan" class="form-label fw-semibold">
                                            <i class="fas fa-heading me-1"></i>Judul Pengaduan
                                            <span class="text-danger" style="font-size:0.9em;">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="judul_pengaduan" name="judul_pengaduan" 
                                               placeholder="Contoh: Jalan Berlubang di Depan Rumah" required
                                               value="<?php echo isset($_POST['judul_pengaduan']) ? htmlspecialchars($_POST['judul_pengaduan']) : ''; ?>">
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label for="isi_pengaduan" class="form-label fw-semibold">
                                            <i class="fas fa-align-left me-1"></i>Isi Pengaduan 
                                            <span class="text-danger" style="font-size:0.9em;">*</span>
                                        </label>
                                        <textarea class="form-control" id="isi_pengaduan" name="isi_pengaduan" rows="5" 
                                                  placeholder="Jelaskan secara detail pengaduan Anda..." required><?php echo isset($_POST['isi_pengaduan']) ? htmlspecialchars($_POST['isi_pengaduan']) : ''; ?></textarea>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label for="file_lampiran" class="form-label fw-semibold">
                                            <i class="fas fa-paperclip me-1"></i>Lampiran File (Opsional)
                                        </label>
                                        <input type="file" class="form-control" id="file_lampiran" name="file_lampiran" 
                                               accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                                        <div class="form-text">Format yang diizinkan: JPG, PNG, PDF, DOC, DOCX. Maksimal 5MB</div>
                                    </div>
                                </div>

                                <!-- Submit Button -->
                                <div class="text-center">
                                    <button type="submit" class="btn btn-success btn-lg px-5 py-3 rounded-pill shadow">
                                        <i class="fas fa-paper-plane me-2"></i>Kirim Pengaduan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Info Box -->
            <div class="row mt-5">
                <div class="col-lg-6 mx-auto">
                    <div class="card border-success" data-aos="fade-up" data-aos-delay="200">
                        <div class="card-body text-center">
                            <i class="fas fa-info-circle text-success fs-1 mb-3"></i>
                            <h5 class="card-title text-success">Informasi Penting</h5>
                            <p class="card-text">
                                Setelah mengirim pengaduan, Anda akan mendapatkan ID Pengaduan yang dapat digunakan 
                                untuk melacak status pengaduan di halaman <strong>Riwayat</strong>.
                            </p>
                            <a href="riwayat.php" class="btn btn-outline-success">
                                <i class="fas fa-search me-1"></i>Cek Riwayat Pengaduan
                            </a>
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
        // Enhanced Form Validation with Real-time Required Field Warnings

        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('pengaduanForm');
            
            // Configuration for all required fields
            const requiredFields = {
                'nik': {
                    label: 'NIK',
                    validation: (value) => {
                        if (!value) return 'NIK wajib diisi';
                        if (!/^\d{16}$/.test(value)) return 'NIK harus 16 digit angka';
                        return null;
                    }
                },
                'nama_pelapor': {
                    label: 'Nama Lengkap',
                    validation: (value) => {
                        if (!value.trim()) return 'Nama lengkap wajib diisi';
                        if (!/^[A-Z\s]+$/.test(value)) return 'Nama harus huruf besar semua, tanpa angka atau simbol';
                        return null;
                    }
                },
                'no_telepon': {
                    label: 'No. WhatsApp',
                    validation: (value) => {
                        if (!value) return 'No. WhatsApp wajib diisi';
                        if (!/^\d{10,15}$/.test(value)) return 'No. WhatsApp harus 10-15 digit angka';
                        return null;
                    }
                },
                'rt': {
                    label: 'RT',
                    validation: (value) => {
                        if (!value) return 'RT wajib dipilih';
                        return null;
                    }
                },
                'rw': {
                    label: 'RW',
                    validation: (value) => {
                        if (!value) return 'RW wajib dipilih';
                        return null;
                    }
                },
                'kategori_id': {
                    label: 'Kategori Pengaduan',
                    validation: (value) => {
                        if (!value) return 'Kategori pengaduan wajib dipilih';
                        return null;
                    }
                },
                'judul_pengaduan': {
                    label: 'Judul Pengaduan',
                    validation: (value) => {
                        if (!value.trim()) return 'Judul pengaduan wajib diisi';
                        if (value.trim().length < 5) return 'Judul pengaduan minimal 5 karakter';
                        return null;
                    }
                },
                'isi_pengaduan': {
                    label: 'Isi Pengaduan',
                    validation: (value) => {
                        if (!value.trim()) return 'Isi pengaduan wajib diisi';
                        if (value.trim().length < 10) return 'Isi pengaduan minimal 10 karakter';
                        return null;
                    }
                }
            };

            // Function to create error message element
            function createErrorElement(fieldId) {
                const errorId = `${fieldId}-error`;
                let errorDiv = document.getElementById(errorId);
                
                if (!errorDiv) {
                    errorDiv = document.createElement('div');
                    errorDiv.id = errorId;
                    errorDiv.className = 'invalid-feedback d-block';
                    errorDiv.style.cssText = 'font-size: 0.875rem; font-weight: 500; margin-top: 0.25rem; animation: fadeInError 0.3s ease-in-out; display: none;';
                    
                    const field = document.getElementById(fieldId);
                    const existingFeedback = field.parentNode.querySelector('.invalid-feedback');
                    if (existingFeedback) {
                        existingFeedback.parentNode.replaceChild(errorDiv, existingFeedback);
                    } else {
                        const parent = field.closest('.col-12, .col-md-6, .col-6');
                        if (parent) {
                            parent.appendChild(errorDiv);
                        } else {
                            field.parentNode.insertBefore(errorDiv, field.nextSibling);
                        }
                    }
                }
                
                return errorDiv;
            }

            // Function to show error
            function showError(fieldId, message) {
                const field = document.getElementById(fieldId);
                const errorDiv = createErrorElement(fieldId);
                
                field.classList.remove('is-valid');
                field.classList.add('is-invalid');
                errorDiv.textContent = message;
                errorDiv.style.display = 'block';
                errorDiv.classList.add('text-danger');
            }

            // Function to clear error
            function clearError(fieldId) {
                const field = document.getElementById(fieldId);
                const errorDiv = document.getElementById(`${fieldId}-error`);
                
                field.classList.remove('is-invalid');
                if (errorDiv) {
                    errorDiv.style.display = 'none';
                }
            }

            // Function to show success
            function showSuccess(fieldId) {
                const field = document.getElementById(fieldId);
                field.classList.remove('is-invalid');
                field.classList.add('is-valid');
                clearError(fieldId);
            }

            // Function to validate field
            function validateField(fieldId, showSuccessState = true) {
                const field = document.getElementById(fieldId);
                if (!field) return true;

                const config = requiredFields[fieldId];
                if (!config) return true;

                const value = field.value;
                const errorMessage = config.validation(value);

                if (errorMessage) {
                    showError(fieldId, errorMessage);
                    return false;
                } else {
                    clearError(fieldId);
                    if (showSuccessState && value.trim()) {
                        showSuccess(fieldId);
                    }
                    return true;
                }
            }

            // Special handling for alamat field (dynamic)
            function validateAlamatField() {
                const isWargaLuar = document.getElementById('warga_luar_desa').checked;
                const fieldName = isWargaLuar ? 'alamat_luar_desa' : 'alamat_domisili';
                const field = document.querySelector(`[name="${fieldName}"]`);
                
                if (!field) return true;

                const value = field.value.trim();
                const errorMessage = !value ? 
                    (isWargaLuar ? 'Alamat luar desa wajib diisi' : 'Alamat domisili wajib diisi') : 
                    null;

                if (errorMessage) {
                    field.classList.remove('is-valid');
                    field.classList.add('is-invalid');
                    
                    // Show error in existing invalid-feedback div
                    const existingFeedback = field.parentNode.querySelector('.invalid-feedback');
                    if (existingFeedback) {
                        existingFeedback.style.display = 'block';
                        existingFeedback.textContent = errorMessage;
                    }
                    return false;
                } else {
                    field.classList.remove('is-invalid');
                    if (value) {
                        field.classList.add('is-valid');
                    }
                    
                    const existingFeedback = field.parentNode.querySelector('.invalid-feedback');
                    if (existingFeedback) {
                        existingFeedback.style.display = 'none';
                    }
                    return true;
                }
            }

            // Enhanced NIK validation
            function validateNIK(input) {
                const value = input.value;
                const regex = /^[0-9]*$/;
                
                // Remove non-numeric characters
                if (!regex.test(value)) {
                    input.value = value.replace(/[^0-9]/g, '');
                    return;
                }
                
                // Validate using main validation function
                setTimeout(() => validateField('nik'), 1);
            }

            // Enhanced name validation
            function validateName(input) {
                const value = input.value.toUpperCase();
                const regex = /^[A-Z\s]*$/;
                
                if (!regex.test(value)) {
                    input.value = value.replace(/[^A-Z\s]/g, '');
                } else {
                    input.value = value;
                }
                
                setTimeout(() => validateField('nama_pelapor'), 1);
            }

            // Enhanced phone validation
            function validatePhone(input) {
                const value = input.value;
                const regex = /^[0-9]*$/;
                
                if (!regex.test(value)) {
                    input.value = value.replace(/[^0-9]/g, '');
                }
                
                setTimeout(() => validateField('no_telepon'), 1);
            }

            // Setup field validators
            const nikField = document.getElementById('nik');
            if (nikField) {
                // Prevent non-numeric input
                nikField.addEventListener('keypress', function(e) {
                    if (!/[0-9]/.test(e.key) && !['Backspace', 'Delete', 'Tab', 'Escape', 'Enter'].includes(e.key)) {
                        e.preventDefault();
                    }
                });
                
                nikField.addEventListener('input', function() {
                    validateNIK(this);
                });
                
                nikField.addEventListener('blur', function() {
                    validateField('nik');
                });
                
                nikField.addEventListener('paste', function(e) {
                    setTimeout(() => validateNIK(this), 1);
                });
            }

            // Name field validation
            const namaField = document.getElementById('nama_pelapor');
            if (namaField) {
                namaField.addEventListener('keypress', function(e) {
                    const char = e.key.toUpperCase();
                    if (!/[A-Z\s]/.test(char) && !['Backspace', 'Delete', 'Tab', 'Escape', 'Enter'].includes(e.key)) {
                        e.preventDefault();
                    }
                });
                
                namaField.addEventListener('input', function() {
                    validateName(this);
                });
                
                namaField.addEventListener('blur', function() {
                    validateField('nama_pelapor');
                });
                
                namaField.addEventListener('paste', function(e) {
                    setTimeout(() => validateName(this), 1);
                });
            }

            // Phone field validation
            const phoneField = document.getElementById('no_telepon');
            if (phoneField) {
                phoneField.addEventListener('keypress', function(e) {
                    if (!/[0-9]/.test(e.key) && !['Backspace', 'Delete', 'Tab', 'Escape', 'Enter'].includes(e.key)) {
                        e.preventDefault();
                    }
                });
                
                phoneField.addEventListener('input', function() {
                    validatePhone(this);
                });
                
                phoneField.addEventListener('blur', function() {
                    validateField('no_telepon');
                });
                
                phoneField.addEventListener('paste', function(e) {
                    setTimeout(() => validatePhone(this), 1);
                });
            }

            // Setup validation for other required fields
            Object.keys(requiredFields).forEach(fieldId => {
                if (['nik', 'nama_pelapor', 'no_telepon'].includes(fieldId)) return; // Already handled above
                
                const field = document.getElementById(fieldId);
                if (field) {
                    field.addEventListener('blur', function() {
                        validateField(fieldId);
                    });
                    
                    field.addEventListener('input', function() {
                        // Clear error immediately when user starts typing
                        if (this.classList.contains('is-invalid')) {
                            validateField(fieldId, false);
                        }
                    });

                    field.addEventListener('change', function() {
                        validateField(fieldId);
                    });
                }
            });

            // Alamat field validation (dynamic field)
            const alamatContainer = document.getElementById('alamat-container');
            if (alamatContainer) {
                alamatContainer.addEventListener('blur', function(e) {
                    if (e.target.tagName === 'TEXTAREA') {
                        validateAlamatField();
                    }
                }, true);
                
                alamatContainer.addEventListener('input', function(e) {
                    if (e.target.tagName === 'TEXTAREA' && e.target.classList.contains('is-invalid')) {
                        setTimeout(validateAlamatField, 100);
                    }
                }, true);
            }

            // Form submission validation
            form.addEventListener('submit', function(e) {
                let isFormValid = true;
                const errors = [];

                // Validate all required fields
                Object.keys(requiredFields).forEach(fieldId => {
                    if (!validateField(fieldId)) {
                        isFormValid = false;
                        const config = requiredFields[fieldId];
                        errors.push(config.label);
                    }
                });

                // Validate alamat field
                if (!validateAlamatField()) {
                    isFormValid = false;
                    errors.push('Alamat');
                }

                if (!isFormValid) {
                    e.preventDefault();
                    
                    // Scroll to first error field
                    const firstErrorField = form.querySelector('.is-invalid');
                    if (firstErrorField) {
                        firstErrorField.scrollIntoView({ 
                            behavior: 'smooth', 
                            block: 'center' 
                        });
                        firstErrorField.focus();
                    }
                    
                    // Show summary error message
                    const errorSummary = `Harap lengkapi field wajib berikut: ${errors.join(', ')}`;
                    
                    // Create or update error summary alert
                    let alertDiv = document.getElementById('form-error-summary');
                    if (!alertDiv) {
                        alertDiv = document.createElement('div');
                        alertDiv.id = 'form-error-summary';
                        alertDiv.className = 'alert alert-danger alert-dismissible fade show';
                        alertDiv.innerHTML = `
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <span id="error-summary-text"></span>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        `;
                        
                        // Insert at top of form
                        const cardBody = form.closest('.card-body');
                        cardBody.insertBefore(alertDiv, cardBody.firstChild);
                    }
                    
                    document.getElementById('error-summary-text').textContent = errorSummary;
                    alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    
                    return false;
                } else {
                    // Remove error summary if exists
                    const alertDiv = document.getElementById('form-error-summary');
                    if (alertDiv) {
                        alertDiv.remove();
                    }
                }
            });

            // Auto-dismiss error summary when user starts fixing errors
            form.addEventListener('input', function() {
                const alertDiv = document.getElementById('form-error-summary');
                if (alertDiv) {
                    // Check if there are still errors
                    setTimeout(() => {
                        const remainingErrors = form.querySelectorAll('.is-invalid').length;
                        if (remainingErrors === 0) {
                            alertDiv.remove();
                        }
                    }, 500);
                }
            });
        });

        // Toggle Alamat Function
        function toggleAlamat() {
            const checkbox = document.getElementById('warga_luar_desa');
            const container = document.getElementById('alamat-container');
            const label = document.getElementById('alamat-label');
            const textarea = container.querySelector('textarea');
            const feedback = document.getElementById('alamat-feedback');
            const help = document.getElementById('alamat-help');
            
            // Add fade effect
            container.classList.add('fade-out');
            
            setTimeout(() => {
                if (checkbox.checked) {
                    // Switch to Alamat Luar Desa
                    label.innerHTML = '<i class="fas fa-map-marker-alt me-1"></i>Alamat Luar Desa <span class="text-danger" style="font-size:0.9em;">*</span>';
                    textarea.placeholder = 'Masukkan alamat lengkap di luar Desa Linggar';
                    textarea.name = 'alamat_luar_desa';
                    textarea.setAttribute('id', 'alamat_luar_desa');
                    feedback.textContent = 'Alamat luar desa wajib diisi';
                    help.textContent = 'Alamat lengkap domisili di luar Desa Linggar';
                } else {
                    // Switch back to Alamat Domisili
                    label.innerHTML = '<i class="fas fa-map-marker-alt me-1"></i>Alamat Domisili <span class="text-danger" style="font-size:0.9em;">*</span>';
                    textarea.placeholder = 'Masukkan alamat lengkap di Desa Linggar';
                    textarea.name = 'alamat_domisili';
                    textarea.setAttribute('id', 'alamat_domisili');
                    feedback.textContent = 'Alamat domisili wajib diisi';
                    help.textContent = 'Alamat lengkap domisili di Desa Linggar';
                }
                
                // Clear previous value and validation
                textarea.value = '';
                textarea.classList.remove('is-valid', 'is-invalid');
                
                container.classList.remove('fade-out');
                container.classList.add('fade-in');
                
                setTimeout(() => {
                    container.classList.remove('fade-in');
                }, 300);
            }, 150);
        }
        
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
        
        // Ripple effect for buttons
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

        // Initialize AOS
        AOS.init({
            duration: 800,
            easing: 'ease-in-out'
        });
        
        // Add ripple animation CSS
        const style = document.createElement('style');
        style.textContent = `
            .ripple {
                position: absolute;
                border-radius: 50%;
                background: rgba(255,255,255,0.3);
                transform: scale(0);
                animation: ripple 0.6s linear;
                pointer-events: none;
            }
            
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
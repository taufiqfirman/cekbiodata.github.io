<?php
// biodata.php
require_once 'config.php';

// Direktori untuk menyimpan berkas pendukung staging
define('UPLOAD_DIR', 'uploads/staging_docs/');
// Cek dan buat direktori jika belum ada (Opsional: Lakukan ini di server secara manual)
if (!is_dir(UPLOAD_DIR)) {
    // mkdir(UPLOAD_DIR, 0777, true); // Lebih baik dibuat manual di server untuk memastikan izin yang benar
}


$siswa_data = null;
$message = '';
$show_edit_form = false;
$latest_request = null; // 🚨 PENAMBAHAN: Variabel untuk status pengajuan terbaru


// --- LOGIKA UTAMA: PENCARIAN & KONFIRMASI ---

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Logika Pencarian Siswa
    if (isset($_POST['search_nisn'])) {
        $nisn = $_POST['nisn'] ?? '';
        $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
        
        if (empty($nisn) || empty($tanggal_lahir)) {
            $message = "<div class='message-box error'>NISN dan Tanggal Lahir wajib diisi.</div>";
        } else {
            // Menggunakan Prepared Statement
            $search_sql = "SELECT * FROM " . SISWA_TABLE . " WHERE nisn = ? AND tanggal_lahir = ?";
            $stmt = $conn->prepare($search_sql);
            $stmt->bind_param("ss", $nisn, $tanggal_lahir);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $siswa_data = $result->fetch_assoc();
            } else {
                $message = "<div class='message-box error'>Data siswa tidak ditemukan atau kombinasi NISN/Tanggal Lahir salah.</div>";
            }
            $stmt->close();
        }
    }
    
    // >>> LOGIKA KONFIRMASI DATA BENAR <<<
    if (isset($_POST['confirm_data']) && isset($_POST['siswa_id'])) {
        $siswa_id = $_POST['siswa_id'];
        
        // 🚨 REVISI FINAL: Query lengkap dengan 'data_terkonfirmasi' dan 'tanggal_konfirmasi'
        $update_sql = "UPDATE " . SISWA_TABLE . " SET data_terkonfirmasi = 'Ya', tanggal_konfirmasi = NOW() WHERE id = ?";
        
        $stmt_update = $conn->prepare($update_sql);
        
        if ($stmt_update) {
            $stmt_update->bind_param("i", $siswa_id);
            if ($stmt_update->execute()) {
                $message = "<div class='message-box success'>Konfirmasi data berhasil! Data Anda sekarang berstatus **Terkonfirmasi Benar**. Terima kasih.</div>";
                
                // Fetch ulang data agar status terkonfirmasi muncul
                $fetch_sql = "SELECT * FROM " . SISWA_TABLE . " WHERE id = ?";
                $stmt_fetch = $conn->prepare($fetch_sql);
                $stmt_fetch->bind_param("i", $siswa_id);
                $stmt_fetch->execute();
                $siswa_data = $stmt_fetch->get_result()->fetch_assoc();
                $stmt_fetch->close();
                
            } else {
                 $message = "<div class='message-box error'>Gagal mengeksekusi konfirmasi data: " . $stmt_update->error . "</div>";
            }
            $stmt_update->close();
        } else {
            // Pesan debugging untuk kasus kolom tidak ditemukan
            $mysql_error = $conn->error;
            $message = "<div class='message-box error'>Gagal menyiapkan query konfirmasi! Error MySQL: **" . htmlspecialchars($mysql_error) . "**<br>
                        **TINDAKAN:** Cek ejaan kolom di database. Kolom yang dicari: **`data_terkonfirmasi`** dan **`tanggal_konfirmasi`**.</div>";
        }
    }
}


// 🚨 LOGIKA FETCH DATA PENGAJUAN TERBARU (DI TAMBAHKAN DI SINI)
if (isset($siswa_data['nisn'])) {
    $nisn_siswa = $siswa_data['nisn'];
    
    $fetch_request_sql = "SELECT status, admin_notes, tanggal_pengajuan, tanggal_proses 
                          FROM " . EDIT_REQUEST_TABLE . " 
                          WHERE nisn = ? 
                          ORDER BY tanggal_pengajuan DESC 
                          LIMIT 1";
    
    $stmt_request = $conn->prepare($fetch_request_sql);
    if ($stmt_request) {
        $stmt_request->bind_param("s", $nisn_siswa);
        $stmt_request->execute();
        $result_request = $stmt_request->get_result();
        
        if ($result_request->num_rows > 0) {
            $latest_request = $result_request->fetch_assoc();
        }
        $stmt_request->close();
    }
}


// Panggil fungsi header
if (function_exists('generate_header')) {
    generate_header("Cek dan Koreksi Biodata Siswa"); 
}

?>

<div class="content-container">
    <?php 
    // Baris ini memanggil fungsi yang sudah diperbaiki di config.php
    display_status_message(); 
    ?>
    <div class="section-card search-card">
        <h2><i class="fas fa-user-check"></i> Cek Biodata Siswa</h2>
        <p>Masukkan NISN dan Tanggal Lahir Anda untuk melihat data yang tersimpan.</p>
        
        <?php 
            // Tampilkan pesan dari halaman ini
            echo $message; 
            // Tampilkan pesan status dari halaman lain (misal dari koreksi_data.php setelah sukses)
            if (function_exists('display_status_message')) {
                display_status_message(); 
            }
        ?>

        <?php if (!$siswa_data && !isset($_POST['submit_correction']) && !isset($_POST['confirm_data'])): // Form Pencarian ?>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="search-form">
                <div class="form-group">
                    <label for="nisn">NISN:</label>
                    <input type="text" id="nisn" name="nisn" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="tanggal_lahir">Tanggal Lahir:</label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control" required>
                </div>
                <button type="submit" name="search_nisn" class="button primary">Cari Data</button>
            </form>
        <?php endif; ?>
    </div>
    
    <?php if ($siswa_data): // Tampilan Biodata dan Tombol Edit 
    
        // 🛠️ DEFINISI ARRAY OPSI (Dipertahankan sama) 🛠️
        $agama_options = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'];
        $transport_options = ['Jalan Kaki', 'Sepeda', 'Sepeda Motor', 'Angkutan Umum', 'Ojek'];
        $pendidikan_options = ['SD', 'SMP', 'SMA/Sederajat', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3', 'Tidak Sekolah'];
        $pekerjaan_options = ['Petani', 'PNS/TNI/POLRI', 'Karyawan Swasta', 'Pedagang Kecil', 'Pedagang Besar', 'Wiraswasta', 'Wrausaha', 'Buru', 'Pensiunan', 'Karyawan BUMN', 'Tidak Bekerja', 'Sudah Meninggal'];
        $penghasilan_options = ['Kurang dari Rp. 500.000', 'Rp. 500.000 - Rp. 999.999', 'Rp. 1.000.000 - 1.999.999', 'Rp. 2.000.000 - Rp. 4.999.999', 'Rp. 5.000.000 - Rp. 20.000.000', 'Lebih dari Rp. 20.000.000', 'Tidak Berpenghasilan'];
        $alasan_options = ['Siswa Miskin/Rentan Miskin','Yatim/Panti Asuha/Panti Yatim','Pemegang PKH/KPS/KKS'];
        $kelas_options = ['X DPIB 1', 'X DPIB 2', 'X TKR 1', 'X TKR 2', 'X TKR 3', 'X TSM 1', 'X TSM 2', 'X TSM 3', 'X TAV 1', 'X TAV 2', 'X TAV 3', 'X RPL 1', 'X RPL 2', 'X RPL 3'];
        $jenis_kelamin_options = ['Laki-laki', 'Perempuan'];
    
        $status_konfirmasi = $siswa_data['data_terkonfirmasi'] ?? 'Tidak';
    ?>
        <div class="section-card biodata-card">
            <h3><i class="fas fa-id-card"></i> Biodata Siswa Ditemukan</h3>
            <p>Data berikut adalah data yang tersimpan di sistem. Periksa dengan teliti!</p>
            
            <?php if ($latest_request): ?>
            <div class="message-box correction-status status-<?php echo strtolower($latest_request['status']); ?>" style="margin-bottom: 20px;">
                <h4><i class="fas fa-info-circle"></i> Status Pengajuan Koreksi Data Terbaru: **<?php echo htmlspecialchars($latest_request['status']); ?>**</h4>
                <p>Diajukan: <?php echo date('d/m/Y H:i', strtotime($latest_request['tanggal_pengajuan'])); ?></p>
                
                <?php if (in_array($latest_request['status'], ['Approved', 'Rejected'])): ?>
                    <p>Diproses: <?php echo date('d/m/Y H:i', strtotime($latest_request['tanggal_proses'] ?? '-')); ?></p>
                    <p>Catatan Admin: **<?php echo nl2br(htmlspecialchars($latest_request['admin_notes'] ?? 'Tidak ada catatan.')); ?>**</p>
                    
                    <?php if ($latest_request['status'] == 'Approved'): ?>
                        <p>Data Anda telah berhasil diperbarui di sistem. Silakan cek data di bawah.</p>
                    <?php else: ?>
                        <p>Pengajuan Anda ditolak. Silakan ajukan koreksi baru dengan data/berkas yang lebih akurat.</p>
                    <?php endif; ?>
                    
                <?php else: // Status Pending ?>
                    <p>Permintaan Anda sedang dalam proses peninjauan oleh Admin. Mohon bersabar.</p>
                    <p>Anda tidak dapat mengajukan koreksi baru saat status masih **Pending**.</p>
                <?php endif; ?>

            </div>
            <?php endif; ?>
            <div class="summary-box" style="margin-bottom: 20px; background-color: #f0f8ff;">
                <strong>Status Konfirmasi Data:</strong> 
                <?php if ($status_konfirmasi === 'Ya'): ?>
                    <span class="status-badge status-approved" style="background-color: var(--success-color, #2ecc71);"><i class="fas fa-check-circle"></i> **SUDAH TERKONFIRMASI**</span>
                <?php else: ?>
                    <span class="status-badge status-pending" style="background-color: var(--warning-color, #f39c12);"><i class="fas fa-exclamation-triangle"></i> **BELUM TERKONFIRMASI**</span>
                <?php endif; ?>
            </div>
            
            <?php // TAMPILAN DATA SISWA (Dipertahankan sama) ?>
            <div class="data-group-container">
                <h4><i class="fas fa-user"></i> Data Pribadi Siswa</h4>
                <div class="data-grid">
                    <div class="data-item"><span class="label">NISN</span><span class="value"><?php echo htmlspecialchars($siswa_data['nisn']); ?></span></div>
                    <div class="data-item"><span class="label">Nama Lengkap</span><span class="value"><?php echo htmlspecialchars($siswa_data['nama_lengkap']); ?></span></div>
                    <div class="data-item"><span class="label">Kelas</span><span class="value"><?php echo htmlspecialchars($siswa_data['kelas']); ?></span></div>
                    <div class="data-item"><span class="label">Jenis Kelamin</span><span class="value"><?php echo htmlspecialchars($siswa_data['jenis_kelamin']); ?></span></div>
                    <div class="data-item"><span class="label">NIK</span><span class="value"><?php echo htmlspecialchars($siswa_data['nik']); ?></span></div>
                    <div class="data-item"><span class="label">Nomor KK</span><span class="value"><?php echo htmlspecialchars($siswa_data['nomor_kk']); ?></span></div>
                    <div class="data-item"><span class="label">Tempat/Tgl Lahir</span><span class="value"><?php echo htmlspecialchars($siswa_data['tempat_lahir'] . ', ' . $siswa_data['tanggal_lahir']); ?></span></div>
                    <div class="data-item"><span class="label">Agama</span><span class="value"><?php echo htmlspecialchars($siswa_data['agama']); ?></span></div>
                    <div class="data-item"><span class="label">Asal Sekolah</span><span class="value"><?php echo htmlspecialchars($siswa_data['asal_sekolah']); ?></span></div>
                    <div class="data-item"><span class="label">Transportasi</span><span class="value"><?php echo htmlspecialchars($siswa_data['alat_transportasi']); ?></span></div>
                    <div class="data-item"><span class="label">Penerima KIP</span><span class="value"><?php echo htmlspecialchars($siswa_data['penerima_kip']); ?></span></div>
                    <div class="data-item"><span class="label">Nomor KIP</span><span class="value"><?php echo htmlspecialchars($siswa_data['no_kip']); ?></span></div>
                    <div class="data-item"><span class="label">Layak PIP</span><span class="value"><?php echo htmlspecialchars($siswa_data['layak_pip']); ?></span></div>
                    <div class="data-item"><span class="label">Alasan Layak PIP</span><span class="value"><?php echo htmlspecialchars($siswa_data['alasan_layak']); ?></span></div>
                    
                </div>
            </div>

            <div class="data-group-container">
                <h4><i class="fas fa-home"></i> Data Alamat</h4>
                <div class="data-grid">
                    <div class="data-item full-row"><span class="label">Alamat Jalan</span><span class="value"><?php echo htmlspecialchars($siswa_data['alamat_jalan']); ?></span></div>
                    <div class="data-item"><span class="label">RT/RW</span><span class="value"><?php echo htmlspecialchars($siswa_data['rt'] . '/' . $siswa_data['rw']); ?></span></div>
                    <div class="data-item"><span class="label">Desa</span><span class="value"><?php echo htmlspecialchars($siswa_data['desa']); ?></span></div>
                    <div class="data-item"><span class="label">Kecamatan</span><span class="value"><?php echo htmlspecialchars($siswa_data['kecamatan']); ?></span></div>
                </div>
            </div>

            <div class="data-group-container">
                <h4><i class="fas fa-users"></i> Data Ayah</h4>
                <div class="data-grid">
                    <div class="data-item"><span class="label">Nama Ayah</span><span class="value"><?php echo htmlspecialchars($siswa_data['nama_ayah']); ?></span></div>
                    <div class="data-item"><span class="label">NIK Ayah</span><span class="value"><?php echo htmlspecialchars($siswa_data['nik_ayah']); ?></span></div>
                    <div class="data-item"><span class="label">Tahun Lahir Ayah</span><span class="value"><?php echo htmlspecialchars($siswa_data['tahun_lahir_ayah']); ?></span></div>
                    <div class="data-item"><span class="label">Pendidikan Ayah</span><span class="value"><?php echo htmlspecialchars($siswa_data['pendidikan_ayah']); ?></span></div>
                    <div class="data-item"><span class="label">Pekerjaan Ayah</span><span class="value"><?php echo htmlspecialchars($siswa_data['pekerjaan_ayah']); ?></span></div>
                    <div class="data-item"><span class="label">Penghasilan Ayah</span><span class="value"><?php echo htmlspecialchars($siswa_data['penghasilan_ayah']); ?></span></div>
                </div>
            </div>
            
            <div class="data-group-container">
                <h4><i class="fas fa-users"></i> Data Ibu</h4>
                <div class="data-grid">
                    <div class="data-item"><span class="label">Nama Ibu</span><span class="value"><?php echo htmlspecialchars($siswa_data['nama_ibu']); ?></span></div>
                    <div class="data-item"><span class="label">NIK Ibu</span><span class="value"><?php echo htmlspecialchars($siswa_data['nik_ibu']); ?></span></div>
                    <div class="data-item"><span class="label">Tahun Lahir Ibu</span><span class="value"><?php echo htmlspecialchars($siswa_data['tahun_lahir_ibu']); ?></span></div>
                    <div class="data-item"><span class="label">Pendidikan Ibu</span><span class="value"><?php echo htmlspecialchars($siswa_data['pendidikan_ibu']); ?></span></div>
                    <div class="data-item"><span class="label">Pekerjaan Ibu</span><span class="value"><?php echo htmlspecialchars($siswa_data['pekerjaan_ibu']); ?></span></div>
                    <div class="data-item"><span class="label">Penghasilan Ibu</span><span class="value"><?php echo htmlspecialchars($siswa_data['penghasilan_ibu']); ?></span></div>
                </div>
            </div>

            <div style="margin-top: 30px; text-align: left; display: flex; gap: 15px; flex-wrap: wrap;">
                
                <?php 
                // Cek apakah ada request Pending 
                $has_pending_request = $latest_request && $latest_request['status'] === 'Pending';
                if ($has_pending_request): ?>
                    <button class="button disabled"><i class="fas fa-edit"></i> Ajukan Koreksi (Pending)</button>
                <?php else: ?>
                    <a href="koreksi_data.php?nisn=<?php echo htmlspecialchars($siswa_data['nisn']); ?>" class="button info"><i class="fas fa-pencil-alt"></i> Ajukan Koreksi Data</a>
                <?php endif; ?>

                <?php if ($status_konfirmasi !== 'Ya'): ?>
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" onsubmit="return confirm('Anda yakin data di atas sudah BENAR dan ingin mengkonfirmasinya? Konfirmasi ini tidak dapat dibatalkan.');">
                        <input type="hidden" name="siswa_id" value="<?php echo $siswa_data['id']; ?>">
                        <input type="hidden" name="confirm_data" value="1">
                        <button type="submit" class="button success" style="background-color: var(--success-color, #2ecc71);"><i class="fas fa-check-double"></i> Data Sudah Benar, Konfirmasi!</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

    <?php endif; 
// 🚨 PERBAIKAN ERROR: Penutup yang benar untuk if ($siswa_data): ?> 

</div> <style>
    .status-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 5px;
        font-weight: bold;
        color: white;
        text-transform: uppercase;
        font-size: 0.9em;
    }
    .status-approved { background-color: var(--success-color, #2ecc71); }
    .status-pending { background-color: var(--warning-color, #f39c12); }
    
    /* 🚨 CSS BARU UNTUK NOTIFIKASI KOREKSI */
    .message-box.correction-status {
        padding: 15px;
        border-radius: 8px;
        border-left: 5px solid;
    }
    .correction-status h4 {
        margin-top: 0;
        margin-bottom: 8px;
        font-size: 1.1em;
        font-weight: bold;
    }
    .correction-status p {
        margin-bottom: 5px;
        line-height: 1.4;
        font-size: 0.95em;
    }

    /* Gaya berdasarkan Status Koreksi */
    /* 🚨 PERUBAHAN DI SINI: Status Pending diubah menjadi warna Merah/Peringatan Keras */
    .status-pending { 
        background-color: #f8d7da; /* Latar belakang merah muda */
        color: #721c24; /* Teks merah gelap */
        border-left-color: #dc3545; /* Garis merah tegas */
    }
    
    /* Status Approved dan Rejected dibiarkan sama */
    .status-approved { 
        background-color: #d4edda; 
        color: #155724; 
        border-left-color: #28a745; 
    }
    .status-rejected { 
        background-color: #f8d7da; /* Jika Anda ingin Rejected berbeda, gunakan warna lain */
        color: #721c24; 
        border-left-color: #dc3545; 
    }
    
    /* Catatan: Di revisi sebelumnya, Pending dan Rejected menggunakan warna yang sama. */
    /* Jika Anda ingin status Rejected tetap merah, Anda bisa membiarkannya seperti di atas. */
    /* Jika Anda ingin Rejected menggunakan warna yang lebih kalem (misal orange), atur seperti ini: */
    /*
    .status-rejected { 
        background-color: #fff3cd; 
        color: #856404; 
        border-left-color: #ffc107; 
    }
    */
    
    .button.disabled {
        opacity: 0.7;
        cursor: not-allowed;
        background-color: #95a5a6;
    }
</style>

<script>
    // Script JavaScript yang terkait dengan form koreksi (toggleAlasanLayak, toggleNoKip)
    // Dihapus karena form koreksi sudah pindah ke koreksi_data.php
</script>

<?php
if (function_exists('generate_footer')) {
    generate_footer(); 
}
?>
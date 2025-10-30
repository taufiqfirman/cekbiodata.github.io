<?php
// admin_edit.php
// Halaman untuk mengubah data siswa berdasarkan ID.

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';
// Pastikan admin sudah login
check_admin_login(); 

global $conn;

$message = '';
$is_success = false;
$siswa_id = $_GET['id'] ?? null; // Ambil ID siswa dari URL

// Jika ID tidak ada, redirect ke daftar
if (!$siswa_id) {
    header("Location: admin_dasboard.php");
    exit();
}

// --- Kolom wajib diperbarui, menggunakan 'nomor_KK', 'alat_transportasi', dll. ---
$required_fields = ['nisn', 'nama_lengkap', 'kelas', 'jenis_kelamin', 'nik', 'nomor_KK','tempat_lahir',
'tanggal_lahir', 'agama', 'alamat_jalan', 'rt', 'rw', 'desa', 'kecamatan', 'alat_transportasi',
'penerima_kip', 'no_kip', 'layak_pip', 'alasan_layak', 'asal_sekolah', 
'nama_ayah', 'nik_ayah', 'tahun_lahir_ayah', 'pendidikan_ayah', 'pekerjaan_ayah', 'penghasilan_ayah', 
'nama_ibu', 'nik_ibu', 'tahun_lahir_ibu', 'pendidikan_ibu', 'pekerjaan_ibu', 'penghasilan_ibu' ];

// --- FUNGSI MENGAMBIL DATA AWAL (LOAD) ---
$get_sql = "SELECT * FROM " . SISWA_TABLE . " WHERE id = '{$conn->real_escape_string($siswa_id)}'";
$result = $conn->query($get_sql);

if ($result && $result->num_rows === 1) {
    $data = $result->fetch_assoc();
} else {
    // Data tidak ditemukan
    generate_header("Error Data Tidak Ditemukan");
    echo '<div class="admin-data-display"><h2 class="error"><i class="fas fa-exclamation-triangle"></i> Data Siswa Tidak Ditemukan</h2><p>ID siswa yang diminta tidak valid atau sudah dihapus.</p><a href="admin_dashboard.php" class="button" style="background-color: var(--primary-color);">Kembali ke Daftar</a></div>';
    generate_footer();
    exit();
}

// --- PROSES SUBMIT FORM (UPDATE) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $update_data = [];
    $is_valid = true;
    
    // Semua field yang mungkin di-update
    $all_fields = [
        'nisn', 'nama_lengkap', 'kelas', 'jenis_kelamin', 'nik', 'nomor_KK','tempat_lahir', 'tanggal_lahir', 'agama', 
        'alamat_jalan', 'rt', 'rw', 'desa', 'kecamatan', 'alat_transportasi', 'penerima_kip', 'no_kip', 'layak_pip', 'alasan_layak',
        'asal_sekolah', 'nama_ayah', 'nik_ayah', 'tahun_lahir_ayah', 'pendidikan_ayah', 'pekerjaan_ayah', 'penghasilan_ayah', 
        'nama_ibu', 'nik_ibu', 'tahun_lahir_ibu', 'pendidikan_ibu', 'pekerjaan_ibu', 'penghasilan_ibu' 
    ];

    // 1. Ambil dan Sanitasi Data POST
    foreach ($all_fields as $field) {
        $input_value = $_POST[$field] ?? '';
        $update_data[$field] = $conn->real_escape_string(trim($input_value));
        
        // Cek kolom wajib (Logika Kondisional PHP: Agar error tidak muncul jika field dinonaktifkan di JS)
        
        $is_alasan_required_now = (
            $field == 'alasan_layak' && 
            isset($update_data['layak_pip']) && 
            $update_data['layak_pip'] == 'Ya'
        );

        $is_no_kip_required_now = (
            $field == 'no_kip' && 
            isset($update_data['penerima_kip']) && 
            $update_data['penerima_kip'] == 'Ya'
        );
        
        // Logika baru: Penghasilan Ayah
        $is_penghasilan_ayah_required_now = (
            $field == 'penghasilan_ayah' && 
            isset($update_data['pekerjaan_ayah']) && 
            !in_array($update_data['pekerjaan_ayah'], ['Tidak Bekerja', 'Sudah Meninggal'])
        );

        // Logika baru: Penghasilan Ibu
        $is_penghasilan_ibu_required_now = (
            $field == 'penghasilan_ibu' && 
            isset($update_data['pekerjaan_ibu']) && 
            !in_array($update_data['pekerjaan_ibu'], ['Tidak Bekerja', 'Sudah Meninggal'])
        );


        if (in_array($field, $required_fields) && empty($update_data[$field])) {
            
            // Abaikan 'alasan_layak' jika Layak PIP bukan 'Ya'
            if ($field == 'alasan_layak' && !$is_alasan_required_now) {
                continue; 
            }
            // Abaikan 'no_kip' jika Penerima KIP bukan 'Ya'
             if ($field == 'no_kip' && !$is_no_kip_required_now) {
                continue; 
            }
            // Abaikan 'penghasilan_ayah' jika Pekerjaan Ayah adalah Tidak Bekerja/Meninggal
            if ($field == 'penghasilan_ayah' && !$is_penghasilan_ayah_required_now) {
                continue; 
            }
            // Abaikan 'penghasilan_ibu' jika Pekerjaan Ibu adalah Tidak Bekerja/Meninggal
            if ($field == 'penghasilan_ibu' && !$is_penghasilan_ibu_required_now) {
                continue; 
            }

            $is_valid = false;
            $message = "Error: Semua kolom wajib (*) harus diisi. Kolom '$field' kosong.";
            break;
        }
    }

    // 2. Validasi Khusus (Cek Duplikasi NISN dari SISWA LAIN)
    if ($is_valid) {
        $new_nisn = $update_data['nisn'];
        // Cek NISN yang sama, TETAPI ID-nya berbeda dari ID yang sedang diedit
        $check_nisn_sql = "SELECT nisn FROM " . SISWA_TABLE . " WHERE nisn = '{$new_nisn}' AND id != '{$siswa_id}'";
        $check_result = $conn->query($check_nisn_sql);

        if ($check_result && $check_result->num_rows > 0) {
            $is_valid = false;
            $message = "Error: NISN **{$new_nisn}** sudah terdaftar pada siswa lain. Gunakan NISN unik.";
        }
    }

    // 3. Update ke Database jika Valid
    if ($is_valid) {
        $set_parts = [];
        foreach ($update_data as $key => $value) {
             // Jika Layak PIP='Tidak', pastikan alasan_layak dikirim sebagai string kosong/NULL
            if ($key === 'alasan_layak' && $update_data['layak_pip'] !== 'Ya') {
                $value = ''; 
            }
            // Jika Penerima KIP='Tidak', pastikan no_kip dikirim sebagai string kosong/NULL
            if ($key === 'no_kip' && $update_data['penerima_kip'] !== 'Ya') {
                $value = ''; 
            }
            // Jika Pekerjaan Ayah/Ibu non-aktif, pastikan penghasilan diset 'Tidak Berpenghasilan'
            if ($key === 'penghasilan_ayah' && in_array($update_data['pekerjaan_ayah'], ['Tidak Bekerja', 'Sudah Meninggal'])) {
                $value = 'Tidak Berpenghasilan';
            }
            if ($key === 'penghasilan_ibu' && in_array($update_data['pekerjaan_ibu'], ['Tidak Bekerja', 'Sudah Meninggal'])) {
                $value = 'Tidak Berpenghasilan';
            }
            
            $set_parts[] = "`{$key}` = '{$value}'";
        }
        $set_string = implode(", ", $set_parts);

        $update_sql = "UPDATE " . SISWA_TABLE . " SET $set_string WHERE id = '{$siswa_id}'";
        
        if ($conn->query($update_sql) === TRUE) {
            $is_success = true;
            $message = "Sukses! Data siswa **{$update_data['nama_lengkap']}** (ID: {$siswa_id}) telah berhasil diperbarui.";
            
            // Setelah update, muat ulang data dari database untuk ditampilkan di form
            $get_sql = "SELECT * FROM " . SISWA_TABLE . " WHERE id = '{$siswa_id}'";
            $result = $conn->query($get_sql);
            $data = $result->fetch_assoc();

        } else {
            $message = "Error saat memperbarui data: " . $conn->error;
        }
    }
    // Jika tidak valid, data form $data akan tetap berisi data POST yang gagal
    if (!$is_success && !$is_valid) {
        $data = array_merge($data, $update_data);
    }
}

// --- TENTUKAN STATUS KONDISIONAL AWAL UNTUK LAYAK PIP ---
$is_layak_pip_ya = ($data['layak_pip'] ?? 'Tidak') === 'Ya';
$alasan_layak_disabled = $is_layak_pip_ya ? '' : 'disabled';
$alasan_layak_required = $is_layak_pip_ya ? 'required' : '';

// --- TENTUKAN STATUS KONDISIONAL AWAL UNTUK PENERIMA KIP ---
$is_penerima_kip_ya = ($data['penerima_kip'] ?? 'Tidak') === 'Ya';
$no_kip_disabled = $is_penerima_kip_ya ? '' : 'disabled';
$no_kip_required = $is_penerima_kip_ya ? 'required' : '';

// --- TENTUKAN STATUS KONDISIONAL AWAL UNTUK PENGHASILAN AYAH (BARU) ---
$ayah_job = $data['pekerjaan_ayah'] ?? '';
$is_ayah_job_inactive = in_array($ayah_job, ['Tidak Bekerja', 'Sudah Meninggal']);
$penghasilan_ayah_disabled = $is_ayah_job_inactive ? 'disabled' : '';

// --- TENTUKAN STATUS KONDISIONAL AWAL UNTUK PENGHASILAN IBU (BARU) ---
$ibu_job = $data['pekerjaan_ibu'] ?? '';
$is_ibu_job_inactive = in_array($ibu_job, ['Tidak Bekerja', 'Sudah Meninggal']);
$penghasilan_ibu_disabled = $is_ibu_job_inactive ? 'disabled' : '';


// Panggil header dengan judul
generate_header("Edit Data Siswa: " . htmlspecialchars($data['nama_lengkap'] ?? ''));
?>

<div class="admin-data-display">
    <h2><i class="fas fa-edit"></i> Edit Data Siswa</h2>
    <p>Perbarui informasi untuk siswa: <strong><?php echo htmlspecialchars($data['nama_lengkap'] ?? 'N/A'); ?></strong> (ID: <?php echo htmlspecialchars($siswa_id); ?>)</p>

    <?php if ($message): ?>
    <div class="message-box <?php echo $is_success ? 'success' : 'error'; ?>">
        <?php echo $message; ?>
    </div>
    <?php endif; ?>

    <form action="admin_edit.php?id=<?php echo htmlspecialchars($siswa_id); ?>" method="POST">
        <h3>Data Siswa</h3>
        <hr style="margin-bottom: 20px;">
    <div class="form-grid">
        <div class="form-group">
            <label for="nisn">NISN *</label>
            <input type="text" id="nisn" name="nisn" value="<?php echo htmlspecialchars($data['nisn'] ?? ''); ?>" required placeholder="Masukkan NISN unik (10 digit)" maxlength="10">
        </div>

        <div class="form-group">
            <label for="nama_lengkap">Nama Lengkap *</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($data['nama_lengkap'] ?? ''); ?>" required placeholder="Nama lengkap siswa">
        </div>
        
        <div class="form-group">
            <label for="kelas">Kelas *</label>
            <select id="kelas" name="kelas" required>
                <option value="">Pilih Kelas</option>
                <?php 
                    $kelas_options = ['X DPIB 1', 'X DPIB 2', 'X TKR 1', 'X TKR 2', 'X TKR 3', 'X TSM 1', 'X TSM 2', 'X TSM 3', 
                    'X TAV 1', 'X TAV 2', 'X TAV 3', 'X RPL 1', 'X RPL 2', 'X RPL 3',];
                    $current_kelas = $data['kelas'] ?? '';
                    foreach ($kelas_options as $opt) {
                        $selected = ($current_kelas === $opt) ? 'selected' : '';
                        echo "<option value=\"$opt\" $selected>$opt</option>";
                    }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="jenis_kelamin">Jenis Kelamin *</label>
            <select id="jenis_kelamin" name="jenis_kelamin" required>
                <option value="">Pilih Jenis Kelamin</option>
                <?php
                    $jk_options = ['Laki-laki', 'Perempuan'];
                    $current_jk = $data['jenis_kelamin'] ?? '';
                    foreach ($jk_options as $opt) {
                        $selected = ($current_jk === $opt) ? 'selected' : '';
                        echo "<option value=\"$opt\" $selected>$opt</option>";
                    }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="nik">NIK *</label>
            <input type="text" id="nik" name="nik" value="<?php echo htmlspecialchars($data['nik'] ?? ''); ?>" required placeholder="Contoh : NIK siswa">
        </div>

        <div class="form-group">
            <label for="nomor_KK">Nomor KK *</label>
            <input type="text" id="nomor_KK" name="nomor_KK" value="<?php echo htmlspecialchars($data['nomor_KK'] ?? ''); ?>" required placeholder="Contoh : Nomor KK siswa">
        </div>

        <div style="display: flex; gap: 20px;">
            <div class="form-group" style="flex: 1;">
                <label for="tempat_lahir">Tempat Lahir *</label>
                <input type="text" id="tempat_lahir" name="tempat_lahir" value="<?php echo htmlspecialchars($data['tempat_lahir'] ?? ''); ?>" required placeholder="Contoh: Bandung">
            </div>
            <div class="form-group" style="flex: 1;">
                <label for="tanggal_lahir">Tanggal Lahir *</label>
                <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?php echo htmlspecialchars($data['tanggal_lahir'] ?? ''); ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label for="agama">Agama *</label>
            <select id="agama" name="agama" required>
                <option value="">Pilih Agama</option>
                <?php
                    $agama_options = ['Islam', 'Kristen', 'Hindu', 'Budha', 'Konghucu' ];
                    $current_agama = $data['agama'] ?? '';
                    foreach ($agama_options as $opt) {
                        $selected = ($current_agama === $opt) ? 'selected' : '';
                        echo "<option value=\"$opt\" $selected>$opt</option>";
                    }
                ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="alamat_jalan">Alamat Jalan *</label>
            <textarea id="alamat_jalan" name="alamat_jalan" required placeholder="Contoh : Alamat Jalan/kampung"><?php echo htmlspecialchars($data['alamat_jalan'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
            <label for="rt">RT *</label>
            <input type="text" id="rt" name="rt" value="<?php echo htmlspecialchars($data['rt'] ?? ''); ?>" required placeholder="Contoh : 01">
        </div>

       
        <div class="form-group">
            <label for="rw">RW *</label>
            <input type="text" id="rw" name="rw" value="<?php echo htmlspecialchars($data['rw'] ?? ''); ?>" required placeholder="Contoh : 01">
        </div>

        <div class="form-group">
            <label for="desa">Desa *</label>
            <input type="text" id="desa" name="desa" value="<?php echo htmlspecialchars($data['desa'] ?? ''); ?>" required placeholder="Contoh : Manggahang">
        </div>

        <div class="form-group">
            <label for="kecamatan">Kecamatan *</label>
            <input type="text" id="kecamatan" name="kecamatan" value="<?php echo htmlspecialchars($data['kecamatan'] ?? ''); ?>" required placeholder="Contoh : Baleendah">
        </div>

        <div class="form-group">
            <label for="alat_transportasi">Alat Transportasi *</label>
            <select id="alat_transportasi" name="alat_transportasi" required>
                <option value="">Pilih Alat Transportasi</option>
                <?php
                    $transport_options = ['Jalan Kaki', 'Sepeda', 'Sepeda Motor', 'Angkutan Umum', 'Ojek'];
                    $current_transport = $data['alat_transportasi'] ?? '';
                    foreach ($transport_options as $opt) {
                        $selected = ($current_transport === $opt) ? 'selected' : '';
                        echo "<option value=\"$opt\" $selected>$opt</option>";
                    }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="penerima_kip">Penerima KIP *</label>
            <select id="penerima_kip" name="penerima_kip" required>
                <option value="">Pilih Ya atau Tidak</option>
                <?php
                    $penerima_options = ['Ya', 'Tidak'];
                    $current_penerima = $data['penerima_kip'] ?? '';
                    foreach ($penerima_options as $opt) {
                        $selected = ($current_penerima === $opt) ? 'selected' : '';
                        echo "<option value=\"$opt\" $selected>$opt</option>";
                    }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="no_kip">Nomor KIP *</label>
            <input type="text" id="no_kip" name="no_kip" value="<?php echo htmlspecialchars($data['no_kip'] ?? ''); ?>" <?php echo $no_kip_disabled; ?> <?php echo $no_kip_required; ?> placeholder="Contoh: F4JBFP">
        </div>

        <div class="form-group">
            <label for="layak_pip">Layak PIP *</label>
            <select id="layak_pip" name="layak_pip" required>
                <option value="">Pilih Layak PIP</option>
                <?php
                    $pip_options = ['Ya', 'Tidak'];
                    $current_pip = $data['layak_pip'] ?? '';
                    foreach ($pip_options as $opt) {
                        $selected = ($current_pip === $opt) ? 'selected' : '';
                        echo "<option value=\"$opt\" $selected>$opt</option>";
                    }
                ?>
            </select>
        </div>

        

        <div class="form-group">
            <label for="alasan_layak">Alasan Layak PIP *</label>
            <select id="alasan_layak" name="alasan_layak" <?php echo $alasan_layak_disabled; ?> <?php echo $alasan_layak_required; ?>>
                <option value="">Pilih Alasan Layak PIP</option>
                <?php
                    $alasan_options = ['Siswa Miskin/Rentan Miskin','Yatim/Panti Asuha/Panti Yatim','Pemegang PKH/KPS/KKS'];
                    $current_alasan = $data['alasan_layak'] ?? '';
                    foreach ($alasan_options as $opt) {
                        $selected = ($current_alasan === $opt) ? 'selected' : '';
                        echo "<option value=\"$opt\" $selected>$opt</option>";
                    }
                ?>
            </select>
        </div>

       

        <div class="form-group">
            <label for="asal_sekolah">Asal Sekolah *</label>
            <input type="text" id="asal_sekolah" name="asal_sekolah" value="<?php echo htmlspecialchars($data['asal_sekolah'] ?? ''); ?>" required placeholder="Contoh: SMPN 1 Manggahang">
        </div>
    </div>
        
    <h3>Data Orang Tua</h3>
        <hr style="margin-bottom: 20px;">
    <div class="form-grid">
        <div class="form-group">
                <label for="nama_ayah">Nama Ayah Kandung(Tanpa Gelar) </label>
                <input type="text" id="nama_ayah" name="nama_ayah" value="<?php echo htmlspecialchars($data['nama_ayah'] ?? ''); ?>" required placeholder="Contoh: Abdul Manaf">
        </div>

        <div class="form-group">
                <label for="nik_ayah">NIK Ayah <span class="required-star">*</span></label>
                <input type="text" id="nik_ayah" name="nik_ayah" value="<?php echo htmlspecialchars($data['nik_ayah'] ?? ''); ?>" required placeholder="Contoh: 320432xxxxxxxxxx">
        </div>

        <div class="form-group">
                <label for="tahun_lahir_ayah">Tahun Lahir Ayah <span class="required-star">*</span></label>
                <input type="text" id="tahun_lahir_ayah" name="tahun_lahir_ayah" value="<?php echo htmlspecialchars($data['tahun_lahir_ayah'] ?? ''); ?>" required placeholder="Contoh: 1945">
        </div>

            <div class="form-group">
            <label for="pendidikan_ayah">Pendidikan Ayah *</label>
            <select id="pendidikan_ayah" name="pendidikan_ayah" required>
                <option value="">Pilih Pendidikan Ayah</option>
                <?php
                    $pendidikan_options = ['SD', 'SMP', 'SMA/Sederajat', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3', 'Tidak Sekolah'];
                    $current_pendidikan_ayah = $data['pendidikan_ayah'] ?? '';
                    foreach ($pendidikan_options as $opt) {
                        $selected = ($current_pendidikan_ayah === $opt) ? 'selected' : '';
                        echo "<option value=\"$opt\" $selected>$opt</option>";
                    }
                ?>
            </select>
            </div>

            <div class="form-group">
                <label for="pekerjaan_ayah">Pekerjaan Ayah *</label>
                <select id="pekerjaan_ayah" name="pekerjaan_ayah" required>
                    <option value="">Pilih Pekerjaan Ayah</option>
                    <?php
                        $pekerjaan_options = ['Petani', 'PNS/TNI/POLRI', 'Karyawan Swasta', 'Pedagang Kecil', 'Pedagang Besar', 
                        'Wiraswasta', 'Wrausaha', 'Buru', 'Pensiunan', 'Karyawan BUMN', 'Tidak Bekerja', 'Sudah Meninggal'];
                        $current_pekerjaan_ayah = $data['pekerjaan_ayah'] ?? '';
                        foreach ($pekerjaan_options as $opt) {
                        $selected = ($current_pekerjaan_ayah === $opt) ? 'selected' : '';
                        echo "<option value=\"$opt\" $selected>$opt</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="penghasilan_ayah">Penghasilan Ayah *</label>
                <select id="penghasilan_ayah" name="penghasilan_ayah" required <?php echo $penghasilan_ayah_disabled; ?>>
                    <option value="">Pilih Penghasilan Ayah</option>
                    <?php
                        $penghasilan_options = ['Kurang dari Rp. 500.000', 'Rp. 500.000 - Rp. 999.999', 'Rp. 1.000.000 - 1.999.999', 
                        'Rp. 2.000.000 - Rp. 4.999.999', 'Rp. 5.000.000 - Rp. 20.000.000', 'Lebih dari Rp. 20.000.000', 'Tidak Berpenghasilan'];
                        $current_penghasilan_ayah = $data['penghasilan_ayah'] ?? '';
                        foreach ($penghasilan_options as $opt) {
                            $selected = ($current_penghasilan_ayah === $opt) ? 'selected' : '';
                            echo "<option value=\"$opt\" $selected>$opt</option>";
                        }
                    ?>
                </select>
            </div>

            
        <div class="form-group">
                <label for="nama_ibu">Nama Ibu Kandung(Tanpa Gelar) </label>
                <input type="text" id="nama_ibu" name="nama_ibu" value="<?php echo htmlspecialchars($data['nama_ibu'] ?? ''); ?>" required placeholder="Contoh: Aminah">
        </div>

        <div class="form-group">
                <label for="nik_ibu">NIK Ibu <span class="required-star">*</span></label>
                <input type="text" id="nik_ibu" name="nik_ibu" value="<?php echo htmlspecialchars($data['nik_ibu'] ?? ''); ?>" required placeholder="Contoh: 320432xxxxxxxxxx">
        </div>

        <div class="form-group">
                <label for="tahun_lahir_ibu">Tahun Lahir Ibu <span class="required-star">*</span></label>
                <input type="text" id="tahun_lahir_ibu" name="tahun_lahir_ibu" value="<?php echo htmlspecialchars($data['tahun_lahir_ibu'] ?? ''); ?>" required placeholder="Contoh: 1945">
        </div>

            <div class="form-group">
            <label for="pendidikan_ibu">Pendidikan Ibu *</label>
            <select id="pendidikan_ibu" name="pendidikan_ibu" required>
                <option value="">Pilih Pendidikan Ibu</option>
                <?php
                    $pendidikan_options = ['SD', 'SMP', 'SMA/Sederajat', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3', 'Tidak Sekolah'];
                    $current_pendidikan_ibu = $data['pendidikan_ibu'] ?? '';
                    foreach ($pendidikan_options as $opt) {
                        $selected = ($current_pendidikan_ibu === $opt) ? 'selected' : '';
                        echo "<option value=\"$opt\" $selected>$opt</option>";
                    }
                ?>
            </select>
            </div>

            <div class="form-group">
                <label for="pekerjaan_ibu">Pekerjaan Ibu *</label>
                <select id="pekerjaan_ibu" name="pekerjaan_ibu" required>
                    <option value="">Pilih Pekerjaan Ibu</option>
                    <?php
                        $pekerjaan_options = ['Petani', 'PNS/TNI/POLRI', 'Karyawan Swasta', 'Pedagang Kecil', 'Pedagang Besar', 
                        'Wiraswasta', 'Wrausaha', 'Buru', 'Pensiunan', 'Karyawan BUMN', 'Tidak Bekerja', 'Sudah Meninggal'];
                        $current_pekerjaan_ibu = $data['pekerjaan_ibu'] ?? '';
                        foreach ($pekerjaan_options as $opt) {
                        $selected = ($current_pekerjaan_ibu === $opt) ? 'selected' : '';
                        echo "<option value=\"$opt\" $selected>$opt</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="penghasilan_ibu">Penghasilan Ibu *</label>
                <select id="penghasilan_ibu" name="penghasilan_ibu" required <?php echo $penghasilan_ibu_disabled; ?>>
                    <option value="">Pilih Penghasilan Ibu</option>
                    <?php
                        $penghasilan_options = ['Kurang dari Rp. 500.000', 'Rp. 500.000 - Rp. 999.999', 'Rp. 1.000.000 - 1.999.999', 
                        'Rp. 2.000.000 - Rp. 4.999.999', 'Rp. 5.000.000 - Rp. 20.000.000', 'Lebih dari Rp. 20.000.000', 'Tidak Berpenghasilan'];
                        $current_penghasilan_ibu = $data['penghasilan_ibu'] ?? '';
                        foreach ($penghasilan_options as $opt) { 
                            $selected = ($current_penghasilan_ibu === $opt) ? 'selected' : '';
                            echo "<option value=\"$opt\" $selected>$opt</option>";
                        }
                    ?>
                </select>
            </div>

            
    </div>


   
                <button type="submit" class="button" style="background-color: var(--primary-color);"><i class="fas fa-save"></i> Perbarui Data Siswa</button>
        <a href="admin_dashboard.php" class="button" style="background-color: #95a5a6; margin-left: 10px;">Batal / Kembali</a>
    </form>
    
</div>

<style>
    .message-box {
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 8px;
        border: 1px solid transparent;
        font-weight: bold;
    }
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr; /* Dua kolom */
        gap: 30px;
        margin-bottom: 30px;
    }
    .message-box.success {
        background-color: #d4edda;
        color: #155724;
        border-color: #c3e6cb;
    }
    .message-box.error {
        background-color: #f8d7da;
        color: #721c24;
        border-color: #f5c6cb;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // --- Logika Pekerjaan & Penghasilan Ayah (BARU) ---
    const pekerjaanAyahSelect = document.getElementById('pekerjaan_ayah');
    const penghasilanAyahSelect = document.getElementById('penghasilan_ayah');

    function togglePenghasilanAyah() {
        const job = pekerjaanAyahSelect.value;
        if (job === 'Tidak Bekerja' || job === 'Sudah Meninggal') {
            penghasilanAyahSelect.value = 'Tidak Berpenghasilan';
            penghasilanAyahSelect.disabled = true;
            penghasilanAyahSelect.style.backgroundColor = '#e9ecef'; // Warna abu-abu untuk disabled
        } else {
            penghasilanAyahSelect.disabled = false;
            penghasilanAyahSelect.style.backgroundColor = '#fff';
            // Jika nilai saat ini adalah 'Tidak Berpenghasilan', kosongkan agar user wajib memilih kembali
            if (penghasilanAyahSelect.value === 'Tidak Berpenghasilan') {
                penghasilanAyahSelect.value = '';
            }
        }
    }
    togglePenghasilanAyah();
    pekerjaanAyahSelect.addEventListener('change', togglePenghasilanAyah);

    // --- Logika Pekerjaan & Penghasilan Ibu (BARU) ---
    const pekerjaanIbuSelect = document.getElementById('pekerjaan_ibu');
    const penghasilanIbuSelect = document.getElementById('penghasilan_ibu');

    function togglePenghasilanIbu() {
        const job = pekerjaanIbuSelect.value;
        if (job === 'Tidak Bekerja' || job === 'Sudah Meninggal') {
            penghasilanIbuSelect.value = 'Tidak Berpenghasilan';
            penghasilanIbuSelect.disabled = true;
            penghasilanIbuSelect.style.backgroundColor = '#e9ecef'; // Warna abu-abu untuk disabled
        } else {
            penghasilanIbuSelect.disabled = false;
            penghasilanIbuSelect.style.backgroundColor = '#fff';
            // Jika nilai saat ini adalah 'Tidak Berpenghasilan', kosongkan agar user wajib memilih kembali
            if (penghasilanIbuSelect.value === 'Tidak Berpenghasilan') {
                penghasilanIbuSelect.value = '';
            }
        }
    }
    togglePenghasilanIbu();
    pekerjaanIbuSelect.addEventListener('change', togglePenghasilanIbu);
    
    // --- Logika Layak PIP (Existing) ---
    const layakPipSelect = document.getElementById('layak_pip');
    const alasanLayakSelect = document.getElementById('alasan_layak');
    
    function toggleAlasanLayak() {
        if (layakPipSelect.value === 'Ya') {
            alasanLayakSelect.disabled = false;
            alasanLayakSelect.required = true;
            alasanLayakSelect.style.backgroundColor = '#fff';
        } else {
            alasanLayakSelect.disabled = true;
            alasanLayakSelect.required = false;
            alasanLayakSelect.value = '';
            alasanLayakSelect.style.backgroundColor = '#e9ecef';
        }
    }
    toggleAlasanLayak();
    layakPipSelect.addEventListener('change', toggleAlasanLayak);

    // --- Logika Penerima KIP (Existing) ---
    const penerimaKipSelect = document.getElementById('penerima_kip');
    const noKipInput = document.getElementById('no_kip');
    
    function toggleNoKip() {
        if (penerimaKipSelect.value === 'Ya') {
            noKipInput.disabled = false;
            noKipInput.required = true;
            noKipInput.style.backgroundColor = '#fff';
        } else {
            noKipInput.disabled = true;
            noKipInput.required = false;
            noKipInput.value = '';
            noKipInput.style.backgroundColor = '#e9ecef';
        }
    }
    toggleNoKip();
    penerimaKipSelect.addEventListener('change', toggleNoKip);
});
</script>


<?php
// Panggil footer
generate_footer();
?>
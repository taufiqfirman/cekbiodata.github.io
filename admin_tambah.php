<?php
// admin_tambah.php
// Halaman untuk menambahkan data siswa baru secara manual.

// Tiga baris ini memaksa PHP menampilkan semua error untuk debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';
// Pastikan admin sudah login
check_admin_login(); 

// Akses variabel koneksi global
global $conn;

$message = ''; // Untuk pesan sukses/error
$is_success = false;

// Array untuk menyimpan data yang diisi pengguna jika terjadi error validasi
$data = []; 

// 🚨 REVISI PHP: Hapus kolom kondisional dari daftar Wajib (required_fields) 🚨
// Agar validasi server-side tidak gagal ketika kolom dikirim kosong (karena dikunci/dilewati)
$required_fields = ['nisn', 'nama_lengkap', 'kelas', 'jenis_kelamin', 'nik', 'nomor_kk','tempat_lahir', 'tanggal_lahir', 'agama', 'alamat_jalan', 'rt', 'rw', 'desa', 'kecamatan', 'alat_transportasi', 'layak_pip', 'penerima_kip', 'asal_sekolah', 
'nama_ayah', 'nik_ayah', 'tahun_lahir_ayah', 'pendidikan_ayah', 'pekerjaan_ayah', 
'nama_ibu', 'nik_ibu', 'tahun_lahir_ibu', 'pendidikan_ibu', 'pekerjaan_ibu' ];
// Kolom yang dihapus dari required: alasan_layak, no_kip, penghasilan_ayah, penghasilan_ibu.

// --- PROSES SUBMIT FORM ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Ambil dan Sanitasi Data
    $is_valid = true;
    
    // Asumsi kolom-kolom data siswa:
    $all_fields = [
        'nisn', 'nama_lengkap', 'kelas', 'jenis_kelamin', 'nik', 'nomor_kk','tempat_lahir', 'tanggal_lahir', 'agama', 'alamat_jalan', 'rt', 'rw', 'desa', 'kecamatan', 'alat_transportasi', 'layak_pip', 'alasan_layak', 'penerima_kip', 'no_kip', 'asal_sekolah', 
'nama_ayah', 'nik_ayah', 'tahun_lahir_ayah', 'pendidikan_ayah', 'pekerjaan_ayah', 'penghasilan_ayah', 
'nama_ibu', 'nik_ibu', 'tahun_lahir_ibu', 'pendidikan_ibu', 'pekerjaan_ibu', 'penghasilan_ibu'
    ];

    foreach ($all_fields as $field) {
        // Gunakan fungsi real_escape_string untuk mencegah SQL Injection
        $input_value = $_POST[$field] ?? '';
        $data[$field] = $conn->real_escape_string($input_value);

        // Cek kolom wajib (hanya yang ada di $required_fields)
        if (in_array($field, $required_fields) && empty($input_value)) {
            $message = "Error: Kolom wajib seperti NISN, Nama Lengkap, Kelas, atau data orang tua harus diisi.";
            $is_success = false;
            $is_valid = false;
            // Hentikan pengecekan jika ada yang kosong
            break; 
        }
    }

    // 2. Lakukan Pengecekan NISN (Harus unik)
    if ($is_valid) {
        // Menggunakan prepared statement untuk keamanan yang lebih baik
        $check_nisn_sql = "SELECT id FROM " . SISWA_TABLE . " WHERE nisn = ?";
        $stmt = $conn->prepare($check_nisn_sql);
        $stmt->bind_param("s", $data['nisn']);
        $stmt->execute();
        $check_result = $stmt->get_result();

        if ($check_result && $check_result->num_rows > 0) {
            $message = "Error: NISN '{$data['nisn']}' sudah terdaftar dalam sistem.";
            $is_success = false;
            $is_valid = false;
        }
        $stmt->close();
    }
    
    // 3. Masukkan Data ke Database
    if ($is_valid) {
        // Gunakan Prepared Statement untuk INSERT (Lebih aman)
        $columns = implode(', ', array_map(fn($col) => "`$col`", array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $types = str_repeat('s', count($data)); // Asumsi semua adalah string
        
        $insert_sql = "INSERT INTO " . SISWA_TABLE . " ({$columns}) VALUES ({$placeholders})";
        
        if ($stmt = $conn->prepare($insert_sql)) {
             // Bind parameters secara dinamis
            $bind_params = array_merge([$types], array_values($data));
            call_user_func_array([$stmt, 'bind_param'], $bind_params);

            if ($stmt->execute()) {
                // Setelah sukses, bersihkan data form agar form kosong
                $message = "Data siswa **{$data['nama_lengkap']}** berhasil ditambahkan ke database.";
                $is_success = true;
                $data = []; // Kosongkan array data untuk mengosongkan form
            } else {
                $message = "Error: Terjadi kesalahan saat menyimpan data. " . $stmt->error;
                $is_success = false;
            }
            $stmt->close();
        } else {
            $message = "Error: Gagal menyiapkan statement SQL. " . $conn->error;
            $is_success = false;
        }
    }
}

// --- FUNGSI MENGISI KEMBALI FORM ---
// Fungsi pembantu untuk mengembalikan nilai input
function get_form_value($field, $data_arr) {
    return htmlspecialchars($data_arr[$field] ?? '');
}

// Panggil header
generate_header("Tambah Data Siswa Baru");
?>

<div class="admin-data-display">
    <h2><i class="fas fa-plus-circle"></i> Tambah Data Siswa Baru</h2>
    <p>Gunakan formulir ini untuk memasukkan data siswa baru ke dalam sistem.</p>

    <?php if ($message): ?>
        <div class="message-box <?php echo $is_success ? 'success' : 'error'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="data-input-section">
        
        <h3>Data Siswa Wajib</h3>
        <hr style="margin-bottom: 20px;">
        
        <div class="form-grid">
            <div class="form-group">
                <label for="nisn">NISN <span class="required-star">*</span></label>
                <input type="text" id="nisn" name="nisn" value="<?php echo get_form_value('nisn', $data); ?>" placeholder="Nomor Induk Siswa Nasional" required>
            </div>

            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap <span class="required-star">*</span></label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo get_form_value('nama_lengkap', $data); ?>" placeholder="Nama lengkap siswa" required>
            </div>
           
            <div class="form-group">
                <label for="kelas">Kelas <span class="required-star">*</span></label>
                <select id="kelas" name="kelas" required>
                    <option value="" disabled selected>Pilih Kelas</option>
                    <?php 
                        $selected_kelas = get_form_value('kelas', $data);
                        $kelas_options = ['X DPIB 1', 'X DPIB 2', 'X TKR 1', 'X TKR 2', 'X TKR 3', 'X TSM 1', 'X TSM 2', 'X TSM 3', 
                        'X TAV 1', 'X TAV 2', 'X TAV 3', 'X RPL 1', 'X RPL 2', 'X RPL 3', ];
                        foreach ($kelas_options as $k) {
                            $selected = ($selected_kelas === $k) ? 'selected' : '';
                            echo "<option value=\"{$k}\" {$selected}>{$k}</option>";
                        }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="jenis_kelamin">Jenis Kelamin <span class="required-star">*</span></label>
                <select id="jenis_kelamin" name="jenis_kelamin" required>
                    <option value="" disabled selected>Pilih Jenis Kelamin</option>
                    <?php 
                        $selected_jk = get_form_value('jenis_kelamin', $data);
                        $jk_options = ['Laki-laki', 'Perempuan'];
                        foreach ($jk_options as $j) {
                            $selected = ($selected_jk === $j) ? 'selected' : '';
                            echo "<option value=\"{$j}\" {$selected}>{$j}</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="nik">NIK <span class="required-star">*</span></label>
                <input type="text" id="nik" name="nik" value="<?php echo get_form_value('nik', $data); ?>" placeholder="Contoh: 20432XXXXXXXXXX" required>
            </div>

            <div class="form-group">
                <label for="nomor_kk">Nomor KK <span class="required-star">*</span></label>
                <input type="text" id="nomor_kk" name="nomor_kk" value="<?php echo get_form_value('nomor_kk', $data); ?>" placeholder="Contoh: 320432XXXXXXXXXX" required>
            </div>

            <div class="form-group">
                <label for="tempat_lahir">Tempat Lahir <span class="required-star">*</span></label>
                <input type="text" id="tempat_lahir" name="tempat_lahir" value="<?php echo get_form_value('tempat_lahir', $data); ?>" placeholder="Contoh: Bandung" required>
            </div>
            
            <div class="form-group">
                <label for="tanggal_lahir">Tanggal Lahir <span class="required-star">*</span></label>
                <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?php echo get_form_value('tanggal_lahir', $data); ?>" required>
            </div>

            <div class="form-group">
                <label for="agama">Agama <span class="required-star">*</span></label>
                <select id="agama" name="agama" required>
                    <option value="" disabled selected>Pilih Agama</option>
                    <?php 
                        $selected_agama = get_form_value('agama', $data);
                        $agama_options = ['Islam', 'Kristen', 'Hindu', 'Budha', 'Konghucu' ];
                        foreach ($agama_options as $a) {
                            $selected = ($selected_agama === $a) ? 'selected' : '';
                            echo "<option value=\"{$a}\" {$selected}>{$a}</option>";
                        }
                    ?>
                </select>
            </div>
            
            <div class="form-group full-width">
                <label for="alamat_jalan">Alamat Jalan <span class="required-star">*</span></label>
                <textarea id="alamat_jalan" name="alamat_jalan" rows="3" placeholder="Alamat Jalan saat ini" required><?php echo get_form_value('alamat_jalan', $data); ?></textarea>
            </div>

             <div class="form-group">
                <label for="rt">RT <span class="required-star">*</span></label>
                <input type="text" id="rt" name="rt" value="<?php echo get_form_value('rt', $data); ?>" placeholder="Contoh: 01" required>
            </div>

            <div class="form-group">
                <label for="rw">RW <span class="required-star">*</span></label>
                <input type="text" id="rw" name="rw" value="<?php echo get_form_value('rw', $data); ?>" placeholder="Contoh: 01" required>
            </div>

            <div class="form-group">
                <label for="desa">DESA <span class="required-star">*</span></label>
                <input type="text" id="desa" name="desa" value="<?php echo get_form_value('desa', $data); ?>" placeholder="Contoh: Manggahang" required>
            </div>

            <div class="form-group">
                <label for="kecamatan">KECAMATAN <span class="required-star">*</span></label>
                <input type="text" id="kecamatan" name="kecamatan" value="<?php echo get_form_value('kecamatan', $data); ?>" placeholder="Contoh: Baleendah" required>
            </div>

            <div class="form-group">
                <label for="alat_transportasi">Alat Transportasi<span class="required-star">*</span></label>
                <select id="alat_transportasi" name="alat_transportasi" required>
                    <option value="" disabled selected>Pilih Alat Transportasi</option>
                    <?php 
                        $selected_transport = get_form_value('alat_transportasi', $data);
                        $transport_options = ['Jalan Kaki', 'Sepeda', 'Sepeda Motor', 'Angkutan Umum', 'Ojek' ];
                        foreach ($transport_options as $t) {
                            $selected = ($selected_transport === $t) ? 'selected' : '';
                            echo "<option value=\"{$t}\" {$selected}>{$t}</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="layak_pip">Layak PIP<span class="required-star">*</span></label>
                <select id="layak_pip" name="layak_pip" required>
                    <option value="" disabled selected>Pilih Ya atau Tidak</option>
                    <?php 
                        $selected_pip = get_form_value('layak_pip', $data);
                        $pip_options = ['Ya', 'Tidak' ];
                        foreach ($pip_options as $p) {
                            $selected = ($selected_pip === $p) ? 'selected' : '';
                            echo "<option value=\"{$p}\" {$selected}>{$p}</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="alasan_layak">Alasan Layak PIP</label>
                <select id="alasan_layak" name="alasan_layak">
                    <option value="" selected>Pilih Alasan Kelayakan</option>
                    <?php 
                        $selected_alasan = get_form_value('alasan_layak', $data);
                        $alasan_options = ['Siswa Miskin/Rentan Miskin','Yatim/Panti Asuha/Panti Yatim','Pemegang PKH/KPS/KKS' ];
                        foreach ($alasan_options as $a) {
                            // Kosongkan nilai terpilih jika is_success agar form bersih
                            $current_value = $is_success ? '' : $selected_alasan;
                            $selected = ($current_value === $a) ? 'selected' : '';
                            echo "<option value=\"{$a}\" {$selected}>{$a}</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="penerima_kip">Penerima KIP<span class="required-star">*</span></label>
                <select id="penerima_kip" name="penerima_kip" required>
                    <option value="" disabled selected>Pilih Ya atau Tidak</option>
                    <?php 
                        $selected_kip = get_form_value('penerima_kip', $data);
                        $kip_options = ['Ya', 'Tidak' ];
                        foreach ($kip_options as $k) {
                            $selected = ($selected_kip === $k) ? 'selected' : '';
                            echo "<option value=\"{$k}\" {$selected}>{$k}</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="no_kip">Nomor KIP</label>
                <input type="text" id="no_kip" name="no_kip" value="<?php echo get_form_value('no_kip', $data); ?>" placeholder="Contoh: F4JBFP">
            </div>

            <div class="form-group">
                <label for="asal_sekolah">Asal Sekolah <span class="required-star">*</span></label>
                <input type="text" id="asal_sekolah" name="asal_sekolah" value="<?php echo get_form_value('asal_sekolah', $data); ?>" placeholder="Contoh: SMPN 1 Manggahang / MTsN 1 Manggahang" required>
            </div>
        </div>
        
        <h3>Data Orang Tua</h3>
        <hr style="margin-bottom: 20px;">
        <div class="form-grid">
            <div class="form-group">
                <label for="nama_ayah">Nama Ayah Kandung(Tanpa Gelar) <span class="required-star">*</span></label>
                <input type="text" id="nama_ayah" name="nama_ayah" value="<?php echo get_form_value('nama_ayah', $data); ?>" placeholder="Contoh: Abdul Manaf" required>
            </div>

            <div class="form-group">
                <label for="nik_ayah">NIK Ayah <span class="required-star">*</span></label>
                <input type="text" id="nik_ayah" name="nik_ayah" value="<?php echo get_form_value('nik_ayah', $data); ?>" placeholder="Contoh: 20432XXXXXXXXXX" required>
            </div>

            <div class="form-group">
                <label for="tahun_lahir_ayah">Tahun Lahir Ayah <span class="required-star">*</span></label>
                <input type="text" id="tahun_lahir_ayah" name="tahun_lahir_ayah" value="<?php echo get_form_value('tahun_lahir_ayah', $data); ?>" placeholder="Contoh: 1945" required>
            </div>

            <div class="form-group">
                <label for="pendidikan_ayah">Pendidikan Ayah <span class="required-star">*</span></label>
                <select id="pendidikan_ayah" name="pendidikan_ayah" required>
                    <option value="" disabled selected>Pilih Pendidikan Ayah</option>
                    <?php 
                        $selected_pendidikan_ayah = get_form_value('pendidikan_ayah', $data);
                        $pendidikan_options = ['SD', 'SMP', 'SMA/Sederajat', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3', 'Tidak Sekolah'];
                        foreach ($pendidikan_options as $k) {
                            $selected = ($selected_pendidikan_ayah === $k) ? 'selected' : '';
                            echo "<option value=\"{$k}\" {$selected}>{$k}</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="pekerjaan_ayah">Pekerjaan Ayah <span class="required-star">*</span></label>
                <select id="pekerjaan_ayah" name="pekerjaan_ayah" required>
                    <option value="" disabled selected>Pilih Pekerjaan Ayah</option>
                    <?php 
                        $selected_pekerjaan_ayah = get_form_value('pekerjaan_ayah', $data);
                        $pekerjaan_options = ['Petani', 'PNS/TNI/POLRI', 'Karyawan Swasta', 'Pedagang Kecil', 'Pedagang Besar', 
                        'Wiraswasta', 'Wirausaha', 'Buruh', 'Pensiunan', 'Karyawan BUMN', 'Tidak Bekerja', 'Sudah Meninggal'];
                        foreach ($pekerjaan_options as $k) {
                            $selected = ($selected_pekerjaan_ayah === $k) ? 'selected' : '';
                            echo "<option value=\"{$k}\" {$selected}>{$k}</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="penghasilan_ayah">Penghasilan Ayah</label>
                <select id="penghasilan_ayah" name="penghasilan_ayah">
                    <option value="" selected>Pilih Penghasilan Ayah</option>
                    <?php 
                        $selected_penghasilan_ayah = get_form_value('penghasilan_ayah', $data);
                        $penghasilan_options = ['Kurang dari Rp. 500.000', 'Rp. 500.000 - Rp. 999.999', 'Rp. 1.000.000 - 1.999.999', 
                        'Rp. 2.000.000 - Rp. 4.999.999', 'Rp. 5.000.000 - Rp. 20.000.000', 'Lebih dari Rp. 20.000.000', 'Tidak Berpenghasilan'];
                        foreach ($penghasilan_options as $k) {
                            // Kosongkan nilai terpilih jika is_success agar form bersih
                            $current_value = $is_success ? '' : $selected_penghasilan_ayah;
                            $selected = ($current_value === $k) ? 'selected' : '';
                            echo "<option value=\"{$k}\" {$selected}>{$k}</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="nama_ibu">Nama Ibu Kandung(Tanpa Gelar) <span class="required-star">*</span></label>
                <input type="text" id="nama_ibu" name="nama_ibu" value="<?php echo get_form_value('nama_ibu', $data); ?>" placeholder="Contoh: Dewi Murni" required>
            </div>

            <div class="form-group">
                <label for="nik_ibu">NIK Ibu <span class="required-star">*</span></label>
                <input type="text" id="nik_ibu" name="nik_ibu" value="<?php echo get_form_value('nik_ibu', $data); ?>" placeholder="Contoh: 20432XXXXXXXXXX" required>
            </div>

            <div class="form-group">
                <label for="tahun_lahir_ibu">Tahun Lahir Ibu <span class="required-star">*</span></label>
                <input type="text" id="tahun_lahir_ibu" name="tahun_lahir_ibu" value="<?php echo get_form_value('tahun_lahir_ibu', $data); ?>" placeholder="Contoh: 1945" required>
            </div>

            <div class="form-group">
                <label for="pendidikan_ibu">Pendidikan Ibu <span class="required-star">*</span></label>
                <select id="pendidikan_ibu" name="pendidikan_ibu" required>
                    <option value="" disabled selected>Pilih Pendidikan Ibu</option>
                    <?php 
                        $selected_pendidikan_ibu = get_form_value('pendidikan_ibu', $data);
                        $pendidikan_options = ['SD', 'SMP', 'SMA/Sederajat', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3', 'Tidak Sekolah'];
                        foreach ($pendidikan_options as $k) {
                            $selected = ($selected_pendidikan_ibu === $k) ? 'selected' : '';
                            echo "<option value=\"{$k}\" {$selected}>{$k}</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="pekerjaan_ibu">Pekerjaan Ibu <span class="required-star">*</span></label>
                <select id="pekerjaan_ibu" name="pekerjaan_ibu" required>
                    <option value="" disabled selected>Pilih Pekerjaan Ibu</option>
                    <?php 
                        $selected_pekerjaan_ibu = get_form_value('pekerjaan_ibu', $data);
                        $pekerjaan_options = ['Petani', 'PNS/TNI/POLRI', 'Karyawan Swasta', 'Pedagang Kecil', 'Pedagang Besar', 
                        'Wiraswasta', 'Wirausaha', 'Buruh', 'Pensiunan', 'Karyawan BUMN', 'Tidak Bekerja', 'Sudah Meninggal'];
                        foreach ($pekerjaan_options as $k) {
                            $selected = ($selected_pekerjaan_ibu === $k) ? 'selected' : '';
                            echo "<option value=\"{$k}\" {$selected}>{$k}</option>";
                        }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="penghasilan_ibu">Penghasilan Ibu</label>
                <select id="penghasilan_ibu" name="penghasilan_ibu">
                    <option value="" selected>Pilih Penghasilan Ibu</option>
                    <?php 
                        $selected_penghasilan_ibu = get_form_value('penghasilan_ibu', $data);
                        $penghasilan_options = ['Kurang dari Rp. 500.000', 'Rp. 500.000 - Rp. 999.999', 'Rp. 1.000.000 - 1.999.999', 
                        'Rp. 2.000.000 - Rp. 4.999.999', 'Rp. 5.000.000 - Rp. 20.000.000', 'Lebih dari Rp. 20.000.000', 'Tidak Berpenghasilan'];
                        foreach ($penghasilan_options as $k) {
                            // Kosongkan nilai terpilih jika is_success agar form bersih
                            $current_value = $is_success ? '' : $selected_penghasilan_ibu;
                            $selected = ($current_value === $k) ? 'selected' : '';
                            echo "<option value=\"{$k}\" {$selected}>{$k}</option>";
                        }
                    ?>
                </select>
            </div>
        </div>   

        <button type="submit" class="button" style="background-color: var(--primary-red);"><i class="fas fa-save"></i> Simpan Data Siswa</button>
        <a href="admin_dashboard.php" class="button" style="background-color: #95a5a6; margin-left: 10px;"><i class="fas fa-times-circle"></i> Batal</a>
    </form>
    
</div>

<style>
    /* Menambahkan beberapa gaya khusus untuk formulir input */
    .required-star {
        color: var(--primary-red);
        font-weight: bold;
    }
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr; /* Tiga kolom */
        gap: 30px;
        margin-bottom: 30px;
    }
    .full-width {
        grid-column: 1 / -1; /* Mengambil seluruh lebar */
    }
    .data-input-section h3 {
        text-align: center;
        color: var(--dark-grey);
    }
    /* Responsif untuk layar kecil */
    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr; /* Satu kolom di HP */
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- 1. Layak PIP dan Alasan Layak PIP ---
        const selectLayakPip = document.getElementById('layak_pip');
        const selectAlasanLayak = document.getElementById('alasan_layak');
        
        function toggleAlasanLayak() {
            if (selectLayakPip.value === 'Tidak') {
                selectAlasanLayak.value = ''; // Kosongkan nilai
                selectAlasanLayak.disabled = true;
                selectAlasanLayak.removeAttribute('required');
            } else if (selectLayakPip.value === 'Ya') {
                selectAlasanLayak.disabled = false;
                selectAlasanLayak.setAttribute('required', 'required'); // Set wajib diisi
            }
        }
        selectLayakPip.addEventListener('change', toggleAlasanLayak);
        toggleAlasanLayak(); // Panggil saat memuat halaman untuk kondisi awal

        // --- 2. Penerima KIP dan Nomor KIP ---
        const selectPenerimaKip = document.getElementById('penerima_kip');
        const inputNoKip = document.getElementById('no_kip');

        function toggleNoKip() {
            if (selectPenerimaKip.value === 'Tidak') {
                inputNoKip.value = ''; // Kosongkan nilai
                inputNoKip.disabled = true;
                inputNoKip.removeAttribute('required');
            } else if (selectPenerimaKip.value === 'Ya') {
                inputNoKip.disabled = false;
                inputNoKip.setAttribute('required', 'required'); // Set wajib diisi
            }
        }
        selectPenerimaKip.addEventListener('change', toggleNoKip);
        toggleNoKip(); // Panggil saat memuat halaman untuk kondisi awal

        // --- 3. Pekerjaan Ayah/Ibu dan Penghasilan Ayah/Ibu ---
        
        // Fungsi generik untuk menangani Pekerjaan -> Penghasilan
        function handlePenghasilan(selectPekerjaanId, selectPenghasilanId) {
            const selectPekerjaan = document.getElementById(selectPekerjaanId);
            const selectPenghasilan = document.getElementById(selectPenghasilanId);
            const statusTarget = ['Tidak Bekerja', 'Sudah Meninggal']; // Kriteria untuk auto-set

            function togglePenghasilan() {
                const pekerjaan = selectPekerjaan.value;

                if (statusTarget.includes(pekerjaan)) {
                    // Otomatis pilih 'Tidak Berpenghasilan' dan kunci
                    selectPenghasilan.value = 'Tidak Berpenghasilan'; 
                    selectPenghasilan.disabled = true;
                    selectPenghasilan.removeAttribute('required');
                } else {
                    // Bebaskan dan set wajib (Jika dibutuhkan)
                    selectPenghasilan.disabled = false;
                    // Karena kita hapus required dari PHP, kita bisa tambahkan lagi di sini jika perlu
                    // selectPenghasilan.setAttribute('required', 'required'); 
                }
            }

            selectPekerjaan.addEventListener('change', togglePenghasilan);
            togglePenghasilan(); // Panggil saat memuat halaman untuk kondisi awal
        }

        // Terapkan untuk Ayah
        handlePenghasilan('pekerjaan_ayah', 'penghasilan_ayah');

        // Terapkan untuk Ibu
        handlePenghasilan('pekerjaan_ibu', 'penghasilan_ibu');
        
    });
</script>


<?php
generate_footer(); // Panggil fungsi footer
?>
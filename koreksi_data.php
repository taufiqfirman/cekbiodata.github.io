<?php
// koreksi_data.php
// Halaman untuk Siswa mengajukan permintaan koreksi data dengan formulir terperinci.

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';

// Direktori untuk menyimpan berkas pendukung staging
define('UPLOAD_DIR', 'uploads/staging_docs/');
if (!is_dir(UPLOAD_DIR)) {
    // mkdir(UPLOAD_DIR, 0777, true); 
}

global $conn;

$siswa_data = null;
$error_message = '';
$success_message = '';
$nisn_target = '';


// --- FUNGSI PEMBANTU: HANDLE UPLOAD FILE (REVISI: WAJIB UPLOAD) ---
function handle_file_upload($file_key, $siswa_id, $conn, &$message) {
    
    // 🚨 PERUBAHAN KRUSIAL: Jika TIDAK ADA FILE (error 4), ini sekarang dianggap ERROR
    if (!isset($_FILES[$file_key]) || $_FILES[$file_key]['error'] == UPLOAD_ERR_NO_FILE) {
        // Jika file tidak ada, kembalikan FALSE untuk menandakan kegagalan/wajib upload
        $message .= "<div class='message-box error'>Berkas pendukung **" . ucwords(str_replace('_', ' ', $file_key)) . "** wajib diunggah.</div>";
        return false; 
    }
    
    // Tangani error upload selain UPLOAD_ERR_NO_FILE
    if ($_FILES[$file_key]['error'] != UPLOAD_ERR_OK) {
        $message .= "<div class='message-box error'>Error upload file **" . $file_key . "** (Code: " . $_FILES[$file_key]['error'] . ").</div>";
        return false;
    }

    $file = $_FILES[$file_key];
    $allowed_types = ['image/jpeg', 'image/png', 'application/pdf', 'image/jpg'];
    if (!in_array($file['type'], $allowed_types)) {
        $message .= "<div class='message-box error'>Error upload file: Jenis file tidak diizinkan. Hanya PDF, JPG, JPEG, PNG.</div>";
        return false;
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    // Menggunakan ID Siswa untuk penamaan file
    $new_file_name = $siswa_id . '_' . $file_key . '_' . time() . '.' . $extension;
    $target_file = UPLOAD_DIR . $new_file_name;

    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return $new_file_name;
    } else {
        $message .= "<div class='message-box error'>Error: Gagal memindahkan file.</div>";
        return false;
    }
}


// --- LOGIKA FORM SUBMISSION KOREKSI ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_correction']) && isset($_POST['siswa_id'])) {
    $siswa_id = $_POST['siswa_id'];
    $nisn_target = $_POST['nisn_original']; 

    $correction_fields = [
        'nama_lengkap', 'kelas', 'jenis_kelamin', 'nik', 'nomor_kk', 'tempat_lahir', 'tanggal_lahir', 'agama', 
        'alamat_jalan', 'rt', 'rw', 'desa', 'kecamatan', 'alat_transportasi', 'penerima_kip', 'no_kip', 
        'layak_pip', 'alasan_layak', 'asal_sekolah', 'nama_ayah', 'nik_ayah', 'tahun_lahir_ayah', 
        'pendidikan_ayah', 'pekerjaan_ayah', 'penghasilan_ayah', 'nama_ibu', 'nik_ibu', 
        'tahun_lahir_ibu', 'pendidikan_ibu', 'pekerjaan_ibu', 'penghasilan_ibu'
    ];
    
    $koreksi_data = [];
    $is_data_changed = false;
    
    // Data asli siswa (fetch ulang)
    $fetch_original_sql = "SELECT * FROM " . SISWA_TABLE . " WHERE id = ?";
    $stmt_original = $conn->prepare($fetch_original_sql);
    $stmt_original->bind_param("i", $siswa_id);
    $stmt_original->execute();
    $original_data = $stmt_original->get_result()->fetch_assoc();
    $stmt_original->close();
    
    if (!$original_data) {
         $error_message = "ID Siswa tidak valid untuk koreksi.";
    } else {
        foreach ($correction_fields as $field) {
            // Ambil nilai baru, gunakan nilai asli jika tidak ada di POST (default value)
            $new_value = $_POST[$field] ?? $original_data[$field]; 
            $sanitized_new_value = $conn->real_escape_string(trim($new_value));
            $original_value = trim($original_data[$field]);
            
            // Catat perubahan hanya jika nilai baru berbeda dari nilai asli
            if ($sanitized_new_value !== $original_value) {
                // Simpan nilai lama dan nilai baru
                $koreksi_data[$field] = [
                    'original' => $original_value,
                    'new' => $sanitized_new_value
                ];
                $is_data_changed = true;
            }
        }
        
        $berkas_uploaded = [];
        $upload_ok = true;
        
        if ($is_data_changed) {
             // 1. Cek apakah ada request PENDING yang sama
             $check_sql = "SELECT id FROM " . EDIT_REQUEST_TABLE . " WHERE nisn = ? AND status = 'Pending'";
             $stmt_check = $conn->prepare($check_sql);
             $stmt_check->bind_param("s", $nisn_target);
             $stmt_check->execute();
             $result_check = $stmt_check->get_result();

             if ($result_check->num_rows > 0) {
                 $error_message = "Anda sudah memiliki permintaan koreksi yang sedang **Pending**. Mohon tunggu sampai admin memproses permintaan sebelumnya.";
                 $siswa_data = $original_data; 
             } else {
                 // 2. Lakukan Upload File (Semua sekarang wajib)
                 // Daftar file yang wajib diunggah
                 $upload_fields = ['berkas_akta_lahir', 'berkas_kartu_keluarga', 'berkas_ijazah_smp'];
                 
                 foreach ($upload_fields as $file_key) {
                     $uploaded_name = handle_file_upload($file_key, $siswa_id, $conn, $error_message);
                     
                     // Jika hasil upload FALSE (termasuk UPLOAD_ERR_NO_FILE), set upload_ok = false
                     if ($uploaded_name === false) {
                         $upload_ok = false;
                         break; // Hentikan loop
                     } elseif (!empty($uploaded_name)) {
                         $berkas_uploaded[$file_key] = $uploaded_name;
                     }
                 }
                
                 if ($upload_ok) {
                    $insert_staging_sql = "INSERT INTO " . EDIT_REQUEST_TABLE . " (siswa_id, nisn, tanggal_pengajuan, data_koreksi, berkas_koreksi, status) VALUES (?, ?, NOW(), ?, ?, 'Pending')";
                    
                    // Gunakan JSON_PRETTY_PRINT agar mudah dibaca admin
                    $data_koreksi_json = json_encode($koreksi_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                    $berkas_koreksi_json = json_encode($berkas_uploaded, JSON_UNESCAPED_UNICODE);
                    
                    $stmt_staging = $conn->prepare($insert_staging_sql);
                    
                    if ($stmt_staging === false) {
                        $error_message = "Gagal menyiapkan query insert: " . $conn->error . ". Silakan hubungi admin.";
                        $siswa_data = $original_data;
                    } else {
                        // Bind parameter hanya jika prepare sukses
                        $stmt_staging->bind_param("isss", $siswa_id, $nisn_target, $data_koreksi_json, $berkas_koreksi_json);
                        
                        if ($stmt_staging->execute()) {
                            // Berhasil, kirim notifikasi dan redirect
                            $_SESSION['status_message'] = "Pengajuan koreksi data Anda berhasil dikirim! Admin akan segera meninjau permohonan Anda. ID Request: " . $conn->insert_id;
                            $_SESSION['status_type'] = "success";
                            header("Location: biodata.php");
                            exit;
                        } else {
                            // ERROR EXECUTE
                            $error_message = "Gagal menyimpan pengajuan koreksi ke database: " . $stmt_staging->error . ". Silakan coba lagi.";
                            $siswa_data = $original_data; 
                        }
                        $stmt_staging->close();
                    }
                } else {
                     // ERROR UPLOAD sudah ditambahkan di handle_file_upload
                     $error_message .= " Pengajuan koreksi GAGAL karena ada masalah pada upload berkas.";
                     $siswa_data = $original_data; 
                }
             }
             $stmt_check->close();
        } else {
             // NO DATA CHANGE
             $error_message = "Anda tidak melakukan perubahan data apa pun. Tidak ada koreksi yang diajukan. **Perhatikan: Anda harus mengubah setidaknya satu kolom agar pengajuan terkirim.**";
             $siswa_data = $original_data;
        }
    }
}


// --- LOGIKA FORM DISPLAY (Menampilkan form koreksi) ---
if (isset($_GET['nisn']) && !isset($_POST['submit_correction'])) {
    $nisn_target = $conn->real_escape_string(trim($_GET['nisn']));
    
    $sql = "SELECT * FROM " . SISWA_TABLE . " WHERE nisn = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("s", $nisn_target);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $siswa_data = $result->fetch_assoc();
        } else {
            $error_message = "Data siswa dengan NISN **{$nisn_target}** tidak ditemukan.";
        }
        $stmt->close();
    } else {
         $error_message = "Terjadi kesalahan pada sistem database (Prepare Select). Silakan hubungi admin.";
    }
} else if (!isset($_GET['nisn']) && !isset($_POST['submit_correction']) && !$siswa_data) {
    $error_message = "NISN tidak ditemukan. Silakan kembali ke halaman Cek Data.";
} 


// Panggil fungsi header
generate_header("Ajukan Koreksi Data Siswa");
?>

<div class="content-container">
    <div class="section-card student-correction-container">
        <h2><i class="fas fa-edit"></i> Formulir Pengajuan Koreksi Data</h2>
        
        <?php 
        // Tampilkan pesan error jika ada
        if (!empty($error_message)): 
            echo "<div class='message-box error' style='margin-top: 15px;'><i class='fas fa-times-circle'></i> $error_message</div>";
        endif; 

        if ($siswa_data): 
        
            // 🛠️ DEFINISI ARRAY OPSI 🛠️
            $agama_options = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'];
            $transport_options = ['Jalan Kaki', 'Sepeda', 'Sepeda Motor', 'Angkutan Umum', 'Ojek'];
            $pendidikan_options = ['SD', 'SMP', 'SMA/Sederajat', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3', 'Tidak Sekolah'];
            $pekerjaan_options = ['Petani', 'PNS/TNI/POLRI', 'Karyawan Swasta', 'Pedagang Kecil', 'Pedagang Besar', 'Wiraswasta', 'Wrausaha', 'Buru', 'Pensiunan', 'Karyawan BUMN', 'Tidak Bekerja', 'Sudah Meninggal'];
            $penghasilan_options = ['Kurang dari Rp. 500.000', 'Rp. 500.000 - Rp. 999.999', 'Rp. 1.000.000 - 1.999.999', 'Rp. 2.000.000 - Rp. 4.999.999', 'Rp. 5.000.000 - Rp. 20.000.000', 'Lebih dari Rp. 20.000.000', 'Tidak Berpenghasilan'];
            $alasan_options = ['Siswa Miskin/Rentan Miskin','Yatim/Panti Asuha/Panti Yatim','Pemegang PKH/KPS/KKS'];
            $kelas_options = ['X DPIB 1', 'X DPIB 2', 'X TKR 1', 'X TKR 2', 'X TKR 3', 'X TSM 1', 'X TSM 2', 'X TSM 3', 'X TAV 1', 'X TAV 2', 'X TAV 3', 'X RPL 1', 'X RPL 2', 'X RPL 3'];
            $jenis_kelamin_options = ['Laki-laki', 'Perempuan'];

        ?>
        
        <div class="message-box warning" style="margin-bottom: 20px;">
            <i class="fas fa-exclamation-triangle"></i> **PERHATIAN!** Isi hanya kolom yang ingin Anda koreksi. Data lama yang tidak diubah akan tetap dikirim apa adanya.
        </div>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
            <input type="hidden" name="siswa_id" value="<?php echo htmlspecialchars($siswa_data['id']); ?>">
            <input type="hidden" name="nisn_original" value="<?php echo htmlspecialchars($siswa_data['nisn']); ?>">
            
            <div class="form-grid">
                <div class="form-group"><label>Nama Lengkap:</label><input type="text" name="nama_lengkap" class="form-control" value="<?php echo htmlspecialchars($siswa_data['nama_lengkap']); ?>"></div>
                <div class="form-group">
                    <label for="kelas">Kelas:</label>
                    <select id="kelas" name="kelas" class="form-control">
                        <?php 
                            $current_val = $siswa_data['kelas'];
                            foreach ($kelas_options as $opt) {
                                $selected = ($current_val === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="jenis_kelamin">Jenis Kelamin:</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" class="form-control">
                        <?php 
                            $current_val = $siswa_data['jenis_kelamin'];
                            foreach ($jenis_kelamin_options as $opt) {
                                $selected = ($current_val === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                        ?>
                    </select>
                </div>
                <div class="form-group"><label>NIK:</label><input type="text" name="nik" class="form-control" value="<?php echo htmlspecialchars($siswa_data['nik']); ?>"></div>
                <div class="form-group"><label>Nomor KK:</label><input type="text" name="nomor_kk" class="form-control" value="<?php echo htmlspecialchars($siswa_data['nomor_kk']); ?>"></div>
                <div class="form-group"><label>Tempat Lahir:</label><input type="text" name="tempat_lahir" class="form-control" value="<?php echo htmlspecialchars($siswa_data['tempat_lahir']); ?>"></div>
                <div class="form-group"><label>Tanggal Lahir:</label><input type="date" name="tanggal_lahir" class="form-control" value="<?php echo htmlspecialchars($siswa_data['tanggal_lahir']); ?>"></div>
                <div class="form-group">
                    <label for="agama">Agama:</label>
                    <select id="agama" name="agama" class="form-control">
                        <?php 
                            $current_val = $siswa_data['agama'];
                            foreach ($agama_options as $opt) {
                                $selected = ($current_val === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                        ?>
                    </select>
                </div>
                <div class="form-group full-width"><label>Alamat Jalan:</label><textarea name="alamat_jalan" class="form-control" rows="2"><?php echo htmlspecialchars($siswa_data['alamat_jalan']); ?></textarea></div>
                <div class="form-group"><label>RT:</label><input type="text" name="rt" class="form-control" value="<?php echo htmlspecialchars($siswa_data['rt']); ?>"></div>
                <div class="form-group"><label>RW:</label><input type="text" name="rw" class="form-control" value="<?php echo htmlspecialchars($siswa_data['rw']); ?>"></div>
                <div class="form-group"><label>Desa:</label><input type="text" name="desa" class="form-control" value="<?php echo htmlspecialchars($siswa_data['desa']); ?>"></div>
                <div class="form-group"><label>Kecamatan:</label><input type="text" name="kecamatan" class="form-control" value="<?php echo htmlspecialchars($siswa_data['kecamatan']); ?>"></div>
                <div class="form-group">
                    <label for="alat_transportasi">Alat Transportasi:</label>
                    <select id="alat_transportasi" name="alat_transportasi" class="form-control">
                        <?php 
                            $current_val = $siswa_data['alat_transportasi'];
                            foreach ($transport_options as $opt) {
                                $selected = ($current_val === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="penerima_kip">Penerima KIP:</label>
                    <select id="penerima_kip" name="penerima_kip" class="form-control">
                        <option value="Ya" <?php echo ($siswa_data['penerima_kip'] === 'Ya') ? 'selected' : ''; ?>>Ya</option>
                        <option value="Tidak" <?php echo ($siswa_data['penerima_kip'] === 'Tidak') ? 'selected' : ''; ?>>Tidak</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="no_kip">Nomor KIP (Otomatis):</label>
                    <input type="text" id="no_kip" name="no_kip" class="form-control" value="<?php echo htmlspecialchars($siswa_data['no_kip']); ?>" disabled>
                </div>

                <div class="form-group">
                    <label for="layak_pip">Layak PIP:</label>
                    <select id="layak_pip" name="layak_pip" class="form-control">
                        <option value="Ya" <?php echo ($siswa_data['layak_pip'] === 'Ya') ? 'selected' : ''; ?>>Ya</option>
                        <option value="Tidak" <?php echo ($siswa_data['layak_pip'] === 'Tidak') ? 'selected' : ''; ?>>Tidak</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="alasan_layak">Alasan Layak (Otomatis):</label>
                    <select id="alasan_layak" name="alasan_layak" class="form-control" disabled>
                        <option value="">-- Pilih Alasan --</option>
                        <?php 
                            $current_val = $siswa_data['alasan_layak'];
                            foreach ($alasan_options as $opt) {
                                $selected = ($current_val === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                        ?>
                    </select>
                </div>
                

                <div class="form-group full-width"><label>Asal Sekolah:</label><input type="text" name="asal_sekolah" class="form-control" value="<?php echo htmlspecialchars($siswa_data['asal_sekolah']); ?>"></div>
                
                <h3 class="full-width sub-heading"><i class="fas fa-male"></i> Data Ayah</h3>
                <div class="form-group"><label>Nama Ayah:</label><input type="text" name="nama_ayah" class="form-control" value="<?php echo htmlspecialchars($siswa_data['nama_ayah']); ?>"></div>
                <div class="form-group"><label>NIK Ayah:</label><input type="text" name="nik_ayah" class="form-control" value="<?php echo htmlspecialchars($siswa_data['nik_ayah']); ?>"></div>
                <div class="form-group"><label>Tahun Lahir Ayah:</label><input type="text" name="tahun_lahir_ayah" class="form-control" value="<?php echo htmlspecialchars($siswa_data['tahun_lahir_ayah']); ?>"></div>
                <div class="form-group">
                    <label for="pendidikan_ayah">Pendidikan Ayah:</label>
                    <select id="pendidikan_ayah" name="pendidikan_ayah" class="form-control">
                        <?php 
                            $current_val = $siswa_data['pendidikan_ayah'];
                            foreach ($pendidikan_options as $opt) {
                                $selected = ($current_val === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="pekerjaan_ayah">Pekerjaan Ayah:</label>
                    <select id="pekerjaan_ayah" name="pekerjaan_ayah" class="form-control">
                        <?php 
                            $current_val = $siswa_data['pekerjaan_ayah'];
                            foreach ($pekerjaan_options as $opt) {
                                $selected = ($current_val === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="penghasilan_ayah">Penghasilan Ayah:</label>
                    <select id="penghasilan_ayah" name="penghasilan_ayah" class="form-control">
                        <?php 
                            $current_val = $siswa_data['penghasilan_ayah'];
                            foreach ($penghasilan_options as $opt) {
                                $selected = ($current_val === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                        ?>
                    </select>
                </div>

                <h3 class="full-width sub-heading"><i class="fas fa-female"></i> Data Ibu</h3>
                <div class="form-group"><label>Nama Ibu:</label><input type="text" name="nama_ibu" class="form-control" value="<?php echo htmlspecialchars($siswa_data['nama_ibu']); ?>"></div>
                <div class="form-group"><label>NIK Ibu:</label><input type="text" name="nik_ibu" class="form-control" value="<?php echo htmlspecialchars($siswa_data['nik_ibu']); ?>"></div>
                <div class="form-group"><label>Tahun Lahir Ibu:</label><input type="text" name="tahun_lahir_ibu" class="form-control" value="<?php echo htmlspecialchars($siswa_data['tahun_lahir_ibu']); ?>"></div>
                <div class="form-group">
                    <label for="pendidikan_ibu">Pendidikan Ibu:</label>
                    <select id="pendidikan_ibu" name="pendidikan_ibu" class="form-control">
                        <?php 
                            $current_val = $siswa_data['pendidikan_ibu'];
                            foreach ($pendidikan_options as $opt) {
                                $selected = ($current_val === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="pekerjaan_ibu">Pekerjaan Ibu:</label>
                    <select id="pekerjaan_ibu" name="pekerjaan_ibu" class="form-control">
                        <?php 
                            $current_val = $siswa_data['pekerjaan_ibu'];
                            foreach ($pekerjaan_options as $opt) {
                                $selected = ($current_val === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="penghasilan_ibu">Penghasilan Ibu:</label>
                    <select id="penghasilan_ibu" name="penghasilan_ibu" class="form-control">
                        <?php 
                            $current_val = $siswa_data['penghasilan_ibu'];
                            foreach ($penghasilan_options as $opt) {
                                $selected = ($current_val === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                        ?>
                    </select>
                </div>
            </div>
            
            <hr>
            
            <div class="form-section">
                <h3 class="full-width"><i class="fas fa-paperclip"></i> Berkas Pendukung (Wajib Diisi)</h3>
                <div class="message-box info">
                    <i class="fas fa-info-circle"></i> Berkas Pendukung **Wajib** diunggah untuk setiap pengajuan koreksi data. File diizinkan: PDF, JPG, PNG.
                </div>
                <div class="form-grid-files">
                    <div class="form-group">
                        <label for="berkas_akta_lahir">Upload Akta Kelahiran <span class="required-star">*</span></label>
                        <input type="file" id="berkas_akta_lahir" name="berkas_akta_lahir" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                    <div class="form-group">
                        <label for="berkas_kartu_keluarga">Upload Kartu Keluarga <span class="required-star">*</span></label>
                        <input type="file" id="berkas_kartu_keluarga" name="berkas_kartu_keluarga" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                    <div class="form-group">
                        <label for="berkas_ijazah_smp">Upload Ijazah SMP <span class="required-star">*</span></label>
                        <input type="file" id="berkas_ijazah_smp" name="berkas_ijazah_smp" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                </div>
            </div>
            <div class="full-width" style="margin-top: 30px; text-align: center;">
                <button type="submit" name="submit_correction" class="button primary large" onclick="return confirm('Anda yakin data yang dikoreksi sudah benar dan semua berkas wajib telah diunggah?');">
                    <i class="fas fa-paper-plane"></i> Ajukan Permintaan Koreksi Data
                </button>
            </div>
        </form>

        <?php endif; ?>
    </div>
</div>

<style>
    /* ... (CSS yang sudah ada) ... */
    .form-grid {
        display: grid;
        grid-template-columns: repeat(1, 1fr);
        gap: 15px;
        margin-bottom: 20px;
    }
    .form-group.full-width {
        grid-column: 1 / -1;
    }
    .form-grid-files {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 15px;
        margin-top: 15px;
    }
    .sub-heading {
        grid-column: 1 / -1;
        margin-top: 20px;
        margin-bottom: 5px;
        color: #007bff;
        border-bottom: 2px solid #eee;
        padding-bottom: 5px;
    }
    /* 🚨 TAMBAHAN KRUSIAL UNTUK KOLOM WAJIB */
    .required-star {
        color: red;
        font-weight: bold;
        margin-left: 5px;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Logika untuk mendisable/enable Alasan Layak PIP dan Nomor KIP
        const penerimaKipSelect = document.getElementById('penerima_kip');
        const noKipInput = document.getElementById('no_kip');
        const layakPipSelect = document.getElementById('layak_pip');
        const alasanLayakSelect = document.getElementById('alasan_layak');
        

        if (layakPipSelect && alasanLayakSelect && penerimaKipSelect && noKipInput) {
            
            function toggleAlasanLayak() {
                if (layakPipSelect.value === 'Ya') {
                    alasanLayakSelect.disabled = false;
                    alasanLayakSelect.required = true;
                    alasanLayakSelect.style.backgroundColor = '#fff';
                } else {
                    alasanLayakSelect.disabled = true;
                    alasanLayakSelect.required = false;
                    alasanLayakSelect.style.backgroundColor = '#e9ecef';
                    alasanLayakSelect.value = ''; // Reset nilai
                }
            }
            
            function toggleNoKip() {
                if (penerimaKipSelect.value === 'Ya') {
                    noKipInput.disabled = false;
                    noKipInput.required = true;
                    noKipInput.style.backgroundColor = '#fff';
                } else {
                    noKipInput.disabled = true;
                    noKipInput.required = false;
                    noKipInput.style.backgroundColor = '#e9ecef';
                    noKipInput.value = ''; // Reset nilai
                }
            }
            
            // Panggil saat halaman dimuat
            toggleAlasanLayak();
            toggleNoKip();
            
            // Event Listener
            layakPipSelect.addEventListener('change', toggleAlasanLayak);
            penerimaKipSelect.addEventListener('change', toggleNoKip);
        }
    });
</script>

<?php
generate_footer(); 
?>
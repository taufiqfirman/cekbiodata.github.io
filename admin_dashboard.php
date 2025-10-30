<?php
// admin_dashboard.php
// Halaman utama untuk melihat, mencari, dan mengelola (CRUD) data siswa.

// Tiga baris ini memaksa PHP menampilkan semua error untuk debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';
// Diasumsikan fungsi check_admin_login() dan $conn sudah didefinisikan di config.php
check_admin_login(); 

// --- DEKLARASI PHPSPREADSHEET (WAJIB DISEDIAKAN DAN DI GLOBAL SCOPE) ---\
require 'vendor/autoload.php'; 

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate; 
use PhpOffice\PhpSpreadsheet\Shared\Date;     

global $conn;

// Tambahkan variabel untuk menampung pesan impor
$import_message = '';
$import_is_success = false;

// --- LOGIKA PENGHITUNGAN DATA PENTING ---
// 1. Hitung Total Siswa
$total_siswa_sql = "SELECT COUNT(*) FROM " . SISWA_TABLE;
$total_siswa = $conn->query($total_siswa_sql)->fetch_row()[0];

// 2. Hitung Total Permintaan Koreksi Pending
$pending_requests = 0;
// 🚨 REVISI: Tambahkan TRIM(LOWER()) untuk konsistensi dengan database
$count_pending_sql = "SELECT COUNT(*) FROM " . EDIT_REQUEST_TABLE . " WHERE TRIM(LOWER(status)) = 'pending'";
$pending_requests = $conn->query($count_pending_sql)->fetch_row()[0];

// LOGIKA STATUS KONFIRMASI SISWA
// 3. Hitung Siswa Sudah Konfirmasi
$sudah_konfirmasi = 0;
$konfirmasi_sql = "SELECT COUNT(*) FROM " . SISWA_TABLE . " WHERE data_terkonfirmasi = 'Ya'";
$stmt_konfirmasi = $conn->prepare($konfirmasi_sql);

if ($stmt_konfirmasi) {
    $stmt_konfirmasi->execute();
    $sudah_konfirmasi = $stmt_konfirmasi->get_result()->fetch_row()[0];
    $stmt_konfirmasi->close();
}

// 4. Hitung Siswa Belum Konfirmasi
$belum_konfirmasi = $total_siswa - $sudah_konfirmasi;
// ------------------------------------------

// --- LOGIKA IMPOR EXCEL ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['import_excel'])) {
    
    // 1. PASTIKAN ENCTYPE BENAR & FILE TERUNGGAH
    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] != UPLOAD_ERR_OK) {
        $import_message = "Gagal mengunggah file. Pastikan file berukuran tidak lebih dari batas upload server, dan form HTML memiliki `enctype=\"multipart/form-data\"`. Error Code: " . ($_FILES['excel_file']['error'] ?? 'N/A');
        $import_is_success = false;
    } else {
        $inputFileName = $_FILES['excel_file']['tmp_name'];

        try {
            // 2. LOAD SPREADSHEET
            $spreadsheet = IOFactory::load($inputFileName);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();
            
            $inserted_count = 0;
            $updated_count = 0;

            // 3. DEFINISI DAFTAR KOLOM DAN QUERY SQL (Harus sesuai dengan urutan kolom di tabel siswa)
            // Urutan ini harus sama persis dengan urutan kolom di tabel 'siswa' Anda
            // Dan sama persis dengan urutan data yang diekstrak dari Excel
            $db_columns = [
                'nisn', 'nama_lengkap', 'kelas', 'jenis_kelamin', 'nik', 'nomor_kk', 'tempat_lahir', 'tanggal_lahir', 'agama', 
                'alamat_jalan', 'rt', 'rw', 'desa', 'kecamatan', 'alat_transportasi', 'layak_pip', 'alasan_layak', 
                'penerima_kip', 'no_kip', 'asal_sekolah', 'nama_ayah', 'nik_ayah', 'tahun_lahir_ayah', 'pendidikan_ayah', 
                'pekerjaan_ayah', 'penghasilan_ayah', 'nama_ibu', 'nik_ibu', 'tahun_lahir_ibu', 'pendidikan_ibu', 
                'pekerjaan_ibu', 'penghasilan_ibu', 'data_terkonfirmasi' // Kolom terakhir yang ditambahkan
            ];
            
            $db_columns_str = implode(', ', $db_columns);
            $placeholders = str_repeat('?,', count($db_columns) - 1) . '?'; // Membuat string "?, ?, ?, ..."
            $bind_types = str_repeat('s', count($db_columns)); // Semua dianggap string (s)
            
            // Query untuk INSERT (mengabaikan jika NISN duplikat)
            $insert_sql = "INSERT INTO " . SISWA_TABLE . " ({$db_columns_str}) VALUES ({$placeholders})
                           ON DUPLICATE KEY UPDATE 
                           nama_lengkap=VALUES(nama_lengkap), kelas=VALUES(kelas), jenis_kelamin=VALUES(jenis_kelamin), 
                           nik=VALUES(nik), nomor_kk=VALUES(nomor_kk), tempat_lahir=VALUES(tempat_lahir), 
                           tanggal_lahir=VALUES(tanggal_lahir), agama=VALUES(agama), alamat_jalan=VALUES(alamat_jalan),
                           rt=VALUES(rt), rw=VALUES(rw), desa=VALUES(desa), kecamatan=VALUES(kecamatan),
                           alat_transportasi=VALUES(alat_transportasi), layak_pip=VALUES(layak_pip), 
                           alasan_layak=VALUES(alasan_layak), penerima_kip=VALUES(penerima_kip), no_kip=VALUES(no_kip),
                           asal_sekolah=VALUES(asal_sekolah), nama_ayah=VALUES(nama_ayah), nik_ayah=VALUES(nik_ayah), 
                           tahun_lahir_ayah=VALUES(tahun_lahir_ayah), pendidikan_ayah=VALUES(pendidikan_ayah),
                           pekerjaan_ayah=VALUES(pekerjaan_ayah), penghasilan_ayah=VALUES(penghasilan_ayah),
                           nama_ibu=VALUES(nama_ibu), nik_ibu=VALUES(nik_ibu), tahun_lahir_ibu=VALUES(tahun_lahir_ibu),
                           pendidikan_ibu=VALUES(pendidikan_ibu), pekerjaan_ibu=VALUES(pekerjaan_ibu),
                           penghasilan_ibu=VALUES(penghasilan_ibu)";
            
            $stmt = $conn->prepare($insert_sql);
            if (!$stmt) {
                throw new Exception("Gagal menyiapkan query SQL: " . $conn->error);
            }

            // 4. LOOP DATA EXCEL
            for ($row = 2; $row <= $highestRow; $row++) { // Mulai dari baris kedua (baris 1 adalah header)
                $data = [];
                // Looping untuk mengambil data sesuai jumlah kolom
                for ($col = 1; $col <= count($db_columns); $col++) {
                    $cellValue = $sheet->getCellByColumnAndRow($col, $row)->getValue();

                    // Khusus untuk kolom tanggal (asumsi kolom Tanggal Lahir adalah kolom ke-8)
                    if ($col == 8) { 
                        if (Date::isExcelDate($cellValue)) {
                            // Konversi tanggal Excel menjadi format Y-m-d
                            $cellValue = Date::excelToDateTimeObject($cellValue)->format('Y-m-d');
                        }
                    }
                    $data[] = $cellValue;
                }

                // 5. BIND & EKSEKUSI (Menggunakan referensi untuk bind_param)
                $params = array_merge([$bind_types], $data);
                
                // Memerlukan fungsi pembantu array_by_ref() yang diasumsikan ada di config.php
                // Jika error, pastikan Anda menggunakan PHP versi 5.6 ke atas atau gunakan loop manual.
                call_user_func_array([$stmt, 'bind_param'], array_by_ref($params));
                
                $stmt->execute();
                
                // Cek apakah data baru dimasukkan (1) atau diupdate (2)
                if ($stmt->affected_rows > 0) {
                    // Affected rows > 0 berarti ada perubahan
                    // Jika affected_rows == 1, biasanya data baru
                    // Jika affected_rows == 2, biasanya data lama di-update (MySQL hitung UPDATE 1 row sebagai 2)
                    // Kita anggap > 0 berarti dimasukkan/diperbarui
                    if ($stmt->insert_id > 0) {
                         $inserted_count++;
                    } else {
                         $updated_count++;
                    }
                }
            }

            $stmt->close();
            $import_is_success = true;
            $import_message = "Impor data berhasil! Total **{$inserted_count} data baru** ditambahkan, dan **{$updated_count} data lama** diperbarui.";

        } catch (Exception $e) {
            $import_message = "Gagal memproses file Excel: " . $e->getMessage();
            $import_is_success = false;
        }
    }
}
// --- AKHIR LOGIKA IMPOR EXCEL ---

// --- LOGIKA SORTING TABEL, PAGINATION, dan PENCARIAN ---

// Kolom default: nama_lengkap, Arah default: ASC
$sort_column = $_GET['sort'] ?? 'nama_lengkap';
$sort_direction = strtoupper($_GET['dir'] ?? 'ASC');
$sort_direction = ($sort_direction === 'DESC') ? 'DESC' : 'ASC';

// Whitelist kolom yang diizinkan untuk sorting (Penting untuk keamanan SQL Injection)
$allowed_sorts = ['id', 'nama_lengkap', 'nisn', 'kelas', 'jenis_kelamin'];

if (!in_array($sort_column, $allowed_sorts)) {
    $sort_column = 'nama_lengkap'; 
}

// Pencarian
$search_query = $_GET['search'] ?? '';
$search_query_safe = $conn->real_escape_string($search_query);


// PAGINATION VARIABLES (DIUBAH DARI 20 MENJADI 10)
$limit = 10; // Jumlah baris per halaman
$page = $_GET['page'] ?? 1;
$page = max(1, (int)$page); // Pastikan page minimal 1
$offset = ($page - 1) * $limit;
$current_url = htmlspecialchars($_SERVER['PHP_SELF']);


// --- PREPARASI QUERY DATA SISWA ---

$sql = "SELECT id, nisn, nama_lengkap, kelas, jenis_kelamin, data_terkonfirmasi FROM " . SISWA_TABLE; // Tambahkan data_terkonfirmasi di SELECT
$where_clauses = [];

if (!empty($search_query_safe)) {
    $where_clauses[] = "(
        nisn LIKE '%{$search_query_safe}%' OR 
        nama_lengkap LIKE '%{$search_query_safe}%' OR 
        kelas LIKE '%{$search_query_safe}%'
    )";
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(' AND ', $where_clauses);
}

// Query untuk menghitung total baris (untuk pagination)
$count_sql = "SELECT COUNT(*) FROM " . SISWA_TABLE;
if (!empty($where_clauses)) {
     $count_sql .= " WHERE " . implode(' AND ', $where_clauses);
}

// Eksekusi count query
$total_rows = $conn->query($count_sql)->fetch_row()[0] ?? 0;
$total_pages = ceil($total_rows / $limit);


// Tambahkan klausa ORDER BY dan LIMIT/OFFSET ke query utama
$sql .= " ORDER BY {$sort_column} {$sort_direction} LIMIT {$limit} OFFSET {$offset}";


// Eksekusi query data
$result = $conn->query($sql);


// Panggil fungsi header
generate_header("Dashboard Admin - Kelola Data Siswa"); 

// Fungsi pembantu untuk membuat link sorting
function sort_link($column, $current_sort, $current_dir, $search_query) {
    $dir = ($current_sort === $column && $current_dir === 'ASC') ? 'DESC' : 'ASC';
    $icon = ($current_sort === $column) ? ($current_dir === 'ASC' ? ' &#9650;' : ' &#9660;') : '';
    $link = "?sort={$column}&dir={$dir}";
    if (!empty($search_query)) {
        $link .= "&search=" . urlencode($search_query);
    }
    return "<a href='{$link}'>{$column}{$icon}</a>";
}

// Fungsi pembantu untuk menentukan kelas aktif sorting
function get_sort_class($column, $current_sort) {
    return ($current_sort === $column) ? 'sort-active' : '';
}

?>

<div class="content-container">
    <div class="section-card admin-data-display">
        <h2><i class="fas fa-database"></i> Data Siswa SMKN 7 Baleendah</h2>
        
        <?php 
        // Tampilkan pesan status (dari redirect)
        display_status_message(); 
        
        // Tampilkan pesan impor
        echo $import_message;
        ?>

        <h2 style="margin-bottom: 20px; margin-top: 10px;"><i class="fas fa-chart-line"></i> Dashboard Statistik Data</h2>
        
        <div class="stats-grid">
            <div class="stat-card total">
                <div class="stat-value"><?php echo number_format($total_siswa); ?></div>
                <div class="stat-label"><i class="fas fa-users"></i> TOTAL DATA SISWA</div>
            </div>
            <div class="stat-card success">
                <div class="stat-value"><?php echo number_format($sudah_konfirmasi); ?></div>
                <div class="stat-label"><i class="fas fa-check-double"></i> SUDAH KONFIRMASI</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-value"><?php echo number_format($belum_konfirmasi); ?></div>
                <div class="stat-label"><i class="fas fa-exclamation-triangle"></i> BELUM KONFIRMASI</div>
            </div>
            <a href="admin_edit_request.php?status=Pending" class="stat-card info" style="text-decoration: none;">
                <div class="stat-value" style="font-size: 2.5em; font-weight: bold; margin-bottom: 5px;"><?php echo number_format($pending_requests); ?></div>
                <div class="stat-label"><i class="fas fa-exchange-alt"></i> PENGAJUAN KOREKSI PENDING</div>
            </a>
        </div>
        <div class="search-download-bar">
            <form class="search-form" method="GET" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort_column); ?>">
                <input type="hidden" name="dir" value="<?php echo htmlspecialchars($sort_direction); ?>">

                <input type="search" name="search" placeholder="Cari NISN/Nama/Kelas..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit" class="button search-button"><i class="fas fa-search"></i> Cari</button>
                <?php if (!empty($search_query)): ?>
                    <a href="admin_dashboard.php?sort=<?php echo htmlspecialchars($sort_column); ?>&dir=<?php echo htmlspecialchars($sort_direction); ?>" class="button clear-search-button"><i class="fas fa-times"></i> Hapus Filter</a>
                <?php endif; ?>
            </form>
            
            <div class="action-buttons">
                
                <?php
                // Ambil parameter pencarian dan sorting saat ini untuk link export
                $export_params = http_build_query([
                    'search' => $_GET['search'] ?? '',
                    'sort' => $sort_column,
                    'dir' => $sort_direction
                ]);
                ?>
                <a href="admin_export.php?<?php echo $export_params; ?>" class="button" style="background-color: var(--success-color, #2ecc71);">
                    <i class="fas fa-file-excel"></i> Export ke Excel
                </a>

                
                <a href="admin_impor_excel.php" class="button info"><i class="fas fa-file-upload"></i> Impor dari Excel</a>
                <a href="admin_tambah.php" class="button" style="background-color: #9b59b6;"><i class="fas fa-plus-circle"></i> Tambah Data</a>
            </div>
        </div>


        <div id="importFormContainer" class="import-section section-card" style="display: none; margin-top: 20px;">
            <h3><i class="fas fa-upload"></i> Impor Data dari File Excel (.xlsx/.xls)</h3>
            <p style="color: #c0392b; font-weight: bold;">Peringatan: Impor data akan **UPDATE** data siswa jika NISN sudah ada, dan **INSERT** data baru jika NISN belum ada.</p>
             <p>Format Kolom Excel yang diharapkan: **NISN**, Nama Lengkap, Kelas, Jenis Kelamin, NIK, Nomor KK, Tempat Lahir, Tanggal Lahir (Format YYYY-MM-DD), Agama, Alamat Jalan, RT, RW, Desa, Kecamatan, Alat Transportasi, Layak PIP (Ya/Tidak), Alasan Layak PIP, Penerima KIP (Ya/Tidak), No. KIP, Asal Sekolah, Nama Ayah, NIK Ayah, Tahun Lahir Ayah, Pendidikan Ayah, Pekerjaan Ayah, Penghasilan Ayah, Nama Ibu, NIK Ibu, Tahun Lahir Ibu, Pendidikan Ibu, Pekerjaan Ibu, Penghasilan Ibu.</p>
            
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" enctype="multipart/form-data">
                <div class="form-group" style="display: flex; gap: 10px; align-items: center;">
                    <label for="excel_file">Pilih File Excel:</label>
                    <input type="file" name="excel_file" id="excel_file" accept=".xlsx, .xls" required>
                    <button type="submit" class="button" style="background-color: var(--primary-color);">Proses Impor</button>
                </div>
            </form>
        </div>


        <?php if ($result && $result->num_rows > 0): ?>
            <p class="summary-text" style="margin-top: 20px;">Menampilkan **<?php echo $result->num_rows; ?>** dari total **<?php echo number_format($total_rows); ?>** data siswa.</p>
            <div class="table-responsive">
                <!-- ===================== TABEL DATA SISWA ===================== -->
<div class="data-table-container">
    <h3><i class="fas fa-users"></i> Data Siswa</h3>

    <?php
    // Tampilkan notifikasi jika ada hasil penghapusan
    if (isset($_GET['status']) && isset($_GET['msg'])) {
        $status = $_GET['status'];
        $msg = urldecode($_GET['msg']);
        $class = ($status === 'success') ? 'success' : 'error';
        echo "<div class='message-box $class'><i class='fas fa-info-circle'></i> $msg</div>";
    }

    // Query ambil data siswa
    $sql = "SELECT * FROM " . SISWA_TABLE . " ORDER BY id DESC";
    $result = $conn->query($sql);
    ?>

    <table class="data-table">
        <thead>
            <tr>
                
                <th>ID</th>
                <th>NISN</th>
                <th>Nama Lengkap</th>
                <th>Kelas</th>
                <th>Jenis Kelamin</th>
                <th>Konfirmasi</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['nisn']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['nama_lengkap']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['kelas']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['jenis_kelamin']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['data_terkonfirmasi']) . "</td>";
                    echo "<td>";

                    // Tombol Edit
                    echo "<a href='admin_edit.php?id=" . $row['id'] . "' class='button primary'>
                            <i class='fas fa-edit'></i> Edit
                          </a>";

                    // Tombol Hapus
                    echo "<a href='admin_hapus.php?id=" . $row['id'] . "' 
                             class='button danger' 
                             onclick=\"return confirm('Yakin ingin menghapus data siswa ini?');\">
                            <i class='fas fa-trash-alt'></i> Hapus
                          </a>";

                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='6' class='no-data'>Tidak ada data siswa ditemukan.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>
<!-- ============================================================ -->
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="pagination-controls" style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px; flex-wrap: wrap;">
                <p style="margin: 0;">Halaman **<?php echo $page; ?>** dari **<?php echo $total_pages; ?>**</p>
                
                <div style="display: flex; gap: 5px; margin-top: 10px;">
                    <?php 
                    // Base URL untuk pagination, mempertahankan search dan sort
                    $pagination_base_url = $current_url . '?sort=' . urlencode($sort_column) . '&dir=' . urlencode($sort_direction);
                    if (!empty($search_query)) {
                         $pagination_base_url .= "&search=" . urlencode($search_query);
                    }
                    ?>
                    
                    <?php if ($page > 1): ?>
                        <a href="<?php echo $pagination_base_url . '&page=' . ($page - 1); ?>" class="button small"> &laquo; Sebelumnya </a>
                    <?php endif; ?>

                    <?php 
                    // Tampilkan 5 halaman di sekitar halaman saat ini
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);

                    for ($i = $start_page; $i <= $end_page; $i++): 
                        $active_class = ($i == $page) ? 'primary' : 'secondary';
                        $bg_color = ($i == $page) ? 'var(--primary-color)' : '#95a5a6';
                    ?>
                        <a href="<?php echo $pagination_base_url . '&page=' . $i; ?>" 
                           class="button small <?php echo $active_class; ?>" 
                           style="background-color: <?php echo $bg_color; ?>; color: white;">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="<?php echo $pagination_base_url . '&page=' . ($page + 1); ?>" class="button small"> Selanjutnya &raquo; </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <div class="message-box info">Tidak ada data siswa yang ditemukan.</div>
        <?php endif; ?>
    </div>
</div>

<style>
    /* Styling tambahan untuk admin_dashboard.php */
    .badge {
        padding: 4px 8px;
        border-radius: 4px;
        color: white;
        font-size: 0.85em;
        font-weight: bold;
        display: inline-block;
    }
    .success-bg { background-color: var(--success-color, #2ecc71); }
    .error-bg { background-color: var(--error-color, #e74c3c); }


    /* Styling untuk Dashboard Statistik BARU */
    .stats-grid {
        display: flex;
        gap: 20px;
        margin-bottom: 30px;
        flex-wrap: wrap;
    }
    .stat-card {
        flex: 1;
        min-width: 200px;
        padding: 20px;
        border-radius: 8px;
        text-align: center;
        color: white;
        box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s;
    }
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
    }
    .stat-card.total { background-color: #3498db; } /* Biru */
    .stat-card.success { background-color: #2ecc71; } /* Hijau */
    .stat-card.warning { background-color: #f39c12; } /* Kuning/Orange */
    .stat-card.info { background-color: #9b59b6; } /* Ungu */
    
    .stat-value {
        font-size: 2.5em;
        font-weight: bold;
        margin-bottom: 5px;
    }
    .stat-label {
        font-size: 0.9em;
        text-transform: uppercase;
        opacity: 0.9;
    }
    .stat-card a { 
        color: white;
        text-decoration: none;
        display: block;
    }
    /* Akhir Styling Dashboard Statistik BARU */
</style>

<script>
    // Fungsi konfirmasi untuk penghapusan
    function confirmDelete(id) {
        const confirmation = prompt("PERINGATAN: Penghapusan bersifat permanen! Masukkan kata kunci 'HAPUS' untuk melanjutkan penghapusan data siswa ID " + id + ":");
        
        if (confirmation === "HAPUS") {
            // Arahkan ke admin_hapus.php jika konfirmasi benar
            window.location.href = `admin_hapus.php?id=${id}`; 
        } else if (confirmation !== null) {
            // Jika pengguna menekan OK tapi input salah, atau menekan tombol lain selain OK
            simulateAlert("Kata kunci salah atau pembatalan penghapusan.");
        }
    }
    
    

    // Skrip untuk mengatasi larangan alert()
    function simulateAlert(message) {
        const messageBox = document.createElement('div');
        messageBox.className = 'message-box error';
        messageBox.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + message;
        
        const mainContent = document.querySelector('.admin-data-display');
        if (mainContent) {
            // Sisipkan di bagian atas konten
            mainContent.insertBefore(messageBox, mainContent.firstChild);
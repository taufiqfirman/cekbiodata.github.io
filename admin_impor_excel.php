<?php
// admin_import_excel.php
// Halaman untuk mengunggah dan memproses data siswa dari file Excel/Spreadsheet.

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';
// Pastikan admin sudah login
check_admin_login(); 

// --- FUNGSI PEMBANTU UNTUK BIND_PARAM ---
// Wajib untuk Prepared Statement dengan banyak parameter
function array_by_ref(&$arr) {
    $refs = array();
    foreach($arr as $key => $value)
        $refs[$key] = &$arr[$key];
    return $refs;
}

// --- DEKLARASI PHPSPREADSHEET (WAJIB DISEDIAKAN) ---
require 'vendor/autoload.php'; 

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
// Tambahkan use Cell agar isDateTime() bisa mengenali objek yang dilewatkan
use PhpOffice\PhpSpreadsheet\Cell\Cell; 

global $conn;

$message = '';
$is_success = false;

// 🚨 DAFTAR KOLOM LENGKAP DATABASE (34 Kolom)
// Urutan ini HARUS SAMA PERSIS dengan urutan kolom data di file Excel Anda
$db_columns = [
    'nisn', 'nama_lengkap', 'kelas', 'jenis_kelamin', 'nik', 'nomor_kk', 'tempat_lahir', 'tanggal_lahir', 'agama', 
    'alamat_jalan', 'rt', 'rw', 'desa', 'kecamatan', 'alat_transportasi', 'layak_pip', 'alasan_layak', 
    'penerima_kip', 'no_kip', 'asal_sekolah', 'nama_ayah', 'nik_ayah', 'tahun_lahir_ayah', 'pendidikan_ayah', 
    'pekerjaan_ayah', 'penghasilan_ayah', 'nama_ibu', 'nik_ibu', 'tahun_lahir_ibu', 'pendidikan_ibu', 
    'pekerjaan_ibu', 'penghasilan_ibu', 'data_terkonfirmasi' // Kolom terakhir (ke-34)
];


// --- FUNGSI UTAMA IMPORT ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['import_excel'])) {
    
    // 1. PASTIKAN FILE TERUNGGAH
    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] != UPLOAD_ERR_OK) {
        $message = "<div class='message-box error'>Gagal mengunggah file. Error Code: " . ($_FILES['excel_file']['error'] ?? 'N/A') . "</div>";
    } else {
        $inputFileName = $_FILES['excel_file']['tmp_name'];

        try {
            // 2. LOAD SPREADSHEET
            $spreadsheet = IOFactory::load($inputFileName);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();
            
            $inserted_count = 0;
            $updated_count = 0;
            $total_rows_processed = 0;

            $db_columns_str = implode(', ', $db_columns);
            $total_columns = count($db_columns);
            $placeholders = str_repeat('?,', $total_columns - 1) . '?';
            $bind_types = str_repeat('s', $total_columns);
            
            // Query menggunakan ON DUPLICATE KEY UPDATE (membutuhkan NISN sebagai UNIQUE KEY)
            $update_fields = array_map(function($col) {
                return "$col=VALUES($col)";
            }, $db_columns);
            // Hapus 'nisn' dari daftar update
            $update_fields = array_filter($update_fields, function($field) {
                return !str_contains($field, 'nisn=');
            });

            $insert_sql = "INSERT INTO " . SISWA_TABLE . " ({$db_columns_str}) VALUES ({$placeholders})
                           ON DUPLICATE KEY UPDATE " . implode(', ', $update_fields);
            
            $stmt = $conn->prepare($insert_sql);
            if (!$stmt) {
                throw new Exception("Gagal menyiapkan query SQL: " . $conn->error);
            }

            // 3. LOOP DATA EXCEL
            for ($row = 2; $row <= $highestRow; $row++) { // Mulai dari baris kedua (baris 1 adalah header)
                $data = [];
                $total_rows_processed++;

                // Looping untuk mengambil data sesuai jumlah kolom (34 kolom)
                for ($col = 1; $col <= $total_columns; $col++) {
                    
                    // Mendapatkan objek Cell
                    $column_letter = Coordinate::stringFromColumnIndex($col);
                    $cell = $sheet->getCell($column_letter . $row);
                    $cellValue = $cell->getValue();
                    

                    // Khusus untuk kolom tanggal (kolom ke-8: tanggal_lahir)
                    if ($col == 8) { 
                        // 🚨 PERBAIKAN FINAL: isDateTime harus menerima objek Cell ($cell)
                        if (Date::isDateTime($cell)) { // Menerima objek Cell, bukan nilainya
                            $cellValue = Date::excelToDateTimeObject($cellValue)->format('Y-m-d');
                        }
                    }
                    
                    $data[] = $cellValue ?? ''; // Pastikan nilai null diganti string kosong
                }

                // BIND & EKSEKUSI
                $params = array_merge([$bind_types], $data);
                call_user_func_array([$stmt, 'bind_param'], array_by_ref($params));
                $stmt->execute();
                
                // Cek apakah data baru dimasukkan atau diupdate
                if ($stmt->affected_rows > 0) {
                    if ($stmt->affected_rows == 1) { 
                         $inserted_count++;
                    } else if ($stmt->affected_rows >= 2) { 
                         $updated_count++;
                    }
                }
            }

            $stmt->close();
            $is_success = true;
            $message = "<div class='message-box success'>Impor data berhasil! Total **{$inserted_count} data baru** ditambahkan, dan **{$updated_count} data lama** diperbarui. Total baris diproses: {$total_rows_processed}</div>";

        } catch (Exception $e) {
            $message = "<div class='message-box error'>Gagal memproses file Excel: " . htmlspecialchars($e->getMessage()) . "</div>";
            $is_success = false;
        }
    }
}
?>

<?php generate_header("Admin - Impor Data Siswa"); ?>

<div class="section-card import-card">
    <h2><i class="fas fa-file-excel"></i> Impor Data Siswa dari Excel</h2>
    <p>Gunakan halaman ini untuk mengunggah dan memperbarui data siswa secara massal. Pastikan file Anda berformat `.xlsx` atau `.xls`.</p>
    <hr>
    
    <?php if ($message): ?>
        <?php echo $message; ?>
    <?php endif; ?>

    <div class="file-upload-form">
        <h3>Pilih File</h3>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="excel_file">File Excel (.xlsx, .xls):</label>
                <input type="file" id="excel_file" name="excel_file" class="form-control" accept=".xlsx, .xls" required>
                <p id="file-name-display" class="small-text">Belum ada file dipilih.</p>
            </div>
            
            <p class="small-text">
                **Penting:** File Excel Anda harus memiliki **34 kolom** dengan urutan **sama persis** seperti yang didefinisikan dalam sistem, dimulai dari NISN hingga data\_terkonfirmasi.
            </p>
            
            <button type="submit" name="import_excel" class="button primary"><i class="fas fa-upload"></i> Proses Impor Data</button>
        </form>
    </div>
</div>

<script>
    // Menampilkan nama file yang dipilih
    document.getElementById('excel_file').addEventListener('change', function() {
        const display = document.getElementById('file-name-display');
        if (this.files.length > 0) {
            display.textContent = 'File terpilih: ' + this.files[0].name;
            display.style.color = 'var(--dark-grey)';
        } else {
            display.textContent = 'Belum ada file dipilih.';
            display.style.color = '#999';
        }
    });
</script>

<style>
    /* Styling standar untuk message box dan form, bisa disesuaikan dengan CSS utama Anda */
    .message-box {
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 8px;
        border: 1px solid transparent;
        font-size: 0.95em;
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
    .file-upload-form {
        border: 2px dashed #ccc;
        padding: 40px;
        border-radius: 10px;
        background-color: #f7f7f7;
    }
    .file-upload-form .button {
        margin-top: 20px;
    }
    .file-upload-form input[type="file"] {
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
    }
</style>

<?php generate_footer(); ?>
<?php
// admin_export.php
// Skrip untuk mengekspor data siswa ke format Excel/XLSX, termasuk filter pencarian.

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';
// Pastikan admin sudah login
check_admin_login(); 

// --- DEKLARASI PHPSPREADSHEET ---
require 'vendor/autoload.php'; 
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType; // <-- TAMBAHAN: Untuk mengatur tipe data sel

global $conn;

// --- 1. AMBIL PARAMETER FILTER DARI URL ---
$search_query = $_GET['search'] ?? '';
$search_query_safe = $conn->real_escape_string($search_query);

$sort_column = $_GET['sort'] ?? 'nama_lengkap';
$sort_direction = strtoupper($_GET['dir'] ?? 'ASC');
$sort_direction = ($sort_direction === 'DESC') ? 'DESC' : 'ASC';

// Whitelist kolom yang diizinkan untuk sorting (Penting untuk keamanan)
$allowed_sorts = ['id', 'nama_lengkap', 'nisn', 'kelas', 'jenis_kelamin'];
if (!in_array($sort_column, $allowed_sorts)) {
    $sort_column = 'nama_lengkap'; // Default
}

// --- 2. PREPARASI QUERY SQL ---
$sql = "SELECT * FROM " . SISWA_TABLE; 
$where_clauses = [];

if (!empty($search_query_safe)) {
    $where_clauses[] = "(
        nisn LIKE '%$search_query_safe%' OR 
        nama_lengkap LIKE '%$search_query_safe%' OR 
        kelas LIKE '%$search_query_safe%' OR 
        nik LIKE '%$search_query_safe%'
    )";
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(' AND ', $where_clauses);
}

$sql .= " ORDER BY {$sort_column} {$sort_direction}";


// --- 3. EKSEKUSI QUERY DAN AMBIL DATA ---
$result = $conn->query($sql);

if (!$result) {
    die("Query data siswa gagal: " . $conn->error);
}

// --- 4. PEMBUATAN FILE EXCEL DENGAN PhpSpreadsheet ---

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Data Siswa');

// Definisikan Header Kolom
$headers = [
    'ID', 'NISN', 'Nama Lengkap', 'Kelas', 'Jenis Kelamin', 'NIK', 'Nomor KK', 
    'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Alamat Jalan', 'RT', 'RW', 
    'Desa/Kelurahan', 'Kecamatan', 'Alat Transportasi', 'Layak PIP', 'Alasan Layak PIP', 
    'Penerima KIP', 'No. KIP', 'Asal Sekolah', 
    'Nama Ayah', 'NIK Ayah', 'Tahun Lahir Ayah', 'Pendidikan Ayah', 'Pekerjaan Ayah', 'Penghasilan Ayah',
    'Nama Ibu', 'NIK Ibu', 'Tahun Lahir Ibu', 'Pendidikan Ibu', 'Pekerjaan Ibu', 'Penghasilan Ibu'
];

// Array untuk menentukan kolom mana yang harus diperlakukan sebagai TEKS
// NIK, Nomor KK, NISN, dan NIK Ayah/Ibu harus TEXT
$text_columns = ['NISN', 'NIK', 'Nomor KK', 'No. KIP', 'NIK Ayah', 'NIK Ibu'];

// Mapping kolom index ke nama kolom untuk pengecekan tipe data
$column_index_map = array_flip($headers);


// Masukkan Header ke Baris Pertama (Row 1)
$col_index = 1; 
foreach ($headers as $header) {
    $column_letter = Coordinate::stringFromColumnIndex($col_index);
    $sheet->setCellValue($column_letter . '1', $header);
    $col_index++;
}

// Masukkan Data Siswa (Mulai dari Baris 2)
$row = 2;
while ($data = $result->fetch_assoc()) {
    $col_index = 1;
    
    // Fungsi bantuan untuk set nilai sel
    $setCellValue = function($value, $header_name) use (&$sheet, &$row, &$col_index, &$text_columns) {
        $column_letter = Coordinate::stringFromColumnIndex($col_index);
        
        // Cek apakah kolom ini harus di-set sebagai TEXT
        if (in_array($header_name, $text_columns)) {
            // Set tipe data sel ke STRING
            $sheet->getCell($column_letter . $row)->setValueExplicit(
                $value, 
                DataType::TYPE_STRING
            );
        } else {
            // Set nilai biasa
            $sheet->setCellValue($column_letter . $row, $value);
        }
        $col_index++;
    };
    
    // --- PENGATURAN NILAI SEL MENGGUNAKAN FUNGSI SET CELL VALUE ---
    // Pastikan urutan SAMA PERSIS dengan urutan $headers
    
    $setCellValue($data['id'], $headers[0]); // ID
    $setCellValue($data['nisn'], $headers[1]); // NISN <-- Dianggap TEXT
    $setCellValue($data['nama_lengkap'], $headers[2]); // Nama Lengkap
    $setCellValue($data['kelas'], $headers[3]); // Kelas
    $setCellValue($data['jenis_kelamin'], $headers[4]); // Jenis Kelamin
    
    $setCellValue($data['nik'], $headers[5]); // NIK <-- Dianggap TEXT
    $setCellValue($data['nomor_kk'], $headers[6]); // Nomor KK <-- Dianggap TEXT
    
    $setCellValue($data['tempat_lahir'], $headers[7]); // Tempat Lahir
    $setCellValue($data['tanggal_lahir'], $headers[8]); // Tanggal Lahir
    $setCellValue($data['agama'], $headers[9]); // Agama
    $setCellValue($data['alamat_jalan'], $headers[10]); // Alamat Jalan
    $setCellValue($data['rt'], $headers[11]); // RT
    $setCellValue($data['rw'], $headers[12]); // RW
    $setCellValue($data['desa'], $headers[13]); // Desa
    $setCellValue($data['kecamatan'], $headers[14]); // Kecamatan
    $setCellValue($data['alat_transportasi'], $headers[15]); // Alat Transportasi
    $setCellValue($data['layak_pip'], $headers[16]); // Layak PIP
    $setCellValue($data['alasan_layak'], $headers[17]); // Alasan Layak PIP
    $setCellValue($data['penerima_kip'], $headers[18]); // Penerima KIP
    $setCellValue($data['no_kip'], $headers[19]); // No. KIP <-- Dianggap TEXT
    $setCellValue($data['asal_sekolah'], $headers[20]); // Asal Sekolah

    $setCellValue($data['nama_ayah'], $headers[21]); // Nama Ayah
    $setCellValue($data['nik_ayah'], $headers[22]); // NIK Ayah <-- Dianggap TEXT
    $setCellValue($data['tahun_lahir_ayah'], $headers[23]); // Tahun Lahir Ayah
    $setCellValue($data['pendidikan_ayah'], $headers[24]); // Pendidikan Ayah
    $setCellValue($data['pekerjaan_ayah'], $headers[25]); // Pekerjaan Ayah
    $setCellValue($data['penghasilan_ayah'], $headers[26]); // Penghasilan Ayah
    
    $setCellValue($data['nama_ibu'], $headers[27]); // Nama Ibu
    $setCellValue($data['nik_ibu'], $headers[28]); // NIK Ibu <-- Dianggap TEXT
    $setCellValue($data['tahun_lahir_ibu'], $headers[29]); // Tahun Lahir Ibu
    $setCellValue($data['pendidikan_ibu'], $headers[30]); // Pendidikan Ibu
    $setCellValue($data['pekerjaan_ibu'], $headers[31]); // Pekerjaan Ibu
    $setCellValue($data['penghasilan_ibu'], $headers[32]); // Penghasilan Ibu

    $row++;
}

// Opsi: Auto-size kolom agar rapi
foreach (range('A', $sheet->getHighestColumn()) as $columnID) {
    $sheet->getColumnDimension($columnID)->setAutoSize(true);
}

// --- 5. EXPORT FILE (HTTP Headers) ---
$filename = 'Data_Siswa_Export_' . date('Ymd_His') . '.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Cache-Control: max-age=1');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');

if ($conn && $conn->ping()) {
    $conn->close();
}

exit;
?>
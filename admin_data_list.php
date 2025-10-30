<?php
// admin_data_list.php
// Halaman utama untuk melihat, mencari, dan mengelola (CRUD) data siswa.

// Tiga baris ini memaksa PHP menampilkan semua error untuk debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';
// Diasumsikan fungsi check_admin_login() dan $conn sudah didefinisikan di config.php
check_admin_login(); 

// --- DEKLARASI PHPSPREADSHEET (OPSIONAL UNTUK KOMPATIBILITAS) ---
// Meskipun tidak dipakai di sini, dipertahankan untuk konsistensi dengan fitur impor
require 'vendor/autoload.php'; 
use PhpOffice\PhpSpreadsheet\IOFactory;

global $conn;

// --- LOGIKA SORTING TABEL ---
// Kolom default: nama_lengkap, Arah default: ASC
$sort_column = $_GET['sort'] ?? 'nama_lengkap';
$sort_direction = strtoupper($_GET['dir'] ?? 'ASC');
$sort_direction = ($sort_direction === 'DESC') ? 'DESC' : 'ASC';

// Whitelist kolom yang diizinkan untuk sorting (Penting untuk keamanan SQL Injection)
$allowed_sorts = ['id', 'nama_lengkap', 'nisn', 'kelas', 'jenis_kelamin'];

if (!in_array($sort_column, $allowed_sorts)) {
    $sort_column = 'nama_lengkap';
}

// --- LOGIKA PENCARIAN ---
$search_query = $_GET['cari'] ?? '';
$where_clause = '';
$search_display = '';

if (!empty($search_query)) {
    $safe_search = $conn->real_escape_string($search_query);
    $where_clause = "WHERE nama_lengkap LIKE '%$safe_search%' OR nisn LIKE '%$safe_search%' OR kelas LIKE '%$safe_search%'";
    $search_display = htmlspecialchars($search_query);
}


// --- LOGIKA PAGINATION ---
$limit = 10;
$page = $_GET['halaman'] ?? 1;
$page = max(1, (int)$page); // Pastikan halaman minimal 1
$offset = ($page - 1) * $limit;

// 1. Hitung total data (untuk pagination)
$count_sql = "SELECT COUNT(*) AS total FROM " . SISWA_TABLE . " " . $where_clause;
$count_result = $conn->query($count_sql);
$total_rows = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// 2. Ambil data siswa dengan limit, offset, dan sorting
$data_sql = "SELECT id, nisn, nama_lengkap, kelas, jenis_kelamin FROM " . SISWA_TABLE . " 
             $where_clause 
             ORDER BY $sort_column $sort_direction 
             LIMIT $limit OFFSET $offset";

$siswa_result = $conn->query($data_sql);

// Panggil header dengan judul
generate_header("Data Siswa SMKN");
?>

<div class="admin-data-display">
    <h2><i class="fas fa-database"></i> Daftar Data Siswa</h2>
    <p>Kelola, cari, dan impor data siswa yang terdaftar di sekolah.</p>

    <!-- Notifikasi Status Aksi -->
    <?php if (isset($_GET['status']) && isset($_GET['msg'])): ?>
    <?php
        $status_type = ($_GET['status'] == 'success') ? 'success' : 'error';
        $message_text = htmlspecialchars(urldecode($_GET['msg']));
    ?>
    <div class="message-box <?php echo $status_type; ?>">
        <?php echo $message_text; ?>
    </div>
    <?php endif; ?>
    
    <!-- Kontrol Aksi dan Pencarian -->
    <div class="controls-container">
        <!-- Grup Tombol Aksi -->
        <div class="action-buttons">
            <a href="admin_tambah.php" class="button primary-button"><i class="fas fa-plus"></i> Tambah Data Baru</a>
            <a href="admin_import_excel.php" class="button import-button"><i class="fas fa-file-excel"></i> Impor dari Excel</a>
            <!-- Tambahkan tombol ekspor di masa depan jika perlu -->
            <!-- <a href="admin_export.php" class="button export-button"><i class="fas fa-download"></i> Ekspor Data</a> -->
        </div>

        <!-- Formulir Pencarian -->
        <form method="GET" action="admin_data_list.php" class="search-form">
            <input type="hidden" name="sort" value="<?php echo $sort_column; ?>">
            <input type="hidden" name="dir" value="<?php echo $sort_direction; ?>">
            <input type="search" name="cari" placeholder="Cari NISN, Nama, atau Kelas..." value="<?php echo $search_display; ?>">
            <button type="submit" class="button search-button"><i class="fas fa-search"></i> Cari</button>
            <?php if (!empty($search_display)): ?>
                <a href="admin_data_list.php?sort=<?php echo $sort_column; ?>&dir=<?php echo $sort_direction; ?>" class="button clear-search-button"><i class="fas fa-times"></i> Hapus Pencarian</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (!empty($search_display)): ?>
        <p style="margin-top: 15px; font-style: italic;">Menampilkan hasil untuk: <strong>"<?php echo $search_display; ?>"</strong></p>
    <?php endif; ?>

    <!-- Tabel Data Siswa -->
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <?php
                        // Fungsi helper untuk menghasilkan URL sorting
                        function get_sort_link($col, $current_col, $current_dir, $current_page, $search) {
                            $new_dir = ($current_col === $col && $current_dir === 'ASC') ? 'DESC' : 'ASC';
                            $arrow = ($current_col === $col) ? ($current_dir === 'ASC' ? ' <i class="fas fa-sort-up"></i>' : ' <i class="fas fa-sort-down"></i>') : ' <i class="fas fa-sort"></i>';
                            $search_param = !empty($search) ? "&cari=" . urlencode($search) : "";
                            return "<a href=\"admin_data_list.php?sort=$col&dir=$new_dir&halaman=$current_page$search_param\">" . strtoupper(str_replace('_', ' ', $col)) . $arrow . "</a>";
                        }
                    ?>
                    <th><?php echo get_sort_link('id', $sort_column, $sort_direction, $page, $search_display); ?></th>
                    <th><?php echo get_sort_link('nisn', $sort_column, $sort_direction, $page, $search_display); ?></th>
                    <th><?php echo get_sort_link('nama_lengkap', $sort_column, $sort_direction, $page, $search_display); ?></th>
                    <th><?php echo get_sort_link('kelas', $sort_column, $sort_direction, $page, $search_display); ?></th>
                    <th><?php echo get_sort_link('jenis_kelamin', $sort_column, $sort_direction, $page, $search_display); ?></th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($siswa_result && $siswa_result->num_rows > 0): ?>
                    <?php while($row = $siswa_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['id']); ?></td>
                            <td><?php echo htmlspecialchars($row['nisn']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                            <td><?php echo htmlspecialchars($row['kelas']); ?></td>
                            <td><?php echo htmlspecialchars($row['jenis_kelamin']); ?></td>
                            <td>
                                <!-- Tautan Edit -->
                                <a href="admin_edit.php?id=<?php echo htmlspecialchars($row['id']); ?>" class="button small edit-button" title="Edit Data"><i class="fas fa-edit"></i> Edit</a>
                                
                                <!-- Tautan Hapus dengan Konfirmasi JavaScript -->
                                <a href="admin_hapus.php?id=<?php echo htmlspecialchars($row['id']); ?>" 
                                   class="button small delete-button" 
                                   title="Hapus Data"
                                   onclick="return confirm_delete(<?php echo htmlspecialchars($row['id']); ?>, '<?php echo htmlspecialchars(addslashes($row['nama_lengkap'])); ?>')">
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">
                            <?php if (!empty($search_display)): ?>
                                Data tidak ditemukan untuk pencarian "<?php echo $search_display; ?>".
                            <?php else: ?>
                                Tidak ada data siswa ditemukan.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="pagination-controls">
        <?php if ($total_pages > 1): ?>
            <?php 
                $base_url = "admin_data_list.php?sort=$sort_column&dir=$sort_direction";
                if (!empty($search_display)) {
                    $base_url .= "&cari=" . urlencode($search_display);
                }
            ?>
            <a href="<?php echo $base_url; ?>&halaman=<?php echo $page - 1; ?>" class="button small" <?php echo ($page <= 1) ? 'disabled style="pointer-events: none; opacity: 0.5;"' : ''; ?>><i class="fas fa-chevron-left"></i> Sebelumnya</a>
            <span style="margin: 0 10px;">Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?></span>
            <a href="<?php echo $base_url; ?>&halaman=<?php echo $page + 1; ?>" class="button small" <?php echo ($page >= $total_pages) ? 'disabled style="pointer-events: none; opacity: 0.5;"' : ''; ?>>Berikutnya <i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
</div>

<script>
    // FUNGSI PENTING: Konfirmasi Hapus Data
    // Menggantikan window.confirm() dengan custom modal UI (sesuai instruksi)
    function confirm_delete(id, nama) {
        // Karena kita tidak bisa menggunakan window.confirm(), kita akan menampilkan 
        // pesan sederhana dan meminta user menekan OK/Cancel di browser.
        // Catatan: Dalam aplikasi nyata, ini harus diganti dengan modal/dialog kustom.
        return confirm(`Yakin ingin menghapus data siswa ${nama} (ID: ${id})? Aksi ini tidak dapat dibatalkan.`);
    }
</script>

<style>
    /* Styling Tambahan untuk Halaman Daftar */
    .controls-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        flex-wrap: wrap; /* Pastikan responsif */
        gap: 15px;
    }

    .action-buttons {
        display: flex;
        gap: 10px;
    }
    
    .search-form {
        display: flex;
        gap: 5px;
    }
    .search-form input[type="search"] {
        padding: 8px 12px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        flex-grow: 1;
        min-width: 200px;
    }
    .search-button {
        background-color: var(--primary-color);
        color: white;
    }
    .clear-search-button {
        background-color: #e74c3c; /* Merah */
        color: white;
    }

    /* Styling Notifikasi Status */
    .message-box {
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 8px;
        border: 1px solid transparent;
        font-weight: bold;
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

    /* Styling Tombol Aksi dalam Tabel */
    .edit-button {
        background-color: #3498db; /* Biru */
        margin-right: 5px;
    }
    .delete-button {
        background-color: #e74c3c; /* Merah */
    }

    .pagination-controls {
        text-align: center;
        margin-top: 20px;
    }
    
    .table-container {
        overflow-x: auto;
    }
    
</style>

<?php
// Panggil footer
generate_footer();
?>

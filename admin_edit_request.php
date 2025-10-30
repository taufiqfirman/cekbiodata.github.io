<?php
// admin_edit_request.php
// Halaman untuk mengelola (melihat, menyetujui, menolak) permintaan koreksi data siswa.

// WAJIB: Tampilkan semua error untuk debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';
check_admin_login(); 

global $conn;
// Sesuaikan dengan definisi UPLOAD_DIR Anda
define('UPLOAD_DIR', 'uploads/staging_docs/'); 

$message = '';

// --- FILTER: Ambil dari 'filter' atau 'status', default 'Pending' ---
$status_filter = $_GET['filter'] ?? $_GET['status'] ?? 'Pending'; 

// --- LOGIKA UTAMA TRANSAKSI (Setuju/Tolak) - LOGIKA PERMANEN DENGAN ERROR HANDLING ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $request_id = $_POST['request_id'] ?? 0;
    $action = $_POST['action'];
    $admin_notes = $_POST['admin_notes'] ?? '';

    if (!is_numeric($request_id) || $request_id <= 0) {
        $message = "<div class='message-box error'>ID Request tidak valid.</div>";
    } else {
        $update_status = ($action == 'approve') ? 'Approved' : 'Rejected';

        // 1. Ambil data koreksi dari database sebelum diupdate
        $fetch_sql = "SELECT siswa_id, data_koreksi, status FROM " . EDIT_REQUEST_TABLE . " WHERE id = ?";
        $stmt_fetch = $conn->prepare($fetch_sql);
        
        if (!$stmt_fetch) {
            $message = "<div class='message-box error'>[FETCH] Gagal menyiapkan query fetch: " . $conn->error . "</div>";
        } else {
            $stmt_fetch->bind_param("i", $request_id);
            $stmt_fetch->execute();
            $result_fetch = $stmt_fetch->get_result();
            $request_data = $result_fetch->fetch_assoc();
            $stmt_fetch->close();

            // Pengecekan status menggunakan trim(strtolower) agar fleksibel
            if (!$request_data || trim(strtolower($request_data['status'])) != 'pending') {
                $message = "<div class='message-box error'>Permintaan tidak ditemukan atau sudah diproses.</div>";
            } else {
                
                // 2. Jika disetujui, update data siswa
                if ($action == 'approve') {
                    $koreksi = json_decode($request_data['data_koreksi'], true);
                    
                    if (!empty($koreksi)) {
                        $update_siswa_sql = "UPDATE " . SISWA_TABLE . " SET ";
                        $update_params = [];
                        $param_types = '';
                        
                        foreach ($koreksi as $field => $values) {
                            $update_siswa_sql .= "`{$field}` = ?, ";
                            $param_types .= "s";
                            $update_params[] = $values['new'];
                        }
                        
                        $update_siswa_sql = rtrim($update_siswa_sql, ", ");
                        $update_siswa_sql .= " WHERE id = ?";
                        $param_types .= "i";
                        $update_params[] = $request_data['siswa_id'];

                        // 🚨 KRUSIAL: Pengecekan hasil prepare
                        $stmt_update_siswa = $conn->prepare($update_siswa_sql);
                        
                        if ($stmt_update_siswa === false) { 
                            $message = "<div class='message-box error'>[UPDATE ERROR] Gagal menyiapkan query update siswa: " . $conn->error . ". Query: " . htmlspecialchars($update_siswa_sql) . "</div>";
                            $update_status = 'Pending'; 
                        } else {
                            // HANYA JALANKAN BIND_PARAM JIKA PREPARE BERHASIL
                            call_user_func_array(array($stmt_update_siswa, 'bind_param'), array_merge([$param_types], array_by_ref($update_params)));
                            if (!$stmt_update_siswa->execute()) {
                                $message = "<div class='message-box error'>[UPDATE EXECUTION ERROR] Gagal eksekusi update siswa: " . $stmt_update_siswa->error . "</div>";
                                $update_status = 'Pending';
                            }
                            $stmt_update_siswa->close();
                        }
                    } else {
                        $message = "<div class='message-box error'>Permintaan koreksi ID {$request_id} tidak memiliki data perubahan (Data Koreksi Kosong). Status tidak diperbarui.</div>";
                        $update_status = 'Pending'; 
                    }
                }

                // ...
// 3. Update status permintaan koreksi (dengan kolom tanggal_proses)
if ($update_status != 'Pending') {
    // Query ini diasumsikan berfungsi karena kolom tanggal_proses sudah ditambahkan
    $update_request_sql = "UPDATE " . EDIT_REQUEST_TABLE . " SET status = ?, admin_notes = ?, tanggal_proses = NOW() WHERE id = ?";
    $stmt_update_request = $conn->prepare($update_request_sql);
    
    if ($stmt_update_request === false) {
         $message = "<div class='message-box error'>[STATUS UPDATE ERROR] Gagal menyiapkan query update status: " . $conn->error . "</div>";
    } else {
        $stmt_update_request->bind_param("ssi", $update_status, $admin_notes, $request_id);
        
        if ($stmt_update_request->execute()) {
            // Ambil NISN siswa yang bersangkutan untuk notifikasi
            // (Diasumsikan NISN ada di $request_data dari langkah 1)
            $nisn_siswa = $request_data['nisn'] ?? ''; // Tambahkan ambil NISN di langkah 1 jika belum ada
            
            // 🚨 PENAMBAHAN KRUSIAL: Simpan notifikasi ke Session untuk ditampilkan di biodata.php
            $_SESSION['status_message'] = "Pengajuan koreksi data NISN **{$nisn_siswa}** dengan ID #{$request_id} berhasil di **{$update_status}**.";
            $_SESSION['status_type'] = ($update_status == 'Approved') ? 'success' : 'error';
            
            // Redirect agar POST tidak terkirim ulang
            header("Location: admin_edit_request.php?filter={$update_status}");
            exit;
            
        } else {
            $message = "<div class='message-box error'>Gagal update status request: " . $stmt_update_request->error . "</div>";
        }
        $stmt_update_request->close();
    }
}
// ...
            }
        }
    }
}


// --- FUNGSI PEMBANTU (REVISI KRUSIAL: MENGGUNAKAN DIRECT QUERY UNTUK STATUS) ---
function count_filter_status($status, $conn) {
    // Membersihkan dan mengkonversi status di PHP
    $cleaned_status = trim(strtolower($status));
    $status_no_space = str_replace([' ', "\n"], '', $cleaned_status);
    
    // Amankan string untuk dimasukkan langsung ke query
    $status_to_query = $conn->real_escape_string($status_no_space);

    if ($cleaned_status === 'all') {
        $count_sql = "SELECT COUNT(*) FROM " . EDIT_REQUEST_TABLE;
    } else {
        // 🚨 KRUSIAL: MENGGUNAKAN DIRECT QUERY UNTUK MENGHINDARI BIND_PARAM ERROR PADA STATUS
        $count_sql = "SELECT COUNT(*) FROM " . EDIT_REQUEST_TABLE . 
                     " WHERE LOWER(REPLACE(REPLACE(status, ' ', ''), '\n', '')) = '{$status_to_query}'";
    }

    $result = $conn->query($count_sql);

    if ($result) {
        return $result->fetch_row()[0] ?? 0;
    }
    return 0;
}

function array_by_ref(&$arr) {
    $refs = array();
    foreach($arr as $key => $value)
        $refs[$key] = &$arr[$key];
    return $refs;
}


// --- LOGIKA QUERY UTAMA (PENGAMBILAN DATA UNTUK TAMPILAN) ---

// Menggunakan logika pembersihan string yang sama
$cleaned_filter = trim(strtolower($status_filter));
$cleaned_filter_no_space = str_replace([' ', "\n"], '', $cleaned_filter);

// Amankan string untuk dimasukkan langsung ke query
$status_to_query = $conn->real_escape_string($cleaned_filter_no_space);

$select_sql = "SELECT er.*, s.nama_lengkap, s.nisn FROM " . EDIT_REQUEST_TABLE . " er 
               JOIN " . SISWA_TABLE . " s ON er.siswa_id = s.id";

// KLAUSA WHERE KRUSIAL
if ($cleaned_filter_no_space != 'all') {
    $select_sql .= " WHERE LOWER(REPLACE(REPLACE(er.status, ' ', ''), '\n', '')) = '{$status_to_query}'";
} 
$select_sql .= " ORDER BY er.tanggal_pengajuan DESC";

$requests = [];

// --- MENGGUNAKAN DIRECT QUERY UNTUK MENGHINDARI MASALAH BINDING STATUS ---
$result = $conn->query($select_sql);

if ($result === false) {
    $message = "<div class='message-box error'>[DIRECT QUERY ERROR] Gagal mengeksekusi query data pengajuan: " . $conn->error . "</div>";
} else {
    $requests = $result->fetch_all(MYSQLI_ASSOC);
}

generate_header("Admin - Permintaan Koreksi Data");
?>

<div class="content-container">
    <div class="section-card admin-request-container">
        <h2><i class="fas fa-list-alt"></i> Daftar Permintaan Koreksi Data</h2>
        
        <?php 
        if (!empty($message)) { echo $message; } 
        display_status_message(); 
        ?>

        <div class="filter-controls">
            <?php 
            $statuses = ['All', 'Pending', 'Approved', 'Rejected'];
            foreach ($statuses as $status) {
                // Panggil fungsi hitung yang sudah diperbaiki (sekarang menggunakan direct query)
                $count = count_filter_status($status, $conn);
                $active_class = (strtolower($status_filter) == strtolower($status)) ? 'active' : '';
                
                echo "<a href=\"?filter={$status}\" class=\"button filter-button {$active_class}\">{$status} ({$count})</a>";
            }
            ?>
        </div>
        
        <div class="data-table-wrapper">
            <?php if (empty($requests)): ?>
                <p class="message-box info" style="text-align: center;">Tidak ada permintaan dengan status **<?php echo htmlspecialchars($status_filter); ?>** saat ini.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NISN</th>
                            <th>Nama Siswa</th>
                            <th>Tanggal Ajuan</th>
                            <th>Status</th>
                            <th style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request): ?>
                        <tr data-request-id="<?php echo $request['id']; ?>"
                            data-data-koreksi='<?php echo htmlspecialchars($request['data_koreksi'], ENT_QUOTES, 'UTF-8'); ?>'
                            data-berkas-koreksi='<?php echo htmlspecialchars($request['berkas_koreksi'], ENT_QUOTES, 'UTF-8'); ?>'
                            data-admin-notes="<?php echo htmlspecialchars($request['admin_notes']); ?>"
                            data-status="<?php echo htmlspecialchars($request['status']); ?>"
                            data-siswa-id="<?php echo htmlspecialchars($request['siswa_id']); ?>"
                            data-nisn="<?php echo htmlspecialchars($request['nisn']); ?>">
                            
                            <td><?php echo $request['id']; ?></td>
                            <td><?php echo htmlspecialchars($request['nisn']); ?></td>
                            <td><?php echo htmlspecialchars($request['nama_lengkap']); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($request['tanggal_pengajuan'])); ?></td>
                            <td><span class="status-badge status-<?php echo strtolower($request['status']); ?>"><?php echo htmlspecialchars($request['status']); ?></span></td>
                            <td>
                                <button class="button detail-button primary small" data-id="<?php echo $request['id']; ?>"><i class="fas fa-eye"></i> Detail</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="detailModal" class="modal">
    <div class="modal-content large-modal">
        <span class="close-button" id="detailCloseButton">&times;</span>
        <h3>Detail Permintaan Koreksi #<span id="modalRequestId"></span></h3>
        <p><strong>NISN:</strong> <span id="modalNisn"></span> | <strong>Siswa ID:</strong> <span id="modalSiswaId"></span></p>
        <p><strong>Status Saat Ini:</strong> <span id="modalStatusBadge" class="status-badge"></span></p>

        <div class="modal-section">
            <h4><i class="fas fa-history"></i> Perubahan Data yang Diajukan</h4>
            <table class="comparison-table">
                <thead>
                    <tr>
                        <th>Kolom</th>
                        <th>Nilai Lama</th>
                        <th>Nilai Baru</th>
                    </tr>
                </thead>
                <tbody id="comparisonTableBody">
                    </tbody>
            </table>
        </div>

        <div class="modal-section" id="filesSection">
            <h4><i class="fas fa-paperclip"></i> Berkas Pendukung</h4>
            <div id="fileLinksContainer" class="file-links-container">
                </div>
        </div>

        <div class="modal-section" id="adminNotesSection">
             <h4><i class="fas fa-comment-dots"></i> Catatan Admin</h4>
             <p id="displayAdminNotes" class="admin-notes-display"></p>
        </div>


        <div class="action-form-container" id="actionFormContainer">
            <h4><i class="fas fa-cogs"></i> Proses Permintaan</h4>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" style="margin-top: 15px;">
                <input type="hidden" name="request_id" id="actionRequestIdInput" value="">
                
                <div class="form-group">
                    <label for="admin_notes">Catatan Admin (Wajib diisi):</label>
                    <textarea name="admin_notes" id="modalNotesTextarea" class="form-control" rows="3" required></textarea>
                </div>
                
                <button type="submit" name="action" value="approve" class="button success" onclick="return confirm('Anda yakin ingin MENYETUJUI pengajuan ini dan memperbarui data siswa? Pastikan data sudah diverifikasi.');">
                    <i class="fas fa-check-circle"></i> Setujui & Update Data
                </button>
                <button type="submit" name="action" value="reject" class="button danger" onclick="return confirm('Anda yakin ingin MENOLAK pengajuan ini?');">
                    <i class="fas fa-times-circle"></i> Tolak Pengajuan
                </button>
            </form>
        </div>

    </div>
</div>

<style>
    .admin-request-container {
        padding: 20px;
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
    }
    /* 🚨 PERBAIKAN KRUSIAL: Sembunyikan Modal secara default */
    .modal {
        display: none; /* Ini memastikan modal tersembunyi saat halaman dimuat */
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.4);
    }
    .modal-content {
        background-color: #fefefe;
        margin: 5% auto; 
        padding: 20px;
        border: 1px solid #888;
        width: 90%; 
        max-width: 800px;
        border-radius: 8px;
        position: relative;
    }
    .large-modal {
        max-width: 900px;
    }
    .close-button {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
    }
    .close-button:hover,
    .close-button:focus {
        color: #000;
        text-decoration: none;
        cursor: pointer;
    }
    /* Akhir Perbaikan Modal */
    
    .filter-controls {
        margin-bottom: 20px;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .filter-button {
        padding: 8px 15px;
        border-radius: 5px;
        background-color: #f0f0f0;
        color: #333;
        text-decoration: none;
        transition: background-color 0.2s;
        border: 1px solid #ccc;
    }
    .filter-button.active {
        background-color: #007bff;
        color: white;
        border-color: #007bff;
    }
    .data-table {
        width: 100%;
        border-collapse: collapse;
    }
    .status-badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.85em;
        font-weight: bold;
    }
    .status-pending { background-color: #ffc107; color: #343a40; }
    .status-approved { background-color: #28a745; color: white; }
    .status-rejected { background-color: #dc3545; color: white; }
    .comparison-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .comparison-table th, .comparison-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    .comparison-table th { background-color: #f8f9fa; }
    .comparison-table td:nth-child(2) { background-color: #f8d7da; } /* Nilai Lama (Merah Muda) */
    .comparison-table td:nth-child(3) { background-color: #d4edda; } /* Nilai Baru (Hijau Muda) */
    .file-links-container { margin-top: 10px; display: flex; gap: 10px; flex-wrap: wrap; }
    .file-links-container .button { font-size: 0.9em; }
    .admin-notes-display { padding: 10px; background-color: #f9f9f9; border: 1px solid #eee; border-radius: 4px; white-space: pre-wrap; }
    .message-box.info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const detailButtons = document.querySelectorAll('.detail-button');
        const detailModal = document.getElementById('detailModal');
        const detailCloseButton = document.getElementById('detailCloseButton');

        function formatFieldName(fieldName) {
            return fieldName.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
        }

        detailButtons.forEach(button => {
            button.addEventListener('click', function() {
                const row = this.closest('tr');
                const requestId = row.dataset.requestId;
                const dataKoreksiJson = row.dataset.dataKoreksi;
                const berkasKoreksiJson = row.dataset.berkasKoreksi;
                const adminNotes = row.dataset.adminNotes;
                const status = row.dataset.status;
                const siswaId = row.dataset.siswaId;
                const nisn = row.dataset.nisn;
                
                const comparisonTableBody = document.getElementById('comparisonTableBody');
                const fileLinksContainer = document.getElementById('fileLinksContainer');
                const actionFormContainer = document.getElementById('actionFormContainer');
                const actionRequestIdInput = document.getElementById('actionRequestIdInput');
                const modalNotesTextarea = document.getElementById('modalNotesTextarea');
                const displayAdminNotes = document.getElementById('displayAdminNotes');
                const filesSection = document.getElementById('filesSection');
                const adminNotesSection = document.getElementById('adminNotesSection');

                // 1. Isi Data Umum
                document.getElementById('modalRequestId').textContent = requestId;
                document.getElementById('modalNisn').textContent = nisn;
                document.getElementById('modalSiswaId').textContent = siswaId;
                
                // 2. Isi Status
                const statusBadge = document.getElementById('modalStatusBadge');
                statusBadge.textContent = status;
                statusBadge.className = 'status-badge status-' + status.toLowerCase();
                
                // 3. Isi Catatan Admin
                displayAdminNotes.textContent = adminNotes || '- Belum ada catatan -';
                if (status === 'Approved' || status === 'Rejected') {
                    adminNotesSection.style.display = 'block';
                } else {
                    adminNotesSection.style.display = 'none'; 
                }

                // 4. Isi Tabel Perbandingan Data
                comparisonTableBody.innerHTML = '';
                try {
                    const dataKoreksi = JSON.parse(dataKoreksiJson);
                    
                    if (dataKoreksi && Object.keys(dataKoreksi).length > 0) {
                        Object.keys(dataKoreksi).forEach(key => {
                            const item = dataKoreksi[key];
                            const row = comparisonTableBody.insertRow();
                            
                            const cellField = row.insertCell(0);
                            cellField.textContent = formatFieldName(key);
                            
                            const cellOriginal = row.insertCell(1);
                            cellOriginal.textContent = item.original || '- Kosong -';
                            
                            const cellNew = row.insertCell(2);
                            cellNew.textContent = item.new || '- Kosong -';
                        });
                    } else {
                         const row = comparisonTableBody.insertRow();
                         const cell = row.insertCell(0);
                         cell.colSpan = 3;
                         cell.textContent = "Tidak ada data yang dikoreksi.";
                         cell.style.textAlign = 'center';
                    }
                } catch (e) {
                    console.error("Error parsing dataKoreksi:", e);
                    const row = comparisonTableBody.insertRow();
                    const cell = row.insertCell(0);
                    cell.colSpan = 3;
                    cell.textContent = "Error: Gagal memuat data koreksi.";
                    cell.style.textAlign = 'center';
                }

                // 5. Isi Berkas Pendukung
                fileLinksContainer.innerHTML = '';
                let fileFound = false;
                try {
                    const berkasKoreksi = JSON.parse(berkasKoreksiJson);
                    if (berkasKoreksi && typeof berkasKoreksi === 'object') {
                        // Pastikan UPLOAD_DIR sudah sesuai dengan definisi PHP, yaitu 'uploads/staging_docs/'
                        const UPLOAD_DIR_JS = 'uploads/staging_docs/'; 
                        Object.keys(berkasKoreksi).forEach(key => {
                            const fileName = berkasKoreksi[key];
                            if (fileName) {
                                fileFound = true;
                                const link = document.createElement('a');
                                link.href = UPLOAD_DIR_JS + fileName; 
                                link.target = '_blank';
                                link.className = 'button secondary';
                                link.innerHTML = '<i class="fas fa-file-download"></i> ' + formatFieldName(key.replace('berkas_', ''));
                                fileLinksContainer.appendChild(link);
                            }
                        });
                    }
                } catch (e) {
                    console.warn("Error parsing berkasKoreksi. Mungkin kosong.", e);
                }

                if (!fileFound) {
                    fileLinksContainer.innerHTML = '<p class="message-box info">Tidak ada berkas pendukung yang diunggah.</p>';
                }

                // 6. Tampilkan/Sembunyikan Form Aksi
                if (status === 'Pending') {
                    actionFormContainer.style.display = 'block';
                    actionRequestIdInput.value = requestId; 
                    modalNotesTextarea.value = ''; // Kosongkan input catatan saat menampilkan form
                } else {
                    actionFormContainer.style.display = 'none';
                }
                
                // Tampilkan Modal (Ini yang mengubah CSS display: none menjadi display: block)
                detailModal.style.display = 'block';
            });
        });
        
        // --- LOGIKA TUTUP MODAL ---
        detailCloseButton.onclick = function() {
            detailModal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == detailModal) {
                detailModal.style.display = 'none';
            }
        }
    });
</script>

<?php
generate_footer(); 
?>
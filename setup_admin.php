<?php
// setup_admin.php
// Skrip utilitas untuk membuat atau memperbarui user admin awal dengan password terenkripsi.

// AKTIFKAN INI HANYA SAAT PERTAMA KALI SETUP!
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';

// --- DATA ADMIN YANG INGIN DIBUAT ---
$default_username = 'admin'; // Ganti dengan username yang Anda inginkan!
$default_password = 'password123'; // Ganti dengan password yang kuat!
// --- AKHIR DATA ADMIN ---

// Enkripsi password menggunakan BCRYPT (standar keamanan terbaik saat ini)
$hashed_password = password_hash($default_password, PASSWORD_DEFAULT);

// Akses koneksi global
global $conn;

// 1. Cek apakah user 'admin' sudah ada di database
$sql_check = "SELECT id FROM " . ADMIN_TABLE . " WHERE username = ?";
if ($stmt_check = $conn->prepare($sql_check)) {
    $stmt_check->bind_param("s", $default_username);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        // User sudah ada, lakukan UPDATE (misalnya untuk reset password)
        // PERHATIAN: Kolom pertama di bind_param adalah password, kedua adalah username.
        $sql_action = "UPDATE " . ADMIN_TABLE . " SET password = ? WHERE username = ?";
        $action_type = "diperbarui (password direset)";
    } else {
        // User belum ada, lakukan INSERT
        $sql_action = "INSERT INTO " . ADMIN_TABLE . " (username, password) VALUES (?, ?)";
        $action_type = "dibuat";
    }
    $stmt_check->close();
} else {
    die("Kesalahan internal: Gagal mempersiapkan cek query.");
}

// 2. Lakukan INSERT/UPDATE
if ($stmt_action = $conn->prepare($sql_action)) {
    
    // Bind parameter untuk INSERT atau UPDATE
    if ($action_type === "dibuat") {
        $stmt_action->bind_param("ss", $default_username, $hashed_password);
    } else { // diperbarui
        $stmt_action->bind_param("ss", $hashed_password, $default_username);
    }

    if ($stmt_action->execute()) {
        $output_message = "SUCCESS: User Admin **'".$default_username."'** telah berhasil **$action_type**.";
        $output_message .= " <br>Gunakan password: **'".$default_password."'** untuk login.";
        $output_message .= " <br><br>**PERINGATAN:** SEGERA HAPUS FILE INI dari server Anda setelah selesai setup!";
        $output_class = "success";
    } else {
        $output_message = "ERROR: Gagal membuat/memperbarui user admin. " . $stmt_action->error;
        $output_class = "error";
    }

    $stmt_action->close();
} else {
    $output_message = "ERROR: Gagal mempersiapkan action query.";
    $output_class = "error";
}

// Tampilan HTML untuk hasil
generate_header("Setup Admin Utility");

// Tambahkan gaya minimal untuk pesan status
?>
<style>
.setup-message {
    padding: 20px;
    border-radius: 8px;
    margin-top: 30px;
    font-size: 1.1em;
    text-align: center;
}
.setup-message.success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.setup-message.error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
</style>
<div class="setup-message <?php echo $output_class; ?>">
    <?php echo $output_message; ?>
    <br><a href="admin_login.php" class="button primary" style="display: inline-block; margin-top: 20px;">Lanjut ke Halaman Login</a>
</div>
<?php

generate_footer();
?>

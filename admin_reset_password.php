<?php
// admin_reset_password.php
// FILE INI HANYA DIGUNAKAN UNTUK KEADAAN DARURAT (LUPA PASSWORD)
// SETELAH DIGUNAKAN, HARAP SEGERA HAPUS FILE INI DARI SERVER ANDA!

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';

// Pastikan hanya user 'admin' yang kita reset
$admin_username = "admin"; 

// TENTUKAN PASSWORD BARU ANDA DI SINI
// GANTI 'Admin1' dengan password sementara yang mudah Anda ingat!
// PASTIKAN ANDA MENGGANTINYA!
$new_raw_password = 'Admin1'; 

// Hashing password baru
$new_password_hash = password_hash($new_raw_password, PASSWORD_DEFAULT);

// Akses koneksi global
global $conn;

// Siapkan query UPDATE untuk mengganti password_hash
$sql = "UPDATE " . ADMIN_TABLE . " SET password = ? WHERE username = ?";

$message = "";
$status = "";

if ($stmt = $conn->prepare($sql)) {
    // Bind parameter: "s" untuk string (hash) dan "s" untuk string (username)
    $stmt->bind_param("ss", $new_password_hash, $admin_username);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $message = "Password admin ('{$admin_username}') BERHASIL direset menjadi: <strong>{$new_raw_password}</strong>. Segera coba login, dan **HAPUS FILE 'admin_reset_password.php' INI**!";
            $status = "success";
        } else {
            // Ini bisa terjadi jika user 'admin' tidak ada di database, atau password_hash-nya sama (tidak mungkin)
            $message = "Gagal mereset password. Pastikan user admin ('{$admin_username}') ada di database.";
            $status = "error";
        }
    } else {
        $message = "ERROR: Gagal menjalankan update query. " . $stmt->error;
        $status = "error";
    }
    $stmt->close();
} else {
    $message = "ERROR: Gagal mempersiapkan statement SQL. " . $conn->error;
    $status = "error";
}

// Tampilkan halaman dengan hasil reset
generate_header("Reset Password Admin Darurat");
?>

<div class="section-card" style="max-width: 600px; margin: 50px auto; text-align: center;">
    <h2>Status Reset Password</h2>
    
    <div class="message-box <?php echo $status; ?>">
        <p><?php echo $message; ?></p>
    </div>
    
    <?php if ($status === 'success'): ?>
        <p>Silakan gunakan password baru tersebut untuk login:</p>
        <a href="admin_login.php" class="button" style="background-color: var(--primary-color);"><i class="fas fa-sign-in-alt"></i> Menuju Halaman Login</a>
    <?php endif; ?>
    
    <p style="margin-top: 20px; font-size: small; color: #e74c3c;">
        <i class="fas fa-exclamation-triangle"></i> **PERINGATAN KRITIS:** File ini adalah celah keamanan. **HAPUS** file ini dari server Anda setelah login pertama berhasil.
    </p>

</div>

<style>
    .message-box {
        padding: 20px;
        margin-bottom: 20px;
        border-radius: 8px;
        font-weight: bold;
        text-align: left;
    }
    .message-box.success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .message-box.error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
</style>

<?php
generate_footer();
?>

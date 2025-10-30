<?php
// admin_logout.php
// Pastikan semua error ditampilkan untuk debugging jika terjadi masalah
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 1. Mulai session (agar kita bisa mengakses data session yang sedang aktif)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 2. Hapus semua variabel session
$_SESSION = array();

// 3. Hancurkan session cookie. Ini penting agar session tidak bertahan lama di browser.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Hancurkan session
session_destroy();

// 5. Arahkan pengguna kembali ke halaman login atau beranda dengan pesan sukses
$encoded_msg = urlencode("Anda telah berhasil keluar (logout).");
header("Location: index.php?status=success&message=$encoded_msg");
exit;
?>

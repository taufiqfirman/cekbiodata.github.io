<?php
require_once 'config.php';
check_admin_login(); // Pastikan hanya admin yang bisa akses

// Cek apakah ada parameter ID yang dikirim
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']); // pastikan integer

    // Buat query hapus menggunakan prepared statement
    $delete_sql = "DELETE FROM " . SISWA_TABLE . " WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);

    if ($stmt) {
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            // Jika berhasil dihapus
            $msg = urlencode("Data siswa dengan ID $id berhasil dihapus.");
            header("Location: admin_dashboard.php?status=success&msg=$msg");
            exit();
        } else {
            // Jika gagal saat eksekusi query
            $msg = urlencode("Gagal menghapus data siswa. Silakan coba lagi.");
            header("Location: admin_dashboard.php?status=error&msg=$msg");
            exit();
        }
    } else {
        // Jika query gagal disiapkan
        $msg = urlencode("Terjadi kesalahan pada server (prepare statement gagal).");
        header("Location: admin_dashboard.php?status=error&msg=$msg");
        exit();
    }
} else {
    // Jika parameter ID tidak valid
    $msg = urlencode("ID siswa tidak valid atau tidak ditemukan.");
    header("Location: admin_dashboard.php?status=error&msg=$msg");
    exit();
}
?>

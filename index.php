<?php
// index.php
require_once 'config.php'; // Panggil file konfigurasi

generate_header("Beranda - SMKN 7 BALEENDAH"); // Panggil fungsi header dari config.php
?>

<div class="section-card">
    <h2>SELAMAT DATANG DI CEK DATA DIRI SMKN 7 Baleendah</h2>
    <h3>Silahkan persiapkan nomor NISN, Akta kelahiran, Ijazah SMP, dan Kartu Keluarga.</h3>
    <h3>Pastikan data diri Anda yang dicek sesuai dengan dokumen: Akta kelahiran, Ijazah SD, Ijazah SMP, dan Kartu Keluarga.</h3>
    <a href="biodata.php" class="button">Klik di sini untuk cek data</a>
</div>

<?php
generate_footer(); // Panggil fungsi footer dari config.php
?>
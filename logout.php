<?php
require_once 'config.php'; 

// Hapus semua variabel sesi
$_SESSION = array();

// Hancurkan sesi
session_destroy();

// Redirect ke halaman login admin
header("Location: admin_login.php");
exit;
?>
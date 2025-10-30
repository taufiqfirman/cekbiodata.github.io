<?php
// generate_hash.php
$password_mentah = "Admin"; // Ganti dengan password yang Anda inginkan
$hashed_password = password_hash($password_mentah, PASSWORD_DEFAULT);
echo "Password mentah: " . $password_mentah . "<br>";
echo "Hash password: " . $hashed_password;
?>
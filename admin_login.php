<?php
// admin_login.php
// Halaman untuk formulir dan proses login admin.

// Tiga baris ini memaksa PHP menampilkan semua error untuk debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Memuat konfigurasi dan fungsi umum
require_once 'config.php';

// Fungsi untuk mengarahkan pengguna yang sudah login ke dashboard (ada di config.php)
// Cek jika admin sudah login, alihkan ke admin_dashboard.php
redirect_if_logged_in(); 

$username = $password = "";
$login_err = "";

// --- LOGIKA PEMROSESAN LOGIN ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Ambil input
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]); // Password mentah dari form

    // 2. Validasi input sederhana
    if (empty($username) || empty($password)) {
        $login_err = "Mohon isi username dan password.";
    } else {
        // Akses koneksi global
        global $conn;

        // 3. Siapkan pernyataan SELECT menggunakan konstanta ADMIN_TABLE
        // Gunakan prepared statement untuk mencegah SQL Injection. 
        // Ambil 'password' karena password disimpan dalam bentuk hash.
        $sql = "SELECT id, username, password FROM " . ADMIN_TABLE . " WHERE username = ?";
        
        // Coba mempersiapkan statement
        if ($stmt = $conn->prepare($sql)) {
            // Bind parameter ke statement yang sudah dipersiapkan
            $stmt->bind_param("s", $username);
            
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                
                if ($result->num_rows == 1) {
                    $row = $result->fetch_assoc();
                    $id = $row['id'];
                    $stored_username = $row['username'];
                    $hashed_password_from_db = $row['password']; // Ambil hash password
                    
                    // Verifikasi password yang dimasukkan dengan hash yang tersimpan
                    // password_verify secara aman membandingkan password mentah dengan hash
                    if (password_verify($password, $hashed_password_from_db)) {
                        // Password benar
                        
                        // Session sudah dimulai di config.php. Simpan data di session
                        $_SESSION["loggedin"] = true;
                        $_SESSION["id"] = $id;
                        $_SESSION["username"] = $stored_username;
                        
                        // Arahkan ke halaman dashboard
                        header("Location: admin_dashboard.php");
                        exit;
                    } else {
                        // Password tidak valid
                        $login_err = "Password yang Anda masukkan salah.";
                    }
                } else {
                    // Username tidak ditemukan
                    $login_err = "Username tidak ditemukan.";
                }
            } else {
                $login_err = "Oops! Ada yang salah. Silakan coba lagi nanti.";
            }
            
            // Tutup statement
            $stmt->close();
        } else {
             $login_err = "Kesalahan dalam mempersiapkan query SQL.";
        }
    }
}

// Hasilkan header HTML
generate_header("Admin Login");
?>

<style>
    /* Styling khusus untuk halaman login, bisa di-override dari styles.css */
    :root {
        --primary-color: #c0392b; 
        --border-radius: 8px;
    }
    
    .login-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 80vh; /* Agar form berada di tengah vertikal */
        padding: 20px;
    }
    .form-container {
        max-width: 400px;
        width: 100%;
        padding: 30px;
        background: white;
        border-radius: var(--border-radius);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        text-align: center;
    }
    .form-container h2 {
        margin-bottom: 10px;
        font-family: 'Playfair Display', serif;
    }
    .form-container p {
        margin-bottom: 25px;
        color: #666;
    }
    .form-group {
        margin-bottom: 20px;
        text-align: left;
    }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: bold;
        color: #333;
    }
    .form-control {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: var(--border-radius);
        box-sizing: border-box; /* Agar padding tidak menambah lebar */
        transition: border-color 0.3s;
    }
    .form-control:focus {
        border-color: var(--primary-color);
        outline: none;
    }
    .button.primary {
        background-color: var(--primary-color);
        color: white;
        padding: 12px 20px;
        border: none;
        border-radius: var(--border-radius);
        cursor: pointer;
        font-size: 16px;
        transition: background-color 0.3s;
        width: 100%;
    }
    .button.primary:hover {
        background-color: #a52a22; /* Merah yang sedikit lebih gelap */
    }
    
    /* Styling Pesan Error/Status */
    .alert {
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 6px;
        color: #721c24;
        background-color: #f8d7da;
        border: 1px solid #f5c6cb;
    }
</style>

<div class="login-wrapper">
    <div class="form-container">
        <h2><i class="fas fa-user-shield" style="color: var(--primary-red);"></i> Admin Login</h2>
        <p>Masukkan kredensial Anda untuk mengakses Dashboard.</p>

        <?php 
        // Tampilkan pesan error jika ada
        if(!empty($login_err)){
            echo '<div class="alert">' . htmlspecialchars($login_err) . '</div>';
        }        
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" class="form-control" value="<?php echo htmlspecialchars($username); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <input type="submit" class="button primary" value="Login">
            </div>
            
        </form>
    </div>
</div>

<?php
generate_footer();
?>

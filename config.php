<?php
// config.php
// Mulai session di awal file agar tersedia di semua halaman yang memanggil config.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- 1. PENGATURAN DATABASE ---
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Default username XAMPP
define('DB_PASSWORD', ''); // Default password XAMPP (kosong)
define('DB_NAME', 'db_smkn7');

// Buat koneksi ke database
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// --- 2. DEFINISI NAMA-NAMA TABEL ---
define('SISWA_TABLE', 'siswa'); 
define('ADMIN_TABLE', 'admin_users');
define('EDIT_REQUEST_TABLE', 'edit_requests'); 
// 🚨 BARIS TAMBAHAN UNTUK MEMPERBAIKI ERROR 'Undefined constant'
define('SISWA_KOREKSI_TABLE', 'siswa_koreksi'); 

// --- 3. FUNGSI LAYOUT DAN OTENTIKASI ---

// Fungsi untuk membuat layout HTML dasar (header, nav, footer)
function generate_header($title = "SMKN 7 BALEENDAH - Cek Data Siswa") {
    global $conn;
    
    // VARIABEL KUNCI UNTUK MENGONTROL NAVIGASI
    $is_admin = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;

    // Logic untuk menghitung permintaan edit yang tertunda (hanya jika tabel edit_requests didefinisikan)
    $pending_requests = 0;
    if (defined('EDIT_REQUEST_TABLE')) {
        // Status di database harus 'Pending', bukan 'pending' jika menggunakan query case-sensitive
        // Namun, jika database Anda tidak case-sensitive, ini tidak masalah. Kita asumsikan 'pending'
        $sql = "SELECT COUNT(*) AS total FROM " . EDIT_REQUEST_TABLE . " WHERE status = 'Pending'"; 
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $pending_requests = $row['total'];
        }
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?></title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>"> 
     <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
     <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
<header>
    <div class="container header-content">
        <div class="logo">
            <a href="index.php">SMKN 7 BALEENDAH</a>
        </div>

        <nav>
            <ul>
                <li>
                    <a href="index.php"><i class="fas fa-home"></i> Beranda</a>
                </li>
                <li>
                    <a href="biodata.php"><i class="fas fa-search"></i> Cek Data</a>
                </li>
                
                <?php if ($is_admin): ?>
                    
                    <li>
                        <a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    </li>
                    <li>
                        <a href="admin_edit_request.php">
                            <i class="fas fa-clipboard-list"></i> Pengajuan Koreksi
                            <?php if ($pending_requests > 0): ?>
                                <span class="badge"><?php echo $pending_requests; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="admin_logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </li>
                    
                <?php else: ?>
                    
                    <li>
                        <a href="admin_login.php"><i class="fas fa-user-shield"></i> Admin Login</a>
                    </li>
                    
                <?php endif; ?>
            </ul>
        </nav>
        </div>
</header>
     
    <main class="container"> 
<?php
}

function generate_footer() {
// Akses variabel global $conn
    global $conn;
?>
</main>
<footer>
<div class="container">
<p>&copy; 2025 SMKN 7 Baleendah.</p>
</div>
</footer>
</body>
</html>
<?php
// Pastikan koneksi masih terbuka sebelum ditutup
if ($conn && $conn->ping()) {
    $conn->close();
}
}

// Fungsi untuk memastikan admin sudah login. Digunakan di admin_dashboard.php, dll.
function check_admin_login() {
// Session sudah dimulai di baris paling atas config.php
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    // Arahkan ke halaman login jika belum login
    header("Location: admin_login.php");
    exit;
}
}

// Fungsi baru: Arahkan ke dashboard jika admin sudah login (Digunakan di admin_login.php)
function redirect_if_logged_in() {
    if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
        header("Location: admin_dashboard.php");
        exit;
    }
}

// Fungsi untuk menampilkan pesan status (dari redirect)
function display_status_message() {
    if (isset($_SESSION['status_message'])) {
        $message = $_SESSION['status_message'];
        $type = $_SESSION['status_type'] ?? 'info'; // Default type: info
        
        // Tentukan kelas CSS berdasarkan tipe
        // Harusnya ada class CSS untuk 'success' di file style.css Anda
        $class = ($type === 'success') ? 'success' : 'error'; 
        
        // Perbaiki pemanggilan display (tergantung style Anda, ini template dasarnya)
        echo "<div class='message-box $class' style='margin-top: 15px;'><i class='fas fa-info-circle'></i> $message</div>";
        
        // Hapus session setelah ditampilkan agar tidak muncul lagi
        unset($_SESSION['status_message']);
        unset($_SESSION['status_type']);
    }
}
?>
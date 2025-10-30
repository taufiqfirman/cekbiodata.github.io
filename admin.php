<?php
// admin.php
session_start(); // Mulai session untuk login
require_once 'config.php';

$message = '';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("location: admin_dashboard.php");
    exit;
}

// Proses login jika ada pengiriman form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $message = "<div class='message error'>Username dan password harus diisi.</div>";
    } else {
        $sql = "SELECT id, username, password FROM admin_users WHERE username = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_username);
            $param_username = $username;

            if ($stmt->execute()) {
                $stmt->store_result();

                if ($stmt->num_rows == 1) {
                    $stmt->bind_result($id, $username_db, $hashed_password_db);
                    if ($stmt->fetch()) {
                        // Verifikasi password (gunakan password_verify untuk keamanan)
                        if (password_verify($password, $hashed_password_db)) {
                            // Password benar, mulai session
                            $_SESSION['loggedin'] = true;
                            $_SESSION['id'] = $id;
                            $_SESSION['username'] = $username_db;

                            header("location: admin_dashboard.php");
                            exit;
                        } else {
                            $message = "<div class='message error'>Password salah.</div>";
                        }
                    }
                } else {
                    $message = "<div class='message error'>Username tidak ditemukan.</div>";
                }
            } else {
                $message = "<div class='message error'>Oops! Terjadi kesalahan.</div>";
            }
            $stmt->close();
        }
    }
}

generate_header("Login Admin - SMKN 7 BALEENDAH");
?>

<div class="section-card">
    <h2>Login Admin</h2>
    <?php echo $message; ?>
    <form action="admin.php" method="post">
        <div class="form-group">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="button">Login</button>
    </form>
</div>

<?php
generate_footer();
?>
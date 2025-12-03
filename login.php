<?php
session_start(); // 1. Tambah ini biar login tersimpan
require 'includes/db.php';

// 2. Logika Login ditaruh DI ATAS sebelum header.php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'fullname' => $user['fullname']
        ];

        if (in_array($user['role'], ['admin', 'superadmin'])) {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: user_dashboard.php');
        }
        exit;
    } else {
        $error = 'Login gagal. Cek kembali username dan password Anda.';
    }
}

// 3. Baru panggil tampilan (header) di sini
require 'includes/header.php'; 
?>

<div class="login-layout">
    <div class="login-card" style="max-width: 450px;">
        <h3>Login Akun</h3>
        <p>Selamat datang kembali! Silakan masuk untuk melanjutkan.</p>
        
        <?php if(!empty($error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <a href="google_oauth/login_google.php" class="btn-google-cta">
            <i data-feather="external-link" style="width: 20px; height: 20px; vertical-align: middle; margin-right: 15px; stroke-width: 2.5px;"></i>
            Login dengan *Google*
        </a>

        <div style="margin: 20px 0; font-size: 0.9em; color: #555;">
            <hr style="width: 40%; display: inline-block; vertical-align: middle;"> ATAU LOGIN MANUAL <hr style="width: 40%; display: inline-block; vertical-align: middle;">
        </div>

        <form method="post" class="form-3d">
            <div class="form-group">
                <label for="username"><i data-feather="at-sign" class="icon-text"></i> Username:</label>
                <input type="text" id="username" name="username" required placeholder="Masukkan username Anda">
            </div>
            <div class="form-group">
                <label for="password"><i data-feather="lock" class="icon-text"></i> Password:</label>
                <input type="password" id="password" name="password" required placeholder="Masukkan password Anda">
            </div>
            <button type="submit"><i data-feather="log-in" style="margin-right: 8px;"></i> Login</button>
        </form>
        
         <div class="login-footer">
            Belum punya akun? <a href="register.php">Daftar di sini</a>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
<?php
// maksi_kongsi/register_oauth.php
require 'includes/db.php';
require 'includes/header.php';
require 'includes/crud_users.php'; 
session_start();

if (!isset($_SESSION['temp_oauth_data'])) {
    header('Location: login.php'); exit;
}

$temp_data = $_SESSION['temp_oauth_data'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id']);
    $phone = trim($_POST['phone']);
    $institution = trim($_POST['institution']);
    $username = $temp_data['username']; 
    
    // NIM tidak wajib, jadi validasi hanya untuk phone dan institution
    if (empty($phone) || empty($institution)) {
        $error = 'Nomor Telepon dan Instansi wajib diisi.';
    } else {
        // Handle duplikasi username (jika username hasil explode email sudah ada)
        $initial_username = $username;
        $counter = 1;
        while (isUsernameExists($username)) {
             $username = $initial_username . $counter;
             $counter++;
        }
        
        $dummy_password_hash = password_hash(uniqid(rand(), true), PASSWORD_DEFAULT);
        
        // Insert user baru
        $stmt = $pdo->prepare('INSERT INTO users (google_id, username, password, role, fullname, email, student_id, phone, institution, internship_location, photo_path, internship_stage, mentor_admin_id) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)');
        
        if ($stmt->execute([
            $temp_data['google_id'],
            $username,
            $dummy_password_hash, 
            'user',
            $temp_data['fullname'],
            $temp_data['email'],
            $student_id,
            $phone,
            $institution,
            'kantor_brpl',
            $temp_data['photo_path'],
            '1_pengajuan_aplikasi'
        ])) {
            // Get ID user yang baru dibuat
            $new_user_id = $pdo->lastInsertId();
            
            // Load helper functions
            require_once 'includes/internship_stages.php';
            
            // Create 9 stages untuk user OAuth
            $stmt_stage = $pdo->prepare("INSERT INTO internship_stage_tracking (user_id, stage_number, status, started_at) VALUES (?, ?, ?, ?)");
            
            // Stage 0 aktif
            $stmt_stage->execute([$new_user_id, 0, 'in_progress', date('Y-m-d H:i:s')]);
            
            // Stage 1-8 locked
            for ($i = 1; $i <= 8; $i++) {
                $stmt_stage->execute([$new_user_id, $i, 'locked', null]);
            }
            
            // Bersihkan sesi sementara & LOGIN OTOMATIS
            unset($_SESSION['temp_oauth_data']);
            
            $_SESSION['user'] = [
                'id' => $new_user_id,
                'username' => $username,
                'role' => 'user',
                'fullname' => $temp_data['fullname']
            ];
            
            // Redirect ke onboarding (bukan user_dashboard!)
            header('Location: onboarding.php'); 
            exit;
        } else {
            $error = 'Gagal menyimpan data ke database. Silakan coba lagi.';
        }
    }
}
?>

<div class="login-layout">
    <div class="login-card">
        <h3>Lengkapi Data Mahasiswa</h3>
        <p>Kami telah mengambil data Anda dari Google. Silakan lengkapi data magang berikut:</p>
        
        <?php if(!empty($error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="post" class="form-3d">
            <div class="form-group">
                <label><i data-feather="user" class="icon-text"></i> Nama Lengkap (dari Google):</label>
                <input value="<?php echo htmlspecialchars($temp_data['fullname']); ?>" disabled>
            </div>
            <div class="form-group">
                <label><i data-feather="mail" class="icon-text"></i> Email (dari Google):</label>
                <input value="<?php echo htmlspecialchars($temp_data['email']); ?>" disabled>
            </div>

            <div class="form-group">
                <label><i data-feather="university" class="icon-text"></i> Nama Instansi (Kampus/Sekolah): <span style="color:red">*</span></label>
                <input name="institution" placeholder="Contoh: Universitas Pendidikan Indonesia" required>
            </div>
            
            <div class="form-group">
                <label><i data-feather="hash" class="icon-text"></i> NIM / Student ID: (Opsional)</label>
                <input name="student_id" placeholder="Bisa dikosongkan jika tidak ada NIM">
            </div>
             <div class="form-group">
                <label><i data-feather="phone" class="icon-text"></i> Nomor Telepon: <span style="color:red">*</span></label>
                <input name="phone" required>
            </div>
            <button type="submit"><i data-feather="check-circle"></i> Selesaikan Registrasi & Mulai Magang</button>
        </form>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start(); 
require_once 'includes/db.php'; 
require_once 'includes/crud_users.php'; 

// --- 1. LOGIKA REGISTER DI ATAS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitasi input dasar
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $student_id = trim($_POST['student_id']); 
    $phone = trim($_POST['phone']);
    $institution = trim($_POST['institution']); 
    // Tambahan: Lokasi Magang
    $internship_location = $_POST['internship_location'] ?? 'kantor_brpl'; 

    if (empty($username) || empty($password) || empty($fullname) || empty($email) || empty($phone) || empty($institution)) {
        $error = 'Data wajib diisi semua kecuali NIM.';
    } else {
        if (isUsernameExists($username)) {
            $error = 'Username sudah digunakan.';
        } else {
            // Panggil createUser dengan parameter lokasi magang
            // Asumsi urutan parameter disesuaikan dengan crud_users.php Anda
            // (username, password, role, fullname, email, student_id, phone, institution, internship_location)
            $success_create = createUser(
                $username, 
                $password, 
                'user', 
                $fullname, 
                $email, 
                $student_id, 
                $phone, 
                $institution,
                $internship_location // Parameter baru
            );

            if ($success_create) {
                $new_user_id = $pdo->lastInsertId();
                
                // Load helper functions stages
                require_once 'includes/internship_stages.php';
                
                try {
                    // --- 2. PERBAIKAN ALUR STAGE ---
                    // Langsung set user ke Stage 1 (Pengajuan Aplikasi) agar dashboard tidak kosong/bingung
                    
                    // A. Update tabel users (Status Utama)
                    $stmt_update = $pdo->prepare("UPDATE users SET internship_stage = '1_pengajuan_aplikasi' WHERE id = ?");
                    $stmt_update->execute([$new_user_id]);

                    // B. Insert Tracking History
                    // Kita mulai tracking dari Stage 1 sebagai 'in_progress'
                    $stmt_stage = $pdo->prepare("INSERT INTO internship_stage_tracking (user_id, stage_number, status, started_at) VALUES (?, ?, ?, ?)");
                    
                    // Stage 1 Aktif
                    $stmt_stage->execute([$new_user_id, 1, 'in_progress', date('Y-m-d H:i:s')]);
                    
                    // Stage 2-8 Locked
                    for ($i = 2; $i <= 8; $i++) {
                        $stmt_stage->execute([$new_user_id, $i, 'locked', null]);
                    }

                } catch (PDOException $e) {
                    error_log("Warning: Failed to set initial stages for user $new_user_id: " . $e->getMessage());
                    // Tetap lanjut login meski log error
                }
                
                // Auto-login user baru
                $_SESSION['user'] = [
                    'id' => $new_user_id,
                    'username' => $username,
                    'role' => 'user',
                    'fullname' => $fullname
                ];
                
                // Redirect ke onboarding untuk tutorial
                header('Location: onboarding.php');
                exit;
            } else {
                $error = 'Gagal menyimpan data ke database.';
            }
        }
    }
}

require_once 'includes/header.php'; 
?>

<div class="login-layout">
    <div class="login-card" style="max-width: 650px;">
        
        <h3 style="margin-bottom: 25px;">Daftar Akun Magang</h3>

        <a href="google_oauth/login_google.php" class="btn-google-cta">
            <i data-feather="external-link" style="width: 20px; height: 20px; vertical-align: middle; margin-right: 15px; stroke-width: 2.5px;"></i>
            Daftar Cepat dengan *Google*
        </a>

        <div style="margin: 20px 0; font-size: 0.9em; color: #555;">
            <hr style="width: 40%; display: inline-block; vertical-align: middle;"> ATAU DAFTAR MANUAL <hr style="width: 40%; display: inline-block; vertical-align: middle;">
        </div>

        <?php if(!empty($error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if(!empty($success)): ?>
            <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if(empty($success)): ?>
        <form method="post" class="form-3d">
            <div class="form-row">
                <div class="form-group">
                    <label><i data-feather="user" class="icon-text"></i> Nama Lengkap: <span style="color:red">*</span></label>
                    <input name="fullname" required placeholder="Contoh: Budi Santoso">
                </div>
                <div class="form-group">
                    <label><i data-feather="mail" class="icon-text"></i> Email: <span style="color:red">*</span></label>
                    <input name="email" type="email" required placeholder="email@universitas.ac.id">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i data-feather="university" class="icon-text"></i> Nama Instansi/Kampus: <span style="color:red">*</span></label>
                    <input name="institution" placeholder="Universitas Pendidikan Indonesia" required>
                </div>
                <div class="form-group">
                    <label><i data-feather="hash" class="icon-text"></i> NIM / Student ID:</label>
                    <input name="student_id" placeholder="Opsional">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label><i data-feather="map-pin" class="icon-text"></i> Rencana Lokasi Magang: <span style="color:red">*</span></label>
                    <select name="internship_location" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
                        <option value="" disabled selected>-- Pilih Lokasi --</option>
                        <option value="kantor_brpl">Kantor BRPL (Administrasi/IT/Umum)</option>
                        <option value="pulau_kongsi">Pulau Kongsi (Lapangan/Riset)</option>
                    </select>
                    <small style="color: #666; font-size: 0.8em;">*Peserta Pulau Kongsi wajib mengurus Surat Jalan nanti.</small>
                </div>
                <div class="form-group">
                    <label><i data-feather="phone" class="icon-text"></i> Nomor Telepon/WA: <span style="color:red">*</span></label>
                    <input name="phone" required placeholder="0812....">
                </div>
            </div>

            <hr style="border-top: 1px solid rgba(0, 90, 156, 0.1);">
            
            <div class="form-row">
                <div class="form-group">
                    <label><i data-feather="at-sign" class="icon-text"></i> Username: <span style="color:red">*</span></label>
                    <input name="username" required placeholder="Buat username unik">
                </div>
                <div class="form-group">
                    <label><i data-feather="lock" class="icon-text"></i> Password: <span style="color:red">*</span></label>
                    <input type="password" name="password" required placeholder="Minimal 6 karakter">
                </div>
            </div>
            <button type="submit"><i data-feather="user-plus" style="margin-right: 8px;"></i> Daftar Sekarang</button>
        </form>
        <?php endif; ?>

        <div class="login-footer">
            Sudah punya akun? <a href="login.php">Login di sini</a>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
<?php
// maksi_kongsi/register_oauth.php
require 'includes/db.php';
require 'includes/header.php';
require 'includes/crud_users.php'; 

// 1. Cek apakah ada data OAuth sementara dari Google
// Jika tidak ada, kembalikan ke halaman login
if (!isset($_SESSION['temp_oauth_data'])) {
    header('Location: login.php'); exit;
}

$temp_data = $_SESSION['temp_oauth_data'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 2. Ambil & Sanitasi Input User
    $student_id = trim($_POST['student_id']);
    $phone = trim($_POST['phone']);
    $institution = trim($_POST['institution']);
    // [BARU] Ambil lokasi magang (Default: Kantor BRPL)
    $internship_location = $_POST['internship_location'] ?? 'kantor_brpl'; 
    $username = $temp_data['username']; 
    
    // 3. Validasi Input Wajib
    if (empty($phone) || empty($institution)) {
        $error = 'Nomor Telepon dan Instansi wajib diisi.';
    } else {
        // 4. Handle Duplikasi Username
        // Jika username dari email google sudah ada, tambahkan angka di belakangnya
        $initial_username = $username;
        $counter = 1;
        while (isUsernameExists($username)) {
             $username = $initial_username . $counter;
             $counter++;
        }
        
        // Buat password dummy yang kuat (karena login via Google)
        $dummy_password_hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        
        // 5. Insert User Baru ke Database
        // Menambahkan internship_location dan set onboarding_completed = 0
        $sql = "INSERT INTO users (
                    google_id, username, password, role, fullname, email, 
                    student_id, phone, institution, internship_location, onboarding_completed
                ) VALUES (?, ?, ?, 'user', ?, ?, ?, ?, ?, ?, 0)";
        
        try {
            $stmt = $pdo->prepare($sql);
            
            if ($stmt->execute([
                $temp_data['google_id'],
                $username,
                $dummy_password_hash,
                $temp_data['fullname'],
                $temp_data['email'],
                $student_id,
                $phone,
                $institution,
                $internship_location
            ])) {
                // 6. Set Session Login & Redirect
                $user_id = $pdo->lastInsertId();
                $_SESSION['user'] = [
                    'id' => $user_id,
                    'username' => $username,
                    'role' => 'user',
                    'fullname' => $temp_data['fullname'],
                    'onboarding_completed' => 0 // Penting untuk trigger tutorial
                ];
                
                // Bersihkan data temporary session
                unset($_SESSION['temp_oauth_data']);
                
                // Arahkan ke onboarding
                header('Location: onboarding.php');
                exit;
            } else {
                $error = 'Gagal mendaftarkan akun. Silakan coba lagi.';
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}
?>

<div class="login-layout">
    <div class="login-card" style="max-width: 550px;">
        <h3>Lengkapi Data Pendaftaran</h3>
        <p>Halo <strong><?php echo htmlspecialchars($temp_data['fullname']); ?></strong>! Sedikit lagi, lengkapi data berikut untuk mulai magang.</p>
        
        <?php if($error): ?>
            <div class="error-message" style="background: #ffebee; color: #c62828; padding: 12px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #ef9a9a; display: flex; align-items: center; gap: 10px;">
                <i data-feather="alert-circle" style="width: 20px;"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="post" class="form-3d">
            <div class="form-row">
                <div class="form-group" style="opacity: 0.7;">
                    <label><i data-feather="user" class="icon-text"></i> Nama Lengkap:</label>
                    <input value="<?php echo htmlspecialchars($temp_data['fullname']); ?>" disabled style="background: #f9f9f9; cursor: not-allowed;">
                </div>
                <div class="form-group" style="opacity: 0.7;">
                    <label><i data-feather="mail" class="icon-text"></i> Email:</label>
                    <input value="<?php echo htmlspecialchars($temp_data['email']); ?>" disabled style="background: #f9f9f9; cursor: not-allowed;">
                </div>
            </div>

            <hr style="border-top: 1px dashed #ddd; margin: 20px 0;">

            <div class="form-group">
                <label><i data-feather="university" class="icon-text"></i> Instansi (Kampus/Sekolah): <span style="color:red">*</span></label>
                <input name="institution" placeholder="Contoh: Universitas Pendidikan Indonesia" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i data-feather="hash" class="icon-text"></i> NIM / ID: <small style="color:#888">(Opsional)</small></label>
                    <input name="student_id" placeholder="NIM / NISN">
                </div>
                 <div class="form-group">
                    <label><i data-feather="phone" class="icon-text"></i> No. HP / WA: <span style="color:red">*</span></label>
                    <input name="phone" required placeholder="0812....">
                </div>
            </div>

            <div class="form-group" style="background: #e3f2fd; padding: 15px; border-radius: 10px; border: 1px solid #90caf9; margin-top: 15px;">
                <label style="color: #0d47a1; font-weight: bold; margin-bottom: 8px; display: block;">
                    <i data-feather="map-pin" class="icon-text"></i> Pilih Lokasi Magang: <span style="color:red">*</span>
                </label>
                <select name="internship_location" style="width: 100%; padding: 12px; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem;" required>
                    <option value="kantor_brpl">🏢 Kantor BRPL (Administrasi/Umum)</option>
                    <option value="pulau_kongsi">🏝️ Pulau Kongsi (Lapangan/Riset)</option>
                </select>
                <small style="display: block; margin-top: 8px; color: #555; font-size: 0.9em; line-height: 1.4;">
                    <i data-feather="info" style="width:12px; vertical-align:middle;"></i> 
                    Pastikan pilihan sesuai rencana. Peserta <strong>Pulau Kongsi</strong> wajib mengurus Surat Jalan di tahap selanjutnya.
                </small>
            </div>

            <button type="submit" style="margin-top: 25px; width: 100%; padding: 14px; font-size: 1.1rem;">
                <i data-feather="check-circle" style="margin-right: 8px;"></i> Selesaikan & Mulai Magang
            </button>
        </form>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
<?php
// maksi_kongsi/user_dashboard.php
require_once 'includes/db.php'; 
require_once 'includes/header.php'; 
require_once 'includes/crud_projects.php'; 
require_once 'includes/crud_users.php'; 

// 1. Cek Sesi Login
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
$user_id = $_SESSION['user']['id'];

// 2. Ambil Data User Terbaru
$user = getUserDetails($user_id); 

// --- [PERBAIKAN UTAMA: CEK ONBOARDING LIVE DARI DB] ---
// Kita query manual ke database untuk memastikan status 'onboarding_completed' paling update.
// Ini mencegah looping redirect jika getUserDetails() masih menyimpan data lama/cache.
$stmt_check = $pdo->prepare("SELECT onboarding_completed, internship_stage FROM users WHERE id = ?");
$stmt_check->execute([$user_id]);
$real_data = $stmt_check->fetch(PDO::FETCH_ASSOC);

// [FIX] Cast explicit ke integer untuk perbandingan yang benar
$real_status = (int)$real_data['onboarding_completed'];

// Update variabel lokal user agar sinkron dengan database
$user['onboarding_completed'] = $real_status;
$user['internship_stage'] = $real_data['internship_stage'];

// ====================================================================
// [FIX PROFILE] AUTO-FILL DEFAULT VALUES UNTUK MENCEGAH ERROR
// ====================================================================
// Jika fullname kosong, coba ambil dari Google atau gunakan default
if (empty($user['fullname']) || trim($user['fullname']) === '') {
    // Cek apakah ada data Google di session
    if (isset($_SESSION['google_user']) && !empty($_SESSION['google_user']['name'])) {
        $user['fullname'] = $_SESSION['google_user']['name'];
        
        // Update ke database agar permanen
        try {
            $stmt_update = $pdo->prepare("UPDATE users SET fullname = ? WHERE id = ?");
            $stmt_update->execute([$user['fullname'], $user_id]);
        } catch (Exception $e) {
            // Silent fail, tidak perlu error message
        }
    } else {
        // Fallback: gunakan username atau email sebagai display name
        if (!empty($user['username'])) {
            $user['fullname'] = ucwords(str_replace(['_', '.'], ' ', $user['username']));
        } elseif (!empty($user['email'])) {
            $user['fullname'] = ucfirst(explode('@', $user['email'])[0]);
        } else {
            $user['fullname'] = 'Peserta Magang';
        }
    }
}

// Pastikan email selalu ada
if (empty($user['email']) || trim($user['email']) === '') {
    if (isset($_SESSION['google_user']) && !empty($_SESSION['google_user']['email'])) {
        $user['email'] = $_SESSION['google_user']['email'];
    } else {
        $user['email'] = 'user' . $user_id . '@maksi.kongsi';
    }
}

// Pastikan username selalu ada
if (empty($user['username']) || trim($user['username']) === '') {
    if (!empty($user['email'])) {
        $user['username'] = explode('@', $user['email'])[0];
    } else {
        $user['username'] = 'user' . $user_id;
    }
}

// Default institution jika kosong
if (empty($user['institution']) || trim($user['institution']) === '') {
    $user['institution'] = '-';
}

// Default photo jika kosong atau tidak valid
if (empty($user['photo_path']) || trim($user['photo_path']) === '') {
    // Cek apakah ada foto dari Google
    if (isset($_SESSION['google_user']) && !empty($_SESSION['google_user']['picture'])) {
        $user['photo_path'] = $_SESSION['google_user']['picture'];
    } else {
        // Generate default avatar dengan initial
        $initial = substr(strtoupper($user['fullname']), 0, 1);
        $user['photo_path'] = 'https://ui-avatars.com/api/?name=' . urlencode($user['fullname']) . '&size=200&background=005A9C&color=ffffff&bold=true';
    }
}

// Logika Redirect: Hanya lempar ke onboarding jika status DB benar-benar 0 (belum selesai)
// Pengecualian: Jika user sudah di tahap '8_selesai' (alumni/lama), biarkan masuk.
// [FIX] Gunakan strict equality (===) bukan loose equality (==)
if ($real_status === 0 && $user['internship_stage'] !== '8_selesai') {
    // Gunakan Javascript replace agar history browser bersih dan tidak bisa di-back
    echo "<script>window.location.replace('onboarding.php');</script>";
    exit;
}

$current_stage = $user['internship_stage'];
$all_stages = getAllStages();
$submissions = getUserSubmissions($user_id);
// Default ke kantor_brpl jika data kosong (backward compatibility)
$internship_location = $user['internship_location'] ?? 'kantor_brpl'; 

// --- UTILITY UNTUK JADWAL ---
$seminar_date_admin = $user['seminar_date'] ?? null;
$seminar_info_admin = $user['seminar_info'] ?? null;
$pembekalan_date_admin = $user['pembekalan_date'] ?? null;
$pembekalan_info_admin = $user['pembekalan_info'] ?? null;

// --- CEK STATUS BUKTI PEMBEKALAN ---
$bukti_pembekalan_status = null;
foreach ($submissions as $sub) {
    if ($sub['submission_type'] === 'bukti_pembekalan') {
        $bukti_pembekalan_status = $sub['status']; // submitted, approved, rejected
        break;
    }
}

// --- UTILITY UNTUK PESAN DASHBOARD ---
$error_msg = '';
$message = '';

if (isset($_GET['error'])) {
    $error_msg = htmlspecialchars(urldecode($_GET['error']));
}

if (isset($_GET['status']) && $_GET['status'] === 'photo_updated') {
    $message = 'Foto profil berhasil diperbarui!';
} 

if (isset($_GET['status']) && $_GET['status'] === 'submission_success') { 
    $message = 'Dokumen berhasil dikirim dan menunggu verifikasi Admin!';
} 

// --- LOGIKA POST (HANDLE UPLOAD & SUBMISSION) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // --- FUNGSI UTILITY UPLOAD FILE ---
    function handleFileUpload($file_input_name, &$error_msg) {
        if (!empty($_FILES[$file_input_name]['name'])) {
            $uploadDir = __DIR__ . '/assets/uploads/'; 
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $file = $_FILES[$file_input_name];
            $tmp = $file['tmp_name'];
            $orig = basename($file['name']);
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            $allowed_ext = ['pdf', 'doc', 'docx', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'ppt', 'pptx'];
            $maxSize = 1024 * 1024 * 1024; // 1GB (1000MB)
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error_msg = 'Terjadi error saat upload file. Kode: ' . $file['error']; 
                return null;
            }
            if (!in_array($ext, $allowed_ext)) {
                $error_msg = 'Tipe file tidak diizinkan. Hanya file dokumen atau gambar.'; 
                return null;
            } elseif ($file['size'] > $maxSize) {
                $error_msg = 'File terlalu besar. Maksimal 1GB (1000MB).'; 
                return null;
            } else {
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.\-]/', '_', $orig);
                $destination = $uploadDir . $fileName;
                
                if (move_uploaded_file($tmp, $destination)) {
                    return '/maksi_kongsi/assets/uploads/' . $fileName; 
                } else {
                    $error_msg = 'Gagal memindahkan file yang diunggah. Cek izin folder server.'; 
                    return null;
                }
            }
        }
        return null; 
    }
    
    // --- SUBMIT BUKTI PEMBEKALAN ---
    if ($action === 'submit_bukti_pembekalan') {
        if ($current_stage !== '3_pembekalan') {
             $error_msg = 'Aksi tidak valid untuk tahap saat ini.';
        } else {
            global $pdo;
            $stmt_cek = $pdo->prepare("SELECT COUNT(*) FROM internship_submissions WHERE user_id = ? AND submission_type = 'bukti_pembekalan' AND status != 'rejected'");
            $stmt_cek->execute([$user_id]);
            
            if ($stmt_cek->fetchColumn() > 0) {
                 $error_msg = 'Anda sudah mengirim bukti kehadiran. Tunggu verifikasi admin.';
            } else {
                $final_file_path = handleFileUpload('file_bukti_pembekalan', $error_msg);
                
                if (empty($error_msg) && $final_file_path) {
                    if (createSubmission($user_id, 'bukti_pembekalan', 'Bukti Kehadiran Pembekalan', $final_file_path, null)) {
                        header('Location: user_dashboard.php?status=submission_success'); 
                        exit;
                    } else { 
                        $error_msg = 'Gagal menyimpan bukti ke database.'; 
                    }
                } elseif (empty($final_file_path) && empty($error_msg)) {
                    $error_msg = 'Wajib melampirkan file foto/sertifikat/screenshot.';
                }
            }
        }
    }
    
    // --- Laporan Berkala (Tahap 5) ---
    elseif ($action === 'submit_laporan_berkala') {
        $title = trim($_POST['title']);
        $final_file_path = null; $final_external_link = null;
        
        if (empty($title)) { $error_msg = 'Judul laporan berkala wajib diisi.'; }
        
        if (empty($error_msg) && !empty(trim($_POST['content_link']))) {
            $content_link_input = trim($_POST['content_link']);
            if (filter_var($content_link_input, FILTER_VALIDATE_URL)) {
                $final_external_link = $content_link_input;
            } else { $error_msg = 'Link URL yang Anda masukkan tidak valid.'; }
        }
        
        if (empty($error_msg)) { 
            $final_file_path = handleFileUpload('file_upload_berkala', $error_msg); 
        }
        
        if (empty($error_msg) && empty($final_file_path) && empty($final_external_link)) {
             $error_msg = 'Harap unggah file ATAU masukkan link. Keduanya tidak boleh kosong.';
        }
        
        if (empty($error_msg)) {
            if (createSubmission($user_id, 'laporan_berkala', $title, $final_file_path, $final_external_link)) {
                header('Location: user_dashboard.php?status=submission_success'); 
                exit;
            } else { 
                $error_msg = 'Gagal menyimpan laporan ke database. Cek log server atau hubungi admin.'; 
            }
        }
    }
    
    // --- Draft Seminar (Tahap 5/6) ---
    elseif ($action === 'submit_draft_seminar') {
        $submission_type = 'draft_laporan_seminar';
        $title = null; $final_file_path = null; $final_external_link = null;
        
        if (empty($error_msg) && !empty(trim($_POST['content_link']))) {
            $content_link_input = trim($_POST['content_link']);
            if (filter_var($content_link_input, FILTER_VALIDATE_URL)) {
                $final_external_link = $content_link_input;
            } else { $error_msg = 'Link URL yang Anda masukkan tidak valid.'; }
        }
        
        if (empty($error_msg)) { 
            $final_file_path = handleFileUpload('file_upload_seminar', $error_msg); 
        }
        
        if (empty($error_msg) && empty($final_file_path) && empty($final_external_link)) {
             $error_msg = 'Harap unggah file ATAU masukkan link untuk draft seminar.';
        }
        
        if (empty($error_msg)) {
            if (createSubmission($user_id, $submission_type, $title, $final_file_path, $final_external_link)) {
                header('Location: user_dashboard.php?status=submission_success'); 
                exit;
            } else { 
                $error_msg = 'Gagal menyimpan draft seminar.'; 
            }
        }
    }
    
    // --- Laporan Akhir (Tahap 7) ---
    elseif ($action === 'submit_file') {
        $submission_type = $_POST['submission_type']; 
        
        if ($submission_type === 'laporan_akhir') {
            $allowed_stages = ['7_dokumen_akhir'];
            
            if (!in_array($current_stage, $allowed_stages)) {
                 $error_msg = 'Anda tidak diizinkan mengunggah file di tahap ini.';
            } elseif (empty($_FILES['file_upload_akhir']['name'])) {
                 $error_msg = 'Mohon pilih file untuk diunggah.';
            } else {
                $final_file_path = handleFileUpload('file_upload_akhir', $error_msg);
                
                if (empty($error_msg) && $final_file_path) {
                    if (createSubmission($user_id, $submission_type, null, $final_file_path, null)) {
                        header('Location: user_dashboard.php?status=submission_success'); 
                        exit;
                    } else { 
                        $error_msg = 'Gagal menyimpan laporan akhir.'; 
                    }
                }
            }
        } else {
            $error_msg = 'Aksi pengajuan file tidak valid.';
        }
    }
    
    // --- Aplikasi Proposal & Video Testimoni (Tahap 1 & 7) ---
    elseif ($action === 'submit_link') {
        $submission_type = $_POST['submission_type'];
        $content_link = trim($_POST['content_link']);
        
        if (empty($content_link)) {
            $error_msg = 'Link tidak boleh kosong.';
        } elseif (!filter_var($content_link, FILTER_VALIDATE_URL)) {
             $error_msg = 'Format link tidak valid (harus diawali http:// atau https://).';
        } else {
            if ($submission_type === 'aplikasi_proposal' && $current_stage === '1_pengajuan_aplikasi') {
                if (createSubmission($user_id, $submission_type, null, null, $content_link)) {
                    header('Location: user_dashboard.php?status=submission_success'); 
                    exit;
                } else { $error_msg = 'Gagal menyimpan. Anda sudah memiliki pengajuan proposal yang sedang direview.'; }
                
            } elseif ($submission_type === 'video_testimoni' && $current_stage === '7_dokumen_akhir') {
                 if (createSubmission($user_id, $submission_type, null, null, $content_link)) {
                    header('Location: user_dashboard.php?status=submission_success'); 
                    exit;
                } else { $error_msg = 'Gagal menyimpan video testimoni.'; }
                
            } else {
                $error_msg = 'Anda tidak diizinkan mengajukan link saat ini.';
            }
        }
    }
    
    // Redirect balik dengan error jika ada
    if ($error_msg) {
        header('Location: user_dashboard.php?error=' . urlencode($error_msg));
        exit;
    }
}

$stage_keys = array_keys($all_stages);
$current_stage_index = array_search($current_stage, $stage_keys);

$stage_icons = [
    '1_pengajuan_aplikasi'      => 'file-plus',
    '2_penerbitan_persetujuan'  => 'mail',
    '3_pembekalan'              => 'mic',
    '4_penerbitan_surat_jalan'  => 'navigation',
    '5_pelaksanaan_magang'      => 'play-circle',
    '6_seminar_hasil'           => 'bar-chart-2',
    '7_dokumen_akhir'           => 'upload-cloud',
    '8_selesai'                 => 'award' 
];

$stage_labels_short = [
    '1_pengajuan_aplikasi'      => 'Pengajuan Proposal',
    '2_penerbitan_persetujuan'  => 'Persetujuan Terbit',
    '3_pembekalan'              => 'Pembekalan',
    '4_penerbitan_surat_jalan'  => 'Surat Jalan',
    '5_pelaksanaan_magang'      => 'Pelaksanaan Magang',
    '6_seminar_hasil'           => 'Seminar Hasil',
    '7_dokumen_akhir'           => 'Dokumen Akhir',
    '8_selesai'                 => 'Selesai Magang'
];

$stage_descriptions = [
    '1_pengajuan_aplikasi'      => 'Anda mengajukan proposal dan dokumen pendukung. Admin akan mereview pengajuan Anda.',
    '2_penerbitan_persetujuan'  => 'Admin sedang meninjau proposal Anda dan akan segera menerbitkan surat persetujuan atau penolakan.',
    '3_pembekalan'              => 'Anda dijadwalkan untuk sesi pembekalan. Wajib mengunggah bukti kehadiran untuk lanjut.',
    '4_penerbitan_surat_jalan'  => 'Admin sedang mempersiapkan surat jalan Anda sebagai izin resmi untuk memulai magang di lokasi.',
    '5_pelaksanaan_magang'      => 'Anda sedang dalam masa pelaksanaan magang. Jangan lupa untuk mengirim laporan berkala.',
    '6_seminar_hasil'           => 'Draft laporan Anda telah disetujui. Admin akan segera menjadwalkan seminar hasil magang Anda.',
    '7_dokumen_akhir'           => 'Unggah laporan akhir (final) dan video testimoni Anda untuk menyelesaikan proses magang.',
    '8_selesai'                 => 'Selamat! Anda telah menyelesaikan semua tahapan. Sertifikat kelulusan dapat diunduh di "Riwayat Aktivitas & Arsip".'
];

$submissions_by_type = [];
foreach ($submissions as $sub) {
    $submissions_by_type[$sub['submission_type']][] = $sub;
}

?>

<main class="app-layout">
    <aside class="app-sidebar">
        
        <div class="sidebar-menu-top" style="margin-bottom: 20px;">
            <a href="onboarding.php?view=tutorial" class="btn-tutorial" style="
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                padding: 12px 20px;
                background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
                color: #333;
                text-decoration: none;
                border-radius: 12px;
                font-weight: 600;
                font-size: 1rem;
                transition: all 0.3s ease;
                box-shadow: 0 4px 15px rgba(255, 165, 0, 0.3);
            " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(255, 165, 0, 0.4)';" 
               onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(255, 165, 0, 0.3)';">
                <i data-feather="book-open" style="width: 20px; height: 20px;"></i>
                Tutorial & Panduan
                <?php if (!$user['onboarding_completed']): ?>
                    <span style="background: #ff4444; color: white; padding: 3px 10px; border-radius: 12px; font-size: 0.7rem; font-weight: bold; margin-left: 8px; animation: pulse 1.5s infinite;">BARU</span>
                <?php endif; ?>
            </a>
        </div>
        
        <div class="sidebar-card text-center">
            <?php
            // [FIX PROFILE] Photo handling dengan fallback robust
            $photo_src = $user['photo_path'];
            $photo_url = '';
            
            // Determine photo URL dengan prioritas:
            // 1. URL eksternal (Google, dll)
            // 2. File lokal di uploads
            // 3. Default avatar generator
            if (!empty($photo_src) && filter_var($photo_src, FILTER_VALIDATE_URL)) {
                // External URL (Google, dll)
                $photo_url = htmlspecialchars($photo_src);
            } elseif (!empty($photo_src) && $photo_src !== 'default.png') {
                // Local file
                $photo_url = '/maksi_kongsi/assets/uploads/photos/' . htmlspecialchars($photo_src);
            } else {
                // Default: generate avatar dengan initial nama
                $initial = substr(strtoupper($user['fullname']), 0, 1);
                $photo_url = 'https://ui-avatars.com/api/?name=' . urlencode($user['fullname']) . '&size=200&background=005A9C&color=ffffff&bold=true';
            }
            
            if(isset($_GET['status']) && $_GET['status'] === 'photo_updated'): ?>
                <div class="success-message" style="margin-bottom: 10px;">Foto profil berhasil diperbarui!</div>
            <?php elseif(isset($_GET['error'])): ?>
                <div class="error-message" style="margin-bottom: 10px;"><?php echo htmlspecialchars(urldecode($_GET['error'])); ?></div>
            <?php endif; ?>
            
            <a href="#photo-modal" class="profile-photo-link">
                <img src="<?php echo $photo_url; ?>" 
                     alt="Foto Profil <?php echo htmlspecialchars($user['fullname']); ?>" 
                     class="profile-photo" 
                     onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($user['fullname']); ?>&size=200&background=005A9C&color=ffffff&bold=true';"
                     style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid #005A9C; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
            </a>
            <form id="photo-upload-form" action="upload_photo.php" method="post" enctype="multipart/form-data" style="margin-top: 15px;">
                <label for="profile-photo-input" class="profile-upload-label" style="
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    padding: 8px 16px;
                    background: #005A9C;
                    color: white;
                    border-radius: 20px;
                    cursor: pointer;
                    font-size: 0.9rem;
                    font-weight: 600;
                    transition: all 0.3s ease;
                " onmouseover="this.style.background='#004080'" onmouseout="this.style.background='#005A9C'">
                    <i data-feather="camera" style="width: 16px; height: 16px;"></i> Ganti Foto
                </label>
                <input type="file" name="profile_photo" id="profile-photo-input" accept="image/*" onchange="this.form.submit();" style="display: none;">
            </form>
            
            <h4 style="margin-top: 15px; color: #005A9C; font-size: 1.3rem;">
                <?php echo htmlspecialchars($user['fullname']); ?>
            </h4>
            <p style="color: #666; font-size: 0.9rem; margin: 5px 0;">
                <?php echo htmlspecialchars($user['email']); ?>
            </p>
            <p style="color: #888; font-size: 0.85rem;">
                @<?php echo htmlspecialchars($user['username']); ?>
            </p>
            <hr style="margin: 15px 0; border: none; border-top: 1px solid #e0e0e0;">
            <p style="margin: 8px 0;">
                <strong style="color: #005A9C;">Instansi:</strong> 
                <span style="color: #666;"><?php echo htmlspecialchars($user['institution']); ?></span>
            </p>
            <p style="margin: 8px 0;">
                <strong style="color: #005A9C;">Lokasi Magang:</strong> 
                <span style="color: #666;"><?php echo $internship_location === 'pulau_kongsi' ? 'Pulau Kongsi' : 'Kantor BRPL'; ?></span>
            </p>
        </div>
        
        <div class="content-card" id="riwayat-card">
            <h3><i data-feather="archive" class="icon-title"></i> Riwayat Aktivitas & Arsip</h3>
            <p style="font-size: 0.9em; margin-top: -10px;">Seluruh riwayat pengajuan Anda dan dokumen dari admin, diurutkan per tahapan.</p>
            
            <ul class="modern-timeline">
                <?php 
                $has_activity = false;
                foreach ($all_stages as $stage_key => $stage_data):
                    $stage_index = array_search($stage_key, $stage_keys);
                    
                    $status_class = 'locked';
                    // --- Logika Bypass Surat Jalan untuk Kantor BRPL ---
                    if ($stage_key === '4_penerbitan_surat_jalan' && $internship_location === 'kantor_brpl' && $current_stage_index > $stage_index) {
                         $status_class = 'completed';
                    } elseif ($stage_index < $current_stage_index) {
                        $status_class = 'completed';
                    } elseif ($stage_key === $current_stage) {
                        $status_class = 'active';
                    }

                    $docs_in_stage = [];
                    
                    switch ($stage_key) {
                        case '1_pengajuan_aplikasi':
                            if (!empty($submissions_by_type['aplikasi_proposal'])) {
                                foreach($submissions_by_type['aplikasi_proposal'] as $sub) $docs_in_stage[] = $sub;
                            }
                            break;
                        case '2_penerbitan_persetujuan':
                            if (!empty($user['approval_letter_link'])) $docs_in_stage[] = ['source' => 'admin', 'title' => 'Surat Persetujuan', 'link' => $user['approval_letter_link']];
                            break;
                        case '3_pembekalan':
                            if (!empty($pembekalan_date_admin)) $docs_in_stage[] = ['source' => 'admin', 'title' => 'Jadwal Pembekalan', 'link' => date('d M Y H:i', strtotime($pembekalan_date_admin)), 'is_date' => true];
                            if (!empty($pembekalan_info_admin)) $docs_in_stage[] = ['source' => 'admin', 'title' => 'Link/Info Pembekalan', 'link' => $pembekalan_info_admin, 'is_date' => false];
                            // Tampilkan bukti pembekalan di history
                            if (!empty($submissions_by_type['bukti_pembekalan'])) {
                                foreach($submissions_by_type['bukti_pembekalan'] as $sub) $docs_in_stage[] = $sub;
                            }
                            break;
                        case '4_penerbitan_surat_jalan':
                            if ($internship_location === 'pulau_kongsi' && !empty($user['surat_jalan_link'])) {
                                $docs_in_stage[] = ['source' => 'admin', 'title' => 'Surat Jalan', 'link' => $user['surat_jalan_link']];
                            } elseif ($internship_location === 'kantor_brpl' && ($status_class === 'completed' || $status_class === 'active')) {
                                $docs_in_stage[] = ['source' => 'system', 'title' => 'Surat Jalan Dikecualikan', 'link' => '#', 'is_date' => false];
                            }
                            break;
                        case '5_pelaksanaan_magang':
                            if (!empty($submissions_by_type['laporan_berkala'])) {
                                foreach($submissions_by_type['laporan_berkala'] as $sub) $docs_in_stage[] = $sub;
                            }
                            break;
                        case '6_seminar_hasil':
                            if (!empty($seminar_date_admin)) $docs_in_stage[] = ['source' => 'admin', 'title' => 'Jadwal Seminar Hasil', 'link' => date('d M Y H:i', strtotime($seminar_date_admin)), 'is_date' => true];
                            if (!empty($seminar_info_admin)) $docs_in_stage[] = ['source' => 'admin', 'title' => 'Link/Info Seminar', 'link' => $seminar_info_admin, 'is_date' => false];
                            if (!empty($submissions_by_type['draft_laporan_seminar'])) {
                                foreach($submissions_by_type['draft_laporan_seminar'] as $sub) $docs_in_stage[] = $sub;
                            }
                            break;
                        case '7_dokumen_akhir':
                            if (!empty($submissions_by_type['laporan_akhir'])) $docs_in_stage[] = $submissions_by_type['laporan_akhir'][0];
                            if (!empty($submissions_by_type['video_testimoni'])) $docs_in_stage[] = $submissions_by_type['video_testimoni'][0];
                            break;
                        case '8_selesai':
                            if (!empty($user['certificate_link'])) $docs_in_stage[] = ['source' => 'admin', 'title' => 'Sertifikat Kelulusan', 'link' => $user['certificate_link']];
                            break;
                    }

                    // Render hanya jika ada activity atau sedang active
                    if (empty($docs_in_stage) && $status_class !== 'active') {
                        if ($stage_key === '4_penerbitan_surat_jalan' && $internship_location === 'kantor_brpl') {
                            continue;
                        }
                        if($status_class === 'locked' && $stage_key === '1_pengajuan_aplikasi' && empty($submissions_by_type['aplikasi_proposal'])) {
                            // Stage 1 special case
                        } else {
                            continue;
                        }
                    }
                    
                    $has_activity = true;
                    $stage_label = $stage_labels_short[$stage_key] ?? 'Tahap Tidak Dikenal';
                    $stage_icon = $status_class === 'completed' ? 'check' : ($stage_icons[$stage_key] ?? 'circle');
                ?>
                <!-- ID untuk scroll target spesifik -->
                <li class="timeline-stage-item <?php echo $status_class; ?>" id="history-<?php echo $stage_key; ?>">
                    <div class="timeline-header">
                        <div class="timeline-icon"><i data-feather="<?php echo $stage_icon; ?>"></i></div>
                        <h4><?php echo htmlspecialchars($stage_label); ?></h4>
                    </div>
                    
                    <ul class="timeline-doc-list">
                        <?php if(empty($docs_in_stage) && ($status_class === 'active')): ?>
                            <li class="timeline-doc-item pending">
                                <span>
                                    <i data-feather="clock"></i>
                                    <div class="doc-details">
                                        <strong>Menunggu proses...</strong>
                                        <small>Tugas Anda ada di card "Tugas Anda Berikutnya"</small>
                                    </div>
                                </span>
                            </li>
                        <?php endif; ?>

                        <?php foreach($docs_in_stage as $doc): ?>
                            <?php 
                            if (isset($doc['source']) && ($doc['source'] === 'admin' || $doc['source'] === 'system')): 
                                $is_url = filter_var($doc['link'], FILTER_VALIDATE_URL);
                                $admin_icon = isset($doc['is_date']) && $doc['is_date'] ? 'calendar' : ($is_url ? 'download' : 'info');
                                $doc_link = $is_url ? htmlspecialchars($doc['link']) : '#';
                            ?>
                                <li class="timeline-doc-item from-admin">
                                    <a href="<?php echo $doc_link; ?>" <?php if($is_url) echo 'target="_blank"'; ?>>
                                        <i data-feather="<?php echo $admin_icon; ?>"></i>
                                        <div class="doc-details">
                                            <strong><?php echo htmlspecialchars($doc['title']); ?></strong>
                                            <small><?php echo isset($doc['is_date']) && $doc['is_date'] ? 'Waktu' : ($doc['source']==='system'?'Info Sistem':'Info Admin'); ?></small>
                                        </div>
                                    </a>
                                </li>

                            <?php else: ?>
                                <li class="timeline-doc-item from-user">
                                    <?php $doc_url = htmlspecialchars($doc['file_path'] ?: $doc['content_link']); ?>
                                    <a href="<?php echo $doc_url; ?>" target="_blank" style="display: flex; align-items: flex-start; gap: 15px; padding: 12px 15px; border-radius: 10px; background: rgba(255, 255, 255, 0.8); border: 1px solid rgba(0, 0, 0, 0.05); text-decoration: none; color: inherit; transition: all 0.2s ease;">
                                        <i data-feather="<?php echo $doc['file_path'] ? 'file-text' : 'link'; ?>" style="flex-shrink: 0; color: var(--secondary-color);"></i>
                                        <div class="doc-details" style="flex-grow: 1;">
                                            <strong><?php echo htmlspecialchars($doc['title'] ?: ucfirst(str_replace('_', ' ', $doc['submission_type']))); ?></strong>
                                            <small style="color: #555;">Diajukan: <?php echo date('d/m/y', strtotime($doc['submitted_at'])); ?></small>
                                            
                                            <?php
                                                $status = htmlspecialchars($doc['status']);
                                                $bg = $status==='approved'?'#28a745':($status==='rejected'?'#dc3545':'#ffc107');
                                                $fg = $status==='in_review'?'#333':'#fff';
                                            ?>
                                            <span style="font-weight: bold; display: inline-block; padding: 2px 8px; font-size: 0.7em; border-radius: 4px; color: <?php echo $fg; ?>; background-color: <?php echo $bg; ?>; margin-top: 5px;">
                                                <?php echo ucfirst($status); ?>
                                            </span>
                                            
                                            <?php if(!empty($doc['admin_notes'])): ?>
                                                <small style="display:block; margin-top: 5px; color: #d63384; font-style: italic;">Note: <?php echo htmlspecialchars($doc['admin_notes']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <i data-feather="external-link" style="width: 16px; height: 16px; margin-left: auto;"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </aside>

    <section class="app-main-content">
        
        <div class="content-card card-hoverable">
            <h3><i data-feather="list" style="width:20px;height:20px;"></i> Alur Progress Magang</h3>
            <p style="font-size:0.9rem; color:#666; margin-top:-10px; margin-bottom:20px;">
                Klik pada tahapan untuk melihat detail tugas. 
                <span style="color:#28a745;">✓ Selesai</span> | 
                <span style="color:#005A9C;">● Aktif</span> | 
                <span style="color:#ccc;">🔒 Terkunci</span>
            </p>
            <ul class="stepper-static-container">
                <?php 
                foreach ($all_stages as $key => $stage_data): 
                    $stage_map_index = array_search($key, $stage_keys);
                    $status_class = 'locked'; 
                    $is_clickable = false;
                    $click_action = '';
                    
                    if ($key === $current_stage) {
                        $status_class = 'active'; 
                        $is_clickable = true;
                        $click_action = "onclick=\"scrollToTask(); return false;\"";
                    } elseif ($stage_map_index < $current_stage_index) {
                        $status_class = 'completed'; 
                        $is_clickable = true;
                        // Scroll ke riwayat untuk review
                        $click_action = "onclick=\"scrollToHistory('$key'); return false;\"";
                    } else {
                        $status_class = 'locked';
                        $is_clickable = false;
                        $click_action = "onclick=\"showLockedMessage('$key'); return false;\"";
                    }
                    
                    // Bypass visual khusus Surat Jalan Kantor BRPL
                    if ($key === '4_penerbitan_surat_jalan' && $internship_location === 'kantor_brpl') { 
                         if ($current_stage_index >= 3) {
                             $status_class = 'completed';
                             $is_clickable = true;
                             $click_action = "onclick=\"showBypassMessage(); return false;\"";
                         }
                    }
                    
                    // Visual fix: Pembekalan tidak centang hijau jika belum approved
                    if ($key === '3_pembekalan' && $status_class === 'completed' && $bukti_pembekalan_status !== 'approved' && $current_stage === '3_pembekalan') {
                        $status_class = 'active'; 
                    }
                    
                    $label = $stage_labels_short[$key] ?? $stage_data['label'];
                    $description = $stage_descriptions[$key] ?? 'Tidak ada deskripsi.';
                    
                    if ($key === '4_penerbitan_surat_jalan' && $internship_location === 'kantor_brpl') {
                        $description = 'Tahap ini dilewati otomatis (Lokasi: Kantor BRPL).';
                    }
                    
                    $icon = $status_class === 'completed' ? 'check' : ($stage_icons[$key] ?? 'circle');
                    
                    // Tambahkan cursor pointer untuk yang clickable
                    $cursor_style = $is_clickable ? 'cursor: pointer;' : 'cursor: not-allowed; opacity: 0.6;';
                    $hover_class = $is_clickable ? 'stage-clickable' : '';
                ?>
                <li class="stepper-static-item <?php echo $status_class; ?> <?php echo $hover_class; ?>" 
                    <?php echo $click_action; ?>
                    style="<?php echo $cursor_style; ?> transition: all 0.3s ease;"
                    title="<?php echo $is_clickable ? 'Klik untuk lihat detail' : 'Tahap ini belum tersedia'; ?>">
                    <div class="stepper-static-icon">
                        <i data-feather="<?php echo $icon; ?>"></i>
                    </div>
                    <div class="stepper-static-label">
                        <strong><?php echo htmlspecialchars($label); ?></strong>
                        <p><?php echo htmlspecialchars($description); ?></p>
                        <?php if ($status_class === 'completed'): ?>
                            <small style="color: #28a745; font-weight: 600; margin-top: 5px; display: block;">
                                <i data-feather="check-circle" style="width:14px;height:14px;"></i> Sudah Selesai - Klik untuk review
                            </small>
                        <?php elseif ($status_class === 'active'): ?>
                            <small style="color: #005A9C; font-weight: 600; margin-top: 5px; display: block;">
                                <i data-feather="arrow-down-circle" style="width:14px;height:14px;"></i> Tahap Aktif - Klik untuk lihat tugas
                            </small>
                        <?php else: ?>
                            <small style="color: #999; margin-top: 5px; display: block;">
                                <i data-feather="lock" style="width:14px;height:14px;"></i> Belum tersedia
                            </small>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        
        <div class="content-card card-hoverable" id="task-card">
            <h3><i data-feather="edit-3" class="icon-title"></i> Tugas Anda Berikutnya</h3>
            <?php if(!empty($error_msg)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error_msg); ?></div>
            <?php endif; ?>
            <?php 
            if(!empty($message) && isset($_GET['status']) && $_GET['status'] === 'submission_success'): ?>
                 <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php 
            // PREPARE SCHEDULE INFO
            $pembekalan_info_display = '';
            if ($pembekalan_date_admin) {
                $pembekalan_info_display .= '<div><i data-feather="calendar" style="width:14px"></i> <strong>Waktu:</strong> ' . date('d M Y, H:i', strtotime($pembekalan_date_admin)) . '</div>';
            }
            if ($pembekalan_info_admin) {
                $is_url = filter_var($pembekalan_info_admin, FILTER_VALIDATE_URL);
                if ($is_url) {
                    $pembekalan_info_display .= '<div><i data-feather="link" style="width:14px"></i> <a href="' . htmlspecialchars($pembekalan_info_admin) . '" target="_blank" style="color:white; text-decoration:underline;">Link Meeting / Info</a></div>';
                } else {
                     $pembekalan_info_display .= '<div><i data-feather="map-pin" style="width:14px"></i> <strong>Lokasi/Info:</strong> ' . htmlspecialchars($pembekalan_info_admin) . '</div>';
                }
            }

            $seminar_info_display = '';
            if ($seminar_date_admin) {
                $seminar_info_display .= '<div><i data-feather="calendar" style="width:14px"></i> <strong>Waktu:</strong> ' . date('d M Y, H:i', strtotime($seminar_date_admin)) . '</div>';
            }
            if ($seminar_info_admin) {
                $is_url = filter_var($seminar_info_admin, FILTER_VALIDATE_URL);
                if ($is_url) {
                    $seminar_info_display .= '<div><i data-feather="link" style="width:14px"></i> <a href="' . htmlspecialchars($seminar_info_admin) . '" target="_blank" style="color:white; text-decoration:underline;">Link Meeting / Info</a></div>';
                } else {
                     $seminar_info_display .= '<div><i data-feather="map-pin" style="width:14px"></i> <strong>Lokasi/Info:</strong> ' . htmlspecialchars($seminar_info_admin) . '</div>';
                }
            }
            ?>
            
            <?php if ($current_stage === '1_pengajuan_aplikasi'): ?>
                <p>Silakan ajukan proposal dan surat pengantar Anda dalam satu link (Google Drive, dll) untuk memulai proses magang.</p>
                <?php $is_submitted = hasPendingOrApprovedAplikasiProposal($user_id); ?>
                <?php if(!$is_submitted): ?>
                <form method="post" class="form-3d">
                    <input type="hidden" name="action" value="submit_link">
                    <input type="hidden" name="submission_type" value="aplikasi_proposal">
                    <div class="form-group">
                        <label>Link Dokumen Aplikasi (Proposal, dll):</label>
                        <input name="content_link" type="url" placeholder="https://drive.google.com/..." required>
                    </div>
                    <button type="submit"><i data-feather="send"></i> Kirim Pengajuan</button>
                </form>
                <?php else: ?>
                     <div class="info-box success">[&#10003;] Aplikasi Proposal sudah diajukan. Menunggu Review Admin.</div>
                <?php endif; ?>

            <?php elseif ($current_stage === '2_penerbitan_persetujuan'): ?>
                <div class="info-box pending">
                    <h4><i data-feather="clock"></i> Menunggu Surat Admin</h4>
                    <p>Pengajuan Anda disetujui. Admin sedang memproses dokumen Persetujuan.</p>
                </div>

            <?php elseif ($current_stage === '3_pembekalan'): ?>
                <div class="pembekalan-wrapper" style="display: flex; gap: 20px; flex-wrap: wrap;">
                    
                    <div style="flex: 1; min-width: 300px; background: #e3f2fd; padding: 20px; border-radius: 12px; border: 1px solid #90caf9;">
                        <h4 style="color:#0d47a1; margin-top:0;"><i data-feather="calendar"></i> Jadwal Pembekalan</h4>
                        <?php if ($pembekalan_date_admin): ?>
                            <div style="margin: 15px 0;">
                                <div style="font-size: 1.2rem; font-weight: bold;"><?php echo date('d F Y', strtotime($pembekalan_date_admin)); ?></div>
                                <div style="font-size: 1.5rem; color:#005A9C; font-weight: 800;"><?php echo date('H:i', strtotime($pembekalan_date_admin)); ?> WIB</div>
                            </div>
                            <?php if ($pembekalan_info_admin): ?>
                                <div style="background: rgba(255, 0, 0, 0.81); padding: 10px; border-radius: 8px;">
                                    <?php echo $pembekalan_info_display; ?>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="info-box pending">Jadwal belum ditentukan oleh Admin. Mohon tunggu.</div>
                        <?php endif; ?>
                    </div>

                    <div style="flex: 1; min-width: 300px; background: #fff3e0ff; padding: 20px; border-radius: 12px; border: 1px solid #ffe0b2;">
                        <h4 style="color:#e65100; margin-top:0;"><i data-feather="check-square"></i> Konfirmasi Kehadiran</h4>
                        
                        <?php if ($bukti_pembekalan_status === 'approved'): ?>
                            <div class="info-box success" style="background:#fff; border-color:#4caf50;">
                                <h3 style="color:#2e7d32; margin:0;">✅ Terverifikasi</h3>
                                <p>Anda telah menyelesaikan tahap pembekalan.</p>
                            </div>
                        <?php elseif ($bukti_pembekalan_status === 'submitted'): ?>
                            <div class="info-box pending" style="background:#fff;">
                                <strong>⏳ Sedang Diverifikasi</strong>
                                <p>Bukti kehadiran Anda sudah diterima sistem. Mohon tunggu Admin memvalidasi untuk lanjut ke tahap berikutnya.</p>
                            </div>
                        <?php else: ?>
                            <p style="font-size:0.9em;">Wajib mengunggah bukti (Screenshot Zoom / Foto / Sertifikat) agar bisa melanjutkan ke tahap Surat Jalan.</p>
                            
                            <?php if ($pembekalan_date_admin): ?>
                                <form method="post" enctype="multipart/form-data" class="form-3d" style="background:white; padding:15px; border-radius:10px;">
                                    <input type="hidden" name="action" value="submit_bukti_pembekalan">
                                    <div class="form-group">
                                        <label>Upload Bukti (JPG/PNG/PDF):</label>
                                        <input type="file" name="file_bukti_pembekalan" required accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                                    </div>
                                    <button type="submit" style="background:#e65100; border-color:#e65100;">
                                        <i data-feather="upload"></i> Upload Bukti
                                    </button>
                                </form>
                            <?php else: ?>
                                <small style="color:#666;"><em>Form upload akan terbuka setelah jadwal ditentukan.</em></small>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($current_stage === '4_penerbitan_surat_jalan'): ?>
                <div class="info-box pending">
                    <h4><i data-feather="map"></i> Menunggu Surat Jalan</h4>
                    <p>Lokasi Magang: <strong><?php echo $internship_location==='pulau_kongsi' ? 'Pulau Kongsi' : 'Kantor BRPL'; ?></strong></p>
                    <p>Admin sedang memproses surat jalan untuk keberangkatan Anda.</p>
                </div>

            <?php elseif ($current_stage === '5_pelaksanaan_magang'): ?>
                <div style="background: rgba(255, 255, 255, 0.5); padding: 20px; border-radius: 10px; border: 1px solid #ddd; margin-bottom:20px;">
                    <h4 style="margin-top:0; color:#005A9C;">1. Laporan Berkala (Logbook)</h4>
                    <p>Unggah laporan kemajuan berkala Anda. **Judul wajib diisi**.</p>
                    <form method="post" class="form-3d" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="submit_laporan_berkala">
                        <div class="form-group">
                            <label>Judul Laporan (Wajib):</label>
                            <input name="title" type="text" placeholder="Contoh: Laporan Minggu 1" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group" style="flex:1">
                                <label>Unggah File:</label>
                                <input name="file_upload_berkala" type="file">
                            </div>
                            <div class="form-group" style="flex:1">
                                <label>Atau Link:</label>
                                <input name="content_link" type="url" placeholder="https://...">
                            </div>
                        </div>
                        <button type="submit" class="btn-sm"><i data-feather="plus-circle"></i> Kirim Laporan</button>
                    </form>
                </div>

                <div style="background: #fff3cd; padding: 20px; border-radius: 10px; border: 1px solid #ffeeba;">
                    <h4 style="margin-top:0; color:#856404;">2. Pengajuan Seminar Hasil</h4>
                    <p>Jika magang hampir selesai, ajukan Draft Laporan Akhir untuk seminar.</p>
                    <?php if(!hasPendingOrApprovedDraftSeminar($user_id)): ?>
                    <form method="post" class="form-3d" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="submit_draft_seminar">
                        <div class="form-group">
                            <label>File Draft / Link:</label>
                            <input name="file_upload_seminar" type="file">
                        </div>
                        <button type="submit"><i data-feather="send"></i> Ajukan Draft Seminar</button>
                    </form>
                    <?php else: ?>
                        <div class="info-box success">[&#10003;] Draft Seminar sudah diajukan. Menunggu Review.</div>
                    <?php endif; ?>
                </div>

            <?php elseif ($current_stage === '6_seminar_hasil'): ?>
                <?php if ($seminar_date_admin_task || $seminar_info_admin_task): ?>
                    <div class="alert alert-info" style="font-weight: bold; background-color:#17a2b8; color:white; padding:15px; border-radius:10px;">
                        <h4 style="margin-top:0; color:white;">Undangan Seminar Hasil</h4>
                        <?php echo $seminar_info_display; ?>
                    </div>
                <?php else: ?>
                    <div class="info-box pending">Draft disetujui. Menunggu Admin menjadwalkan seminar.</div>
                <?php endif; ?>

            <?php elseif ($current_stage === '7_dokumen_akhir'): ?>
                <h4>Lengkapi Dokumen Akhir</h4>
                <div style="margin-bottom:20px;">
                    <label><strong>1. Laporan Akhir (Final)</strong></label>
                    <?php if (!hasPendingOrApprovedLaporanAkhir($user_id)): ?>
                    <form method="post" class="form-3d" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="submit_file">
                        <input type="hidden" name="submission_type" value="laporan_akhir">
                        <div class="form-group" style="display:flex; gap:10px;">
                            <input name="file_upload_akhir" type="file" required>
                            <button type="submit" style="width:auto;"><i data-feather="upload"></i> Upload</button>
                        </div>
                    </form>
                    <?php else: ?>
                        <div class="info-box success" style="margin-top:5px;">[&#10003;] Laporan Akhir terkirim.</div>
                    <?php endif; ?>
                </div>

                <div>
                    <label><strong>2. Video Testimoni</strong></label>
                    <?php if (!hasPendingOrApprovedVideoTestimoni($user_id)): ?>
                    <form method="post" class="form-3d">
                        <input type="hidden" name="action" value="submit_link">
                        <input type="hidden" name="submission_type" value="video_testimoni">
                        <div class="form-group" style="display:flex; gap:10px;">
                            <input name="content_link" type="url" placeholder="Link YouTube/GDrive..." required>
                            <button type="submit" style="width:auto;"><i data-feather="video"></i> Kirim</button>
                        </div>
                    </form>
                    <?php else: ?>
                        <div class="info-box success" style="margin-top:5px;">[&#10003;] Video Testimoni terkirim.</div>
                    <?php endif; ?>
                </div>

            <?php elseif ($current_stage === '8_selesai'): ?>
                <div class="info-box success" style="text-align:center; padding:30px;">
                    <i data-feather="award" style="width:50px; height:50px; margin-bottom:10px;"></i>
                    <h3>Magang Selesai!</h3>
                    <p>Selamat! Anda telah lulus. Unduh sertifikat di menu riwayat sebelah kiri.</p>
                </div>
            <?php endif; ?>
        </div>

    </section>
</main>

<div id="photo-modal" class="modal-overlay">
    <a href="#" class="modal-close" aria-label="Tutup">&times;</a>
    <img src="<?php echo $photo_url; ?>" alt="Foto Profil (Besar)" class="modal-content">
</div>

<style>
/* CSS Tambahan untuk Dashboard */
@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.05); opacity: 0.8; }
}
.info-box { padding: 15px; border-radius: 8px; margin-bottom: 10px; border-left: 5px solid #ccc; background: #f9f9f9; }
.info-box.success { border-color: #28a745; background: #d4edda; color: #155724; }
.info-box.pending { border-color: #ffc107; background: #fff3cd; color: #856404; }
.btn-sm { padding: 8px 15px; font-size: 0.9rem; }

/* Clickable Stage Cards */
.stage-clickable:hover {
    transform: translateX(5px);
    box-shadow: 0 4px 15px rgba(0, 90, 156, 0.2);
    background: rgba(0, 90, 156, 0.05);
}

.stage-clickable.completed:hover {
    background: rgba(40, 167, 69, 0.05);
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.2);
}

.stage-clickable.active:hover {
    background: rgba(0, 90, 156, 0.1);
    box-shadow: 0 4px 15px rgba(0, 90, 156, 0.3);
}

/* Smooth scroll */
html {
    scroll-behavior: smooth;
}

/* Modal untuk locked message */
.modal-locked {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}

.modal-locked.show {
    display: flex;
}

.modal-locked-content {
    background: white;
    padding: 30px;
    border-radius: 15px;
    max-width: 400px;
    text-align: center;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    animation: modalFadeIn 0.3s ease;
}

@keyframes modalFadeIn {
    from { opacity: 0; transform: scale(0.9) translateY(-20px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}

.modal-locked-content h3 {
    color: #005A9C;
    margin-bottom: 15px;
}

.modal-locked-content p {
    color: #666;
    margin-bottom: 20px;
    line-height: 1.6;
}

.modal-locked-content button {
    padding: 10px 25px;
    background: #005A9C;
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.modal-locked-content button:hover {
    background: #004080;
    transform: translateY(-2px);
}

/* Highlight animation */
@keyframes highlight {
    0%, 100% { background: transparent; }
    50% { background: rgba(255, 193, 7, 0.3); }
}

.highlight-flash {
    animation: highlight 1s ease 2;
}

/* Timeline stage item transition untuk border effect */
.timeline-stage-item {
    transition: all 0.3s ease;
}
</style>

<script>
// Fungsi untuk scroll ke card tugas
function scrollToTask() {
    const taskCard = document.getElementById('task-card');
    if (taskCard) {
        taskCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        // Tambahkan highlight effect
        taskCard.classList.add('highlight-flash');
        setTimeout(() => {
            taskCard.classList.remove('highlight-flash');
        }, 2000);
    }
}

// Fungsi untuk scroll ke riwayat tahap tertentu (SPESIFIK KE STAGE)
function scrollToHistory(stageKey) {
    // Cari element spesifik stage di riwayat dengan ID: history-{stageKey}
    const targetStage = document.getElementById('history-' + stageKey);
    
    if (targetStage) {
        // Scroll ke stage spesifik tersebut
        targetStage.scrollIntoView({ behavior: 'smooth', block: 'start' });
        
        // Tambahkan highlight effect khusus ke stage ini
        targetStage.classList.add('highlight-flash');
        
        // Tambahkan border temporary untuk emphasis
        targetStage.style.border = '3px solid #FFC107';
        targetStage.style.borderRadius = '10px';
        targetStage.style.padding = '15px';
        
        setTimeout(() => {
            targetStage.classList.remove('highlight-flash');
            // Kembalikan style normal setelah 3 detik
            setTimeout(() => {
                targetStage.style.border = '';
                targetStage.style.borderRadius = '';
                targetStage.style.padding = '';
            }, 3000);
        }, 2000);
    } else {
        // Fallback: jika stage tidak ada di riwayat (belum ada activity)
        // Scroll ke card riwayat umum
        const historyCard = document.getElementById('riwayat-card');
        if (historyCard) {
            historyCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            historyCard.classList.add('highlight-flash');
            setTimeout(() => {
                historyCard.classList.remove('highlight-flash');
            }, 2000);
        }
    }
}

// Fungsi untuk menampilkan pesan tahap terkunci
function showLockedMessage(stageKey) {
    const stageNames = {
        '1_pengajuan_aplikasi': 'Pengajuan Proposal',
        '2_penerbitan_persetujuan': 'Persetujuan Terbit',
        '3_pembekalan': 'Pembekalan',
        '4_penerbitan_surat_jalan': 'Surat Jalan',
        '5_pelaksanaan_magang': 'Pelaksanaan Magang',
        '6_seminar_hasil': 'Seminar Hasil',
        '7_dokumen_akhir': 'Dokumen Akhir',
        '8_selesai': 'Selesai Magang'
    };
    
    const stageName = stageNames[stageKey] || 'Tahap ini';
    
    // Buat modal
    const modal = document.createElement('div');
    modal.className = 'modal-locked show';
    modal.innerHTML = `
        <div class="modal-locked-content">
            <div style="font-size: 3rem; margin-bottom: 15px;">🔒</div>
            <h3>Tahap Belum Tersedia</h3>
            <p><strong>${stageName}</strong> belum dapat diakses.</p>
            <p style="font-size: 0.9rem;">Anda perlu menyelesaikan tahap sebelumnya terlebih dahulu untuk membuka tahap ini.</p>
            <button onclick="this.closest('.modal-locked').remove()">
                Mengerti
            </button>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Close modal saat klik di luar
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Fungsi untuk menampilkan pesan bypass (Surat Jalan Kantor BRPL)
function showBypassMessage() {
    const modal = document.createElement('div');
    modal.className = 'modal-locked show';
    modal.innerHTML = `
        <div class="modal-locked-content">
            <div style="font-size: 3rem; margin-bottom: 15px;">ℹ️</div>
            <h3>Tahap Dilewati</h3>
            <p><strong>Surat Jalan</strong> tidak diperlukan untuk lokasi Kantor BRPL.</p>
            <p style="font-size: 0.9rem;">Tahap ini otomatis diselesaikan karena Anda magang di <strong>Kantor BRPL</strong>, bukan di Pulau Kongsi.</p>
            <button onclick="this.closest('.modal-locked').remove()">
                OK
            </button>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Auto-scroll jika ada parameter URL
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('scroll') === 'task') {
        setTimeout(() => scrollToTask(), 500);
    } else if (urlParams.get('scroll') === 'history') {
        setTimeout(() => scrollToHistory(), 500);
    }
});
</script>

<?php require 'includes/footer.php'; ?>

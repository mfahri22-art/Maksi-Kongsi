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

// --- [PERBAIKAN KRUSIAL] LOGIKA CEK ONBOARDING ---
// Jika user belum menyelesaikan onboarding, paksa redirect ke halaman onboarding
// Pengecualian: Jika user entah bagaimana sudah tahap '8_selesai', kita biarkan
if (!$user['onboarding_completed'] && $user['internship_stage'] !== '8_selesai') {
    header('Location: onboarding.php');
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
    $message = 'Pengajuan Anda berhasil dikirim dan menunggu review Admin!';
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
            $maxSize = 10 * 1024 * 1024; // 10MB
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $php_errors = [
                    UPLOAD_ERR_INI_SIZE => 'File terlalu besar (melebihi limit server).',
                    UPLOAD_ERR_FORM_SIZE => 'File terlalu besar (melebihi limit form).',
                    UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian.',
                    UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diunggah.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara hilang.',
                    UPLOAD_ERR_CANT_WRITE => 'Gagal menyimpan ke disk.',
                    UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP.',
                ];
                $error_msg = $php_errors[$file['error']] ?? 'Terjadi error saat upload file. Kode: ' . $file['error']; 
                return null;
            }
            if (!in_array($ext, $allowed_ext)) {
                $error_msg = 'Tipe file tidak diizinkan. Hanya file dokumen atau gambar.'; 
                return null;
            } elseif ($file['size'] > $maxSize) {
                $error_msg = 'File terlalu besar. Maksimal 10MB.'; 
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
    
    // --- Laporan Berkala (Tahap 5) ---
    if ($action === 'submit_laporan_berkala') {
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
    
    // --- Draft Seminar (Tahap 5) ---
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
                $error_msg = 'Gagal menyimpan draft seminar. Anda mungkin sudah memiliki pengajuan untuk draft seminar yang sedang direview.'; 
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
                        $error_msg = 'Gagal menyimpan laporan akhir. Anda mungkin sudah memiliki pengajuan untuk tipe ini yang sedang direview.'; 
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
                } else { $error_msg = 'Gagal menyimpan. Anda sudah memiliki pengajuan video testimoni yang sedang direview.'; }
                
            } else {
                $error_msg = 'Anda tidak diizinkan mengajukan link saat ini atau tipe submission tidak valid.';
            }
        }
    }
    
    // Redirect balik dengan error jika ada
    header('Location: user_dashboard.php?error=' . urlencode($error_msg));
    exit;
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
    '3_pembekalan'              => 'Anda dijadwalkan untuk sesi pembekalan. Cek "Riwayat Aktivitas" untuk jadwal atau link meeting.',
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
            $photo_src = $user['photo_path'] ?: 'default.png';
            $photo_url = '';
            
            if(isset($_GET['status']) && $_GET['status'] === 'photo_updated'): ?>
                <div class="success-message" style="margin-bottom: 10px;">Foto profil berhasil diperbarui!</div>
            <?php elseif(isset($_GET['error'])): ?>
                <div class="error-message" style="margin-bottom: 10px;"><?php echo htmlspecialchars(urldecode($_GET['error'])); ?></div>
            <?php endif; ?>
            
            <?php
            if (filter_var($photo_src, FILTER_VALIDATE_URL)) {
                $photo_url = htmlspecialchars($photo_src);
            } else {
                $photo_url = '/maksi_kongsi/assets/uploads/photos/' . htmlspecialchars($photo_src);
            }
            ?>
            <a href="#photo-modal" class="profile-photo-link">
                <img src="<?php echo $photo_url; ?>" alt="Foto Profil" class="profile-photo" onerror="this.src='default.png';">
            </a>
            <form id="photo-upload-form" action="upload_photo.php" method="post" enctype="multipart/form-data">
                <label for="profile-photo-input" class="profile-upload-label">
                    <i data-feather="camera"></i> Ganti Foto
                </label>
                <input type="file" name="profile_photo" id="profile-photo-input" onchange="this.form.submit();">
            </form>
            <h4 style="margin-top: 15px;"><?php echo htmlspecialchars($user['fullname'] ?: $user['username']); ?></h4>
            <p><?php echo htmlspecialchars($user['email']); ?></p>
            <hr>
            <p><strong>Instansi:</strong> <?php echo htmlspecialchars($user['institution'] ?: '-'); ?></p>
            <p><strong>Lokasi Magang:</strong> <?php echo $internship_location === 'pulau_kongsi' ? 'Pulau Kongsi' : 'Kantor BRPL'; ?></p>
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
                    // --- PERBAIKAN: Logika Bypass Surat Jalan untuk Kantor BRPL ---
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
                            break;
                        case '4_penerbitan_surat_jalan':
                            // Hanya tampilkan jika Pulau Kongsi ATAU jika sudah lewat tahap ini (untuk history)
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

                    // Jangan tampilkan tahap kosong kecuali sedang aktif
                    if (empty($docs_in_stage) && $status_class !== 'active') {
                        // Skip tahap surat jalan jika kantor brpl dan belum lewat
                        if ($stage_key === '4_penerbitan_surat_jalan' && $internship_location === 'kantor_brpl') {
                            continue;
                        }
                        if($status_class === 'locked' && $stage_key === '1_pengajuan_aplikasi' && empty($submissions_by_type['aplikasi_proposal'])) {
                            // Tampilkan jika stage 1 (fresh user)
                        } else {
                            continue;
                        }
                    }
                    
                    $has_activity = true;
                    $stage_label = $stage_labels_short[$stage_key] ?? 'Tahap Tidak Dikenal';
                    $stage_icon = $status_class === 'completed' ? 'check' : ($stage_icons[$stage_key] ?? 'circle');
                ?>
                <li class="timeline-stage-item <?php echo $status_class; ?>">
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
                            // RENDER ITEM DARI ADMIN / SYSTEM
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

                            <?php else: // RENDER ITEM DARI USER (SUBMISSION) ?>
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
                
                <?php if (!$has_activity): ?>
                    <p style="text-align: center; color: #555; margin-top: 20px;">Belum ada aktivitas.</p>
                <?php endif; ?>
            </ul>
        </div>
        
    </aside>

    <section class="app-main-content">
        
        <div class="content-card card-hoverable">
            <h3>Alur Progress Magang</h3>
            <ul class="stepper-static-container">
                <?php 
                foreach ($all_stages as $key => $stage_data): 
                    $stage_map_index = array_search($key, $stage_keys);
                    
                    $status_class = 'locked'; 
                    // Logika Bypass untuk tampilan Stepper
                    if ($key === '4_penerbitan_surat_jalan' && $internship_location === 'kantor_brpl') { 
                         if ($current_stage_index >= 3) $status_class = 'completed';
                    } elseif ($stage_map_index < $current_stage_index) {
                        $status_class = 'completed'; 
                    } elseif ($key === $current_stage) {
                        $status_class = 'active'; 
                    }
                    
                    $label = $stage_labels_short[$key] ?? $stage_data['label'];
                    $description = $stage_descriptions[$key] ?? 'Tidak ada deskripsi.';
                    
                    if ($key === '4_penerbitan_surat_jalan' && $internship_location === 'kantor_brpl') {
                        $description = 'Tahap ini dilewati otomatis (Lokasi: Kantor BRPL).';
                    }
                    
                    $icon = $status_class === 'completed' ? 'check' : ($stage_icons[$key] ?? 'circle');
                ?>
                <li class="stepper-static-item <?php echo $status_class; ?>">
                    <div class="stepper-static-icon">
                        <i data-feather="<?php echo $icon; ?>"></i>
                    </div>
                    <div class="stepper-static-label">
                        <strong><?php echo htmlspecialchars($label); ?></strong>
                        <p><?php echo htmlspecialchars($description); ?></p>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        
        <div class="content-card card-hoverable">
            <h3><i data-feather="edit-3" class="icon-title"></i> Tugas Anda Berikutnya</h3>
            <?php if(!empty($error_msg)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error_msg); ?></div>
            <?php endif; ?>
            <?php 
            if(!empty($message) && isset($_GET['status']) && $_GET['status'] === 'submission_success'): ?>
                 <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php 
            // SIAPKAN TAMPILAN JADWAL
            $pembekalan_date_admin_task = $user['pembekalan_date'] ?? null;
            $pembekalan_info_admin_task = $user['pembekalan_info'] ?? null;
            $seminar_date_admin_task = $user['seminar_date'] ?? null;
            $seminar_info_admin_task = $user['seminar_info'] ?? null;
            
            $pembekalan_info_display = '';
            if ($pembekalan_date_admin_task) {
                $pembekalan_info_display .= '<div><i data-feather="calendar" style="width:14px"></i> <strong>Waktu:</strong> ' . date('d M Y, H:i', strtotime($pembekalan_date_admin_task)) . '</div>';
            }
            if ($pembekalan_info_admin_task) {
                $is_url = filter_var($pembekalan_info_admin_task, FILTER_VALIDATE_URL);
                if ($is_url) {
                    $pembekalan_info_display .= '<div><i data-feather="link" style="width:14px"></i> <a href="' . htmlspecialchars($pembekalan_info_admin_task) . '" target="_blank" style="color:white; text-decoration:underline;">Link Meeting / Info</a></div>';
                } else {
                     $pembekalan_info_display .= '<div><i data-feather="map-pin" style="width:14px"></i> <strong>Lokasi/Info:</strong> ' . htmlspecialchars($pembekalan_info_admin_task) . '</div>';
                }
            }

            $seminar_info_display = '';
            if ($seminar_date_admin_task) {
                $seminar_info_display .= '<div><i data-feather="calendar" style="width:14px"></i> <strong>Waktu:</strong> ' . date('d M Y, H:i', strtotime($seminar_date_admin_task)) . '</div>';
            }
            if ($seminar_info_admin_task) {
                $is_url = filter_var($seminar_info_admin_task, FILTER_VALIDATE_URL);
                if ($is_url) {
                    $seminar_info_display .= '<div><i data-feather="link" style="width:14px"></i> <a href="' . htmlspecialchars($seminar_info_admin_task) . '" target="_blank" style="color:white; text-decoration:underline;">Link Meeting / Info</a></div>';
                } else {
                     $seminar_info_display .= '<div><i data-feather="map-pin" style="width:14px"></i> <strong>Lokasi/Info:</strong> ' . htmlspecialchars($seminar_info_admin_task) . '</div>';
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
                <p>Anda dalam tahap pembekalan. Cek info di bawah:</p>
                <?php if ($pembekalan_date_admin_task || $pembekalan_info_admin_task): ?>
                     <div class="alert alert-info" style="font-weight: bold; background-color:#00A9E0; color:white; padding:15px; border-radius:10px;">
                        <h4 style="margin-top:0; color:white;">Jadwal Pembekalan Anda</h4>
                        <?php echo $pembekalan_info_display; ?>
                    </div>
                <?php else: ?>
                    <div class="info-box pending">Jadwal belum ditentukan Admin. Cek secara berkala.</div>
                <?php endif; ?>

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
</style>

<?php require 'includes/footer.php'; ?>
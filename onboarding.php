<?php
// maksi_kongsi/onboarding.php
session_start();
require_once 'includes/db.php';

// 1. Cek User Login
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user']['id'];
$fullname = $_SESSION['user']['fullname'] ?? 'Peserta Magang';

// ---------------------------------------------------------
// [LOGIKA UTAMA] PENYELESAIAN ONBOARDING
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_onboarding'])) {
    try {
        $stmt = $pdo->prepare("UPDATE users SET onboarding_completed = 1 WHERE id = ?");
        
        if ($stmt->execute([$user_id])) {
            $_SESSION['user']['onboarding_completed'] = 1;
            header("Location: user_dashboard.php");
            exit;
        } else {
            $error_msg = "Gagal menyimpan status. Silakan coba lagi.";
        }
    } catch (Exception $e) {
        $error_msg = "Terjadi kesalahan: " . $e->getMessage();
    }
}

// 2. Cek Status Terbaru
$stmt = $pdo->prepare("SELECT onboarding_completed FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$current_db_status = $stmt->fetchColumn(); 

// 3. Deteksi Mode
$is_tutorial_mode = isset($_GET['view']) && $_GET['view'] == 'tutorial';
$is_done = ($current_db_status == 1);

// 4. Redirect jika bukan mode tutorial dan sudah selesai
if ($is_done && !$is_tutorial_mode) {
    header('Location: user_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Onboarding - MaksiKongsi</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/feather-icons"></script>
    <style>
        :root {
            --primary: #005A9C;
            --primary-dark: #004080;
            --secondary: #00B4D8;
            --accent: #FFD700;
            --text-dark: #1a1a1a;
            --text-light: #666;
            --bg-light: #f8f9fa;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            overflow-x: hidden;
            position: relative;
        }

        /* Particles Background */
        .bg-particles { position: absolute; width: 100%; height: 100%; top: 0; left: 0; z-index: 0; pointer-events: none; }
        .particle {
            position: absolute; background: rgba(255, 255, 255, 0.1); border-radius: 50%;
            animation: float 20s infinite linear;
        }
        .particle:nth-child(1) { width: 100px; height: 100px; top: 10%; left: 10%; animation-duration: 25s; }
        .particle:nth-child(2) { width: 60px; height: 60px; top: 70%; left: 80%; animation-duration: 18s; }
        .particle:nth-child(3) { width: 150px; height: 150px; top: 40%; left: 40%; animation-duration: 30s; }

        @keyframes float {
            0% { transform: translateY(0) rotate(0deg); opacity: 0.3; }
            50% { transform: translateY(-50px) rotate(180deg); opacity: 0.6; }
            100% { transform: translateY(0) rotate(360deg); opacity: 0.3; }
        }

        /* Main Card */
        .onboarding-card {
            position: relative; z-index: 10;
            background: rgba(255, 255, 255, 0.98);
            width: 100%; max-width: 900px;
            border-radius: 24px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
            padding: 3rem;
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            overflow: hidden;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Header Section */
        .header-section { text-align: center; margin-bottom: 2rem; }
        .tutorial-badge {
            display: inline-flex; align-items: center; gap: 8px;
            background: #fff3cd; color: #856404; padding: 6px 16px;
            border-radius: 30px; font-size: 0.85rem; font-weight: 700; margin-bottom: 1rem;
            border: 1px solid #ffeeba;
        }
        .back-link {
            position: absolute; top: 2rem; left: 2rem;
            color: var(--text-light); text-decoration: none;
            font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 5px;
            transition: 0.3s;
        }
        .back-link:hover { color: var(--primary); transform: translateX(-3px); }

        /* Progress Bar */
        .progress-container {
            display: flex; justify-content: center; gap: 12px; margin-bottom: 3rem;
        }
        .progress-dot {
            width: 12px; height: 12px; border-radius: 50%; background: #e0e0e0;
            cursor: pointer; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .progress-dot.active {
            background: var(--primary); transform: scale(1.4); box-shadow: 0 0 15px rgba(0, 90, 156, 0.4);
        }

        /* Content Steps */
        .step-content { display: none; animation: fadeIn 0.5s ease; }
        .step-content.active { display: block; }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        h1 { font-size: 2.2rem; color: var(--primary); margin-bottom: 0.5rem; font-weight: 800; letter-spacing: -0.5px; }
        p { font-size: 1.1rem; color: var(--text-light); line-height: 1.6; max-width: 600px; margin: 0 auto 2rem; }

        /* Step 1: Welcome Features */
        .feature-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;
            text-align: left;
        }
        .feature-box {
            background: #fff; border: 1px solid #eee; padding: 1.5rem; border-radius: 16px;
            transition: 0.3s; box-shadow: 0 4px 20px rgba(0,0,0,0.03);
        }
        .feature-box:hover { transform: translateY(-5px); border-color: var(--primary); box-shadow: 0 10px 30px rgba(0, 90, 156, 0.1); }
        .f-icon { width: 50px; height: 50px; background: #e3f2fd; color: var(--primary); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem; }
        .feature-box h3 { font-size: 1.1rem; margin-bottom: 0.5rem; color: var(--text-dark); }
        .feature-box p { font-size: 0.9rem; margin: 0; max-width: 100%; }

        /* Step 2: Alur Magang (Image) */
        .alur-wrapper {
            background: #f8f9fa; padding: 10px; border-radius: 16px; border: 1px solid #eee;
            box-shadow: inset 0 0 20px rgba(0,0,0,0.02); margin-bottom: 1rem;
        }
        .alur-img {
            width: 100%; height: auto; border-radius: 12px; display: block;
            cursor: zoom-in; transition: transform 0.4s ease;
        }
        .alur-img:hover { transform: scale(1.02); }

        /* Step 3: Tips & Help */
        .tips-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; text-align: left; }
        .tip-list { list-style: none; }
        .tip-list li {
            display: flex; gap: 15px; margin-bottom: 1.5rem; align-items: flex-start;
        }
        .tip-icon-small {
            width: 32px; height: 32px; background: #fff3cd; color: #856404; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 0.9rem;
        }
        .tip-content strong { display: block; color: var(--primary); font-size: 1rem; margin-bottom: 2px; }
        .tip-content span { font-size: 0.9rem; color: #666; }
        
        .contact-card {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white; padding: 2rem; border-radius: 16px; text-align: center;
            display: flex; flex-direction: column; justify-content: center;
        }
        .contact-card h3 { color: white; margin-bottom: 1rem; font-size: 1.4rem; }
        .contact-card p { color: rgba(255,255,255,0.9); margin: 0.5rem 0; font-size: 1rem; }

        /* Navigation Buttons */
        .nav-footer {
            display: flex; justify-content: space-between; align-items: center; margin-top: 3rem;
            padding-top: 2rem; border-top: 1px solid #eee;
        }
        .btn {
            padding: 12px 30px; border-radius: 12px; font-weight: 600; font-size: 1rem;
            border: none; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px;
        }
        .btn-secondary { background: #f1f3f5; color: var(--text-dark); }
        .btn-secondary:hover { background: #e9ecef; color: #000; }
        .btn-primary {
            background: var(--primary); color: white; box-shadow: 0 8px 20px rgba(0, 90, 156, 0.3);
        }
        .btn-primary:hover {
            background: var(--primary-dark); transform: translateY(-2px); box-shadow: 0 12px 25px rgba(0, 90, 156, 0.4);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .onboarding-card { padding: 2rem; border-radius: 0; height: 100vh; display: flex; flex-direction: column; }
            .tips-grid { grid-template-columns: 1fr; }
            .feature-grid { grid-template-columns: 1fr; }
            .nav-footer { margin-top: auto; }
            .back-link { display: none; } /* Hemat ruang di mobile */
        }
    </style>
</head>
<body>

    <div class="bg-particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>

    <div class="onboarding-card">
        
        <?php if ($is_tutorial_mode): ?>
            <a href="user_dashboard.php" class="back-link">
                <i data-feather="arrow-left" style="width:16px;"></i> Dashboard
            </a>
        <?php endif; ?>

        <div class="progress-container">
            <div class="progress-dot active" data-step="0"></div>
            <div class="progress-dot" data-step="1"></div>
            <div class="progress-dot" data-step="2"></div>
        </div>

        <?php if(!empty($error_msg)): ?>
            <div style="background:#ffebee; color:#c62828; padding:10px; border-radius:8px; text-align:center; margin-bottom:15px; font-weight:600;">
                <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>

        <div class="step-content active" id="step-0" style="text-align: center;">
            <?php if($is_tutorial_mode): ?>
                <div class="tutorial-badge">📖 MODE TUTORIAL</div>
            <?php endif; ?>
            
            <h1>Halo, <?php echo htmlspecialchars($fullname); ?>! 👋</h1>
            <p>Selamat datang di <strong>MaksiKongsi</strong>. Sistem manajemen magang terpadu BRPL KKP. Berikut fitur utama yang akan membantu Anda:</p>

            <div class="feature-grid">
                <div class="feature-box">
                    <div class="f-icon"><i data-feather="upload-cloud"></i></div>
                    <h3>Upload Dokumen</h3>
                    <p>Unggah proposal, logbook harian, dan laporan akhir dengan mudah via sistem drag & drop.</p>
                </div>
                <div class="feature-box">
                    <div class="f-icon"><i data-feather="activity"></i></div>
                    <h3>Tracking Progress</h3>
                    <p>Pantau status persetujuan dari admin secara real-time di dashboard Anda.</p>
                </div>
                <div class="feature-box">
                    <div class="f-icon"><i data-feather="message-square"></i></div>
                    <h3>Feedback Mentor</h3>
                    <p>Dapatkan revisi dan masukan langsung dari mentor pembimbing secara digital.</p>
                </div>
            </div>
        </div>

        <div class="step-content" id="step-1" style="text-align: center;">
            <h1>🗺️ Alur Proses Magang</h1>
            <p>Pahami tahapan magang dari awal hingga akhir. Klik gambar untuk melihat lebih jelas.</p>

            <div class="alur-wrapper">
                <img src="assets/img/alur_magang.jpg" alt="Diagram Alur Magang" class="alur-img" onerror="this.src='https://placehold.co/800x400/e3f2fd/005A9C?text=Gambar+Alur+Magang+Belum+Diupload';">
            </div>

            <div style="font-size: 0.9rem; background: #e8f5e9; color: #2e7d32; padding: 10px; border-radius: 8px; display: inline-block; margin-top: 10px;">
                <i data-feather="check-circle" style="width:14px; vertical-align:middle"></i> <strong>Penting:</strong> Jangan lupa upload Logbook H+2 kegiatan.
            </div>
        </div>

        <div class="step-content" id="step-2" style="text-align: center;">
            <h1>💡 Tips Sukses Magang</h1>
            <p>Ikuti panduan singkat ini agar kegiatan magang Anda berjalan lancar tanpa hambatan administrasi.</p>

            <div class="tips-grid">
                <div class="tips-left">
                    <ul class="tip-list">
                        <li>
                            <div class="tip-icon-small"><i data-feather="file-text"></i></div>
                            <div class="tip-content">
                                <strong>Format PDF</strong>
                                <span>Semua dokumen wajib format PDF (Max 5MB).</span>
                            </div>
                        </li>
                        <li>
                            <div class="tip-icon-small"><i data-feather="clock"></i></div>
                            <div class="tip-content">
                                <strong>Disiplin Waktu</strong>
                                <span>Isi logbook harian secara rutin, jangan ditumpuk.</span>
                            </div>
                        </li>
                        <li>
                            <div class="tip-icon-small"><i data-feather="user-check"></i></div>
                            <div class="tip-content">
                                <strong>Komunikasi</strong>
                                <span>Rutin cek notifikasi dashboard untuk info dari Admin.</span>
                            </div>
                        </li>
                    </ul>
                </div>
                
                <div class="contact-card">
                    <h3>📞 Butuh Bantuan?</h3>
                    <p>Hubungi Admin jika ada kendala:</p>
                    <p style="font-weight: bold; font-size: 1.2rem;">+62 812-3456-7890</p>
                    <p style="opacity: 0.8; font-size: 0.9rem;">magang@brpl.kkp.go.id</p>
                    <div style="margin-top: 15px; font-size: 0.85rem; background: rgba(255,255,255,0.2); padding: 5px 10px; border-radius: 20px; display: inline-block; align-self: center;">
                        Senin - Jumat (08:00 - 16:00)
                    </div>
                </div>
            </div>
        </div>

        <div class="nav-footer">
            <button type="button" class="btn btn-secondary" id="prevBtn" onclick="changeStep(-1)" style="visibility: hidden;">
                <i data-feather="arrow-left"></i> Kembali
            </button>

            <div style="flex-grow: 1;"></div> <button type="button" class="btn btn-primary" id="nextBtn" onclick="changeStep(1)">
                Lanjut <i data-feather="arrow-right"></i>
            </button>

            <form method="post" id="finishForm" style="display: none;">
                <input type="hidden" name="complete_onboarding" value="1">
                <button type="submit" class="btn btn-primary">
                    <?php echo $is_tutorial_mode ? 'Selesai Tutorial' : '🚀 Mulai Magang'; ?>
                </button>
            </form>
            
            <?php if($is_tutorial_mode): ?>
                 <a href="user_dashboard.php" class="btn btn-primary" id="finishLink" style="display:none; text-decoration:none;">Selesai Tutorial</a>
            <?php endif; ?>
        </div>

    </div>

    <script>
        feather.replace();
        
        let currentStep = 0;
        const totalSteps = 3; // 0, 1, 2
        const isTutorial = <?php echo $is_tutorial_mode ? 'true' : 'false'; ?>;

        function changeStep(dir) {
            // Hide current
            document.getElementById('step-' + currentStep).classList.remove('active');
            document.querySelector(`.progress-dot[data-step="${currentStep}"]`).classList.remove('active');
            
            currentStep += dir;
            
            // Show next
            document.getElementById('step-' + currentStep).classList.add('active');
            document.querySelector(`.progress-dot[data-step="${currentStep}"]`).classList.add('active');
            
            updateNav();
        }

        function updateNav() {
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');
            const finishForm = document.getElementById('finishForm');
            const finishLink = document.getElementById('finishLink');

            // Prev Button visibility
            prevBtn.style.visibility = currentStep === 0 ? 'hidden' : 'visible';

            // Next vs Finish
            if (currentStep === totalSteps - 1) {
                nextBtn.style.display = 'none';
                if(isTutorial) {
                     if(finishLink) finishLink.style.display = 'inline-flex';
                } else {
                     finishForm.style.display = 'block';
                }
            } else {
                nextBtn.style.display = 'inline-flex';
                finishForm.style.display = 'none';
                if(finishLink) finishLink.style.display = 'none';
            }
        }
        
        // Navigasi dot klik
        document.querySelectorAll('.progress-dot').forEach(dot => {
            dot.addEventListener('click', function() {
                const target = parseInt(this.dataset.step);
                // Animasi ganti step manual
                document.getElementById('step-' + currentStep).classList.remove('active');
                document.querySelector(`.progress-dot[data-step="${currentStep}"]`).classList.remove('active');
                
                currentStep = target;
                
                document.getElementById('step-' + currentStep).classList.add('active');
                this.classList.add('active');
                updateNav();
            });
        });
    </script>
</body>
</html>
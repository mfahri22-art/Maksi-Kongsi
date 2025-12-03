<?php
session_start();
require_once 'includes/db.php';

// Cek user sudah login
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user']['id'];
$fullname = $_SESSION['user']['fullname'];

// Cek apakah user sudah pernah onboarding
$stmt = $pdo->prepare("SELECT onboarding_completed FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Deteksi mode akses
$is_tutorial_mode = isset($_GET['view']) && $_GET['view'] == 'tutorial';
$is_returning_user = $user && $user['onboarding_completed'];

// Hanya redirect ke dashboard jika:
// 1. User sudah onboarding
// 2. Bukan mode tutorial (akses dari menu)
// 3. Bukan first-time login setelah register
if ($is_returning_user && !$is_tutorial_mode) {
    // Redirect hanya jika bukan dari menu Tutorial
    if (!isset($_GET['view'])) {
        header('Location: user_dashboard.php');
        exit;
    }
}

// Handle mark as completed (hanya untuk first-time user)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_onboarding'])) {
    $stmt = $pdo->prepare("UPDATE users SET onboarding_completed = TRUE WHERE id = ?");
    if ($stmt->execute([$user_id])) {
        header('Location: user_dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_tutorial_mode ? 'Tutorial & Panduan' : 'Selamat Datang'; ?> - MaksiKongsi</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #005A9C 0%, #00B4D8 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated Background Particles */
        .bg-particles {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 0;
            overflow: hidden;
        }

        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 15s infinite ease-in-out;
        }

        .particle:nth-child(1) { width: 80px; height: 80px; left: 10%; animation-delay: 0s; }
        .particle:nth-child(2) { width: 60px; height: 60px; left: 30%; animation-delay: 2s; }
        .particle:nth-child(3) { width: 100px; height: 100px; left: 50%; animation-delay: 4s; }
        .particle:nth-child(4) { width: 70px; height: 70px; left: 70%; animation-delay: 6s; }
        .particle:nth-child(5) { width: 90px; height: 90px; left: 85%; animation-delay: 8s; }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); opacity: 0.3; }
            50% { transform: translateY(-100px) rotate(180deg); opacity: 0.6; }
        }

        /* Main Container */
        .onboarding-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 900px;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 24px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            padding: 3rem;
            animation: fadeIn 0.6s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Back Button for Tutorial Mode */
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #005A9C;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 1.5rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: rgba(0, 90, 156, 0.1);
            transform: translateX(-3px);
        }

        /* Header */
        .onboarding-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .onboarding-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #005A9C;
            margin-bottom: 0.5rem;
        }

        .onboarding-header p {
            font-size: 1.1rem;
            color: #666;
        }

        .tutorial-badge {
            display: inline-block;
            background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
            color: #333;
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        /* Progress Bar */
        .progress-bar {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 3rem;
        }

        .progress-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: #ddd;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .progress-dot.active {
            background: #005A9C;
            transform: scale(1.3);
            box-shadow: 0 0 10px rgba(0, 90, 156, 0.5);
        }

        /* Step Content */
        .step-content {
            display: none;
            animation: slideIn 0.4s ease;
        }

        .step-content.active {
            display: block;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        /* Feature Cards */
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }

        .feature-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 2rem;
            border-radius: 16px;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .feature-card:hover {
            transform: translateY(-5px);
            border-color: #005A9C;
            box-shadow: 0 10px 25px rgba(0, 90, 156, 0.2);
        }

        .feature-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .feature-card h3 {
            color: #005A9C;
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
        }

        .feature-card p {
            color: #666;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        /* Timeline Preview */
        .timeline-preview {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 16px;
            margin: 2rem 0;
        }

        .timeline-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #dee2e6;
        }

        .timeline-item:last-child {
            border-bottom: none;
        }

        .timeline-number {
            width: 36px;
            height: 36px;
            background: #005A9C;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            flex-shrink: 0;
        }

        .timeline-text {
            flex: 1;
        }

        .timeline-text h4 {
            color: #333;
            font-size: 1rem;
            margin-bottom: 0.2rem;
        }

        .timeline-text p {
            color: #666;
            font-size: 0.85rem;
        }

        /* Video Container */
        .video-container {
            background: #000;
            border-radius: 16px;
            overflow: hidden;
            margin: 2rem 0;
            aspect-ratio: 16/9;
        }

        .video-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            color: white;
            font-size: 1.2rem;
            padding: 2rem;
            text-align: center;
        }

        /* Tips List */
        .tips-list {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 16px;
            margin: 2rem 0;
        }

        .tip-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #dee2e6;
        }

        .tip-item:last-child {
            border-bottom: none;
        }

        .tip-icon {
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .tip-text {
            flex: 1;
        }

        .tip-text strong {
            color: #005A9C;
            display: block;
            margin-bottom: 0.3rem;
        }

        .tip-text p {
            color: #666;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        /* Contact Box */
        .contact-box {
            background: linear-gradient(135deg, #005A9C 0%, #00B4D8 100%);
            color: white;
            padding: 2rem;
            border-radius: 16px;
            margin-top: 2rem;
            text-align: center;
        }

        .contact-box h3 {
            margin-bottom: 1rem;
        }

        .contact-box p {
            font-size: 1.1rem;
            margin: 0.5rem 0;
        }

        /* Navigation Buttons */
        .nav-buttons {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            margin-top: 2.5rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 1rem 2.5rem;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #005A9C 0%, #00B4D8 100%);
            color: white;
            flex: 1;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 90, 156, 0.3);
        }

        .btn-secondary {
            background: #e9ecef;
            color: #333;
        }

        .btn-secondary:hover {
            background: #dee2e6;
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .onboarding-container {
                padding: 2rem 1.5rem;
            }

            .onboarding-header h1 {
                font-size: 2rem;
            }

            .feature-grid {
                grid-template-columns: 1fr;
            }

            .nav-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="bg-particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>

    <div class="onboarding-container">
        <?php if ($is_tutorial_mode): ?>
            <a href="user_dashboard.php" class="back-button">
                ← Kembali ke Dashboard
            </a>
            <div class="onboarding-header">
                <span class="tutorial-badge">📖 MODE TUTORIAL</span>
                <h1>Panduan Lengkap MaksiKongsi</h1>
                <p>Pelajari cara menggunakan sistem magang BRPL KKP</p>
            </div>
        <?php else: ?>
            <div class="onboarding-header">
                <h1>🎉 Selamat Datang di MaksiKongsi!</h1>
                <p>Sistem manajemen magang modern BRPL KKP</p>
            </div>
        <?php endif; ?>

        <div class="progress-bar">
            <div class="progress-dot active" data-step="0"></div>
            <div class="progress-dot" data-step="1"></div>
            <div class="progress-dot" data-step="2"></div>
            <div class="progress-dot" data-step="3"></div>
        </div>

        <!-- STEP 0: Welcome -->
        <div class="step-content active" id="step-0">
            <h2 style="text-align: center; color: #005A9C; margin-bottom: 1.5rem;">
                👋 Halo, <?php echo htmlspecialchars($fullname); ?>!
            </h2>
            <p style="text-align: center; font-size: 1.1rem; color: #666; margin-bottom: 2rem;">
                <?php if ($is_tutorial_mode): ?>
                    Berikut adalah fitur-fitur utama yang bisa Anda gunakan:
                <?php else: ?>
                    Terima kasih telah mendaftar! Mari kita kenali fitur-fitur MaksiKongsi:
                <?php endif; ?>
            </p>

            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">📤</div>
                    <h3>Upload Mudah</h3>
                    <p>Upload dokumen magang dengan drag & drop. Support PDF, DOCX, JPG, dan lainnya.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🔔</div>
                    <h3>Notifikasi Real-time</h3>
                    <p>Dapatkan notifikasi instan saat dokumen Anda direview atau disetujui admin.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">👨‍🏫</div>
                    <h3>Mentor Support</h3>
                    <p>Komunikasi langsung dengan mentor melalui sistem chat dan feedback.</p>
                </div>
            </div>
        </div>

        <!-- STEP 1: Timeline Preview -->
        <div class="step-content" id="step-1">
            <h2 style="text-align: center; color: #005A9C; margin-bottom: 1rem;">
                🗓️ Timeline Magang Anda
            </h2>
            <p style="text-align: center; font-size: 1.05rem; color: #666; margin-bottom: 2rem;">
                Berikut adalah 9 tahapan yang akan Anda lalui:
            </p>

            <div class="timeline-preview">
                <div class="timeline-item">
                    <div class="timeline-number">0</div>
                    <div class="timeline-text">
                        <h4>Pembekalan & Orientasi</h4>
                        <p>Upload bukti kehadiran sesi pembekalan</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-number">1</div>
                    <div class="timeline-text">
                        <h4>Pengajuan Aplikasi</h4>
                        <p>Upload surat pengajuan dan proposal magang</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-number">2</div>
                    <div class="timeline-text">
                        <h4>Penerbitan Persetujuan</h4>
                        <p>Admin menerbitkan surat persetujuan</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-number">3</div>
                    <div class="timeline-text">
                        <h4>Pembekalan</h4>
                        <p>Ikuti sesi pembekalan dari BRPL</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-number">4</div>
                    <div class="timeline-text">
                        <h4>Penerbitan Surat Jalan</h4>
                        <p>Untuk peserta Pulau Kongsi (otomatis skip untuk kantor BRPL)</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-number">5</div>
                    <div class="timeline-text">
                        <h4>Pelaksanaan Magang</h4>
                        <p>Upload logbook dan dokumentasi kegiatan</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-number">6</div>
                    <div class="timeline-text">
                        <h4>Seminar Hasil</h4>
                        <p>Presentasi hasil magang</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-number">7</div>
                    <div class="timeline-text">
                        <h4>Dokumen Akhir</h4>
                        <p>Upload laporan akhir dan video testimoni</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-number">8</div>
                    <div class="timeline-text">
                        <h4>Selesai & Sertifikat</h4>
                        <p>Terima sertifikat penyelesaian magang</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 2: Tutorial Video -->
        <div class="step-content" id="step-2">
            <h2 style="text-align: center; color: #005A9C; margin-bottom: 1rem;">
                🎥 Tutorial Singkat
            </h2>
            <p style="text-align: center; font-size: 1.05rem; color: #666; margin-bottom: 2rem;">
                Tonton video 3 menit ini untuk memahami cara menggunakan sistem:
            </p>

            <div class="video-container">
                <div class="video-placeholder">
                    <div style="font-size: 4rem; margin-bottom: 1rem;">📹</div>
                    <div>Video Tutorial (Coming Soon)</div>
                    <small style="opacity: 0.7; margin-top: 0.5rem; display: block;">
                        Admin akan menambahkan video tutorial di sini
                    </small>
                </div>
            </div>

            <p style="text-align: center; color: #666; margin-top: 1rem;">
                <em>💡 Tip: Bookmark halaman ini untuk akses cepat ke tutorial!</em>
            </p>
        </div>

        <!-- STEP 3: Tips & Start -->
        <div class="step-content" id="step-3">
            <h2 style="text-align: center; color: #005A9C; margin-bottom: 1rem;">
                💡 Tips Sukses Magang
            </h2>
            <p style="text-align: center; font-size: 1.05rem; color: #666; margin-bottom: 2rem;">
                Ikuti tips berikut agar magang Anda lancar:
            </p>

            <div class="tips-list">
                <div class="tip-item">
                    <div class="tip-icon">📄</div>
                    <div class="tip-text">
                        <strong>Siapkan Dokumen dalam Format PDF</strong>
                        <p>Semua dokumen wajib di-upload dalam format PDF untuk kemudahan review.</p>
                    </div>
                </div>
                <div class="tip-item">
                    <div class="tip-icon">⏰</div>
                    <div class="tip-text">
                        <strong>Upload H+2 Setelah Kegiatan</strong>
                        <p>Jangan tunda upload logbook. Paling lambat 2 hari setelah kegiatan.</p>
                    </div>
                </div>
                <div class="tip-item">
                    <div class="tip-icon">🔍</div>
                    <div class="tip-text">
                        <strong>Cek Dashboard Setiap Hari</strong>
                        <p>Admin akan memberikan feedback. Pastikan Anda cek notifikasi secara rutin.</p>
                    </div>
                </div>
                <div class="tip-item">
                    <div class="tip-icon">☁️</div>
                    <div class="tip-text">
                        <strong>Backup ke Google Drive</strong>
                        <p>Selalu backup dokumen penting Anda ke cloud storage.</p>
                    </div>
                </div>
                <div class="tip-item">
                    <div class="tip-icon">💬</div>
                    <div class="tip-text">
                        <strong>Gabung WhatsApp Group</strong>
                        <p>Join grup WhatsApp untuk info terkini dan diskusi dengan sesama peserta.</p>
                    </div>
                </div>
            </div>

            <div class="contact-box">
                <h3>📞 Butuh Bantuan?</h3>
                <p><strong>Telepon:</strong> +62 812-3456-7890</p>
                <p><strong>Email:</strong> magang@brpl.kkp.go.id</p>
                <p style="margin-top: 1rem; font-size: 0.95rem;">
                    <em>Tim admin siap membantu Senin-Jumat (08:00-16:00 WIB)</em>
                </p>
            </div>
        </div>

        <!-- Navigation -->
        <div class="nav-buttons">
            <button type="button" class="btn btn-secondary" id="prevBtn" onclick="changeStep(-1)" style="display: none;">
                ← Sebelumnya
            </button>
            
            <?php if ($is_tutorial_mode): ?>
                <!-- Mode Tutorial: Hanya tombol Lanjut dan Selesai -->
                <button type="button" class="btn btn-primary" id="nextBtn" onclick="changeStep(1)">
                    Lanjut →
                </button>
                <a href="user_dashboard.php" class="btn btn-primary" id="finishBtn" style="display: none;">
                    ✓ Selesai Lihat Tutorial
                </a>
            <?php else: ?>
                <!-- Mode Onboarding: Tombol normal untuk user baru -->
                <button type="button" class="btn btn-primary" id="nextBtn" onclick="changeStep(1)">
                    Lanjut →
                </button>
                <form method="post" style="display: none; flex: 1;" id="completeForm">
                    <input type="hidden" name="complete_onboarding" value="1">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        🚀 Mulai Magang Sekarang
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        let currentStep = 0;
        const totalSteps = 4;
        const isTutorialMode = <?php echo $is_tutorial_mode ? 'true' : 'false'; ?>;

        function changeStep(direction) {
            // Hide current step
            document.getElementById('step-' + currentStep).classList.remove('active');
            document.querySelector(`.progress-dot[data-step="${currentStep}"]`).classList.remove('active');

            // Calculate new step
            currentStep += direction;
            currentStep = Math.max(0, Math.min(currentStep, totalSteps - 1));

            // Show new step
            document.getElementById('step-' + currentStep).classList.add('active');
            document.querySelector(`.progress-dot[data-step="${currentStep}"]`).classList.add('active');

            // Update buttons
            updateButtons();
        }

        function updateButtons() {
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');
            const completeForm = document.getElementById('completeForm');
            const finishBtn = document.getElementById('finishBtn');

            // Show/hide prev button
            prevBtn.style.display = currentStep === 0 ? 'none' : 'block';

            // Show/hide next vs complete button
            if (currentStep === totalSteps - 1) {
                nextBtn.style.display = 'none';
                
                if (isTutorialMode) {
                    // Mode tutorial: tampilkan tombol Selesai
                    if (finishBtn) finishBtn.style.display = 'block';
                } else {
                    // Mode onboarding: tampilkan form complete
                    if (completeForm) completeForm.style.display = 'block';
                }
            } else {
                nextBtn.style.display = 'block';
                if (completeForm) completeForm.style.display = 'none';
                if (finishBtn) finishBtn.style.display = 'none';
            }
        }

        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowRight' && currentStep < totalSteps - 1) {
                changeStep(1);
            } else if (e.key === 'ArrowLeft' && currentStep > 0) {
                changeStep(-1);
            }
        });

        // Progress dot click navigation
        document.querySelectorAll('.progress-dot').forEach(dot => {
            dot.addEventListener('click', function() {
                const targetStep = parseInt(this.dataset.step);
                if (targetStep !== currentStep) {
                    document.getElementById('step-' + currentStep).classList.remove('active');
                    document.querySelector(`.progress-dot[data-step="${currentStep}"]`).classList.remove('active');
                    
                    currentStep = targetStep;
                    
                    document.getElementById('step-' + currentStep).classList.add('active');
                    this.classList.add('active');
                    
                    updateButtons();
                }
            });
        });
    </script>
</body>
</html>
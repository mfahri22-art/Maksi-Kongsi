<?php
session_start();
require_once 'includes/db.php';

// ========================================
// STATISTICS
// ========================================
$stmt_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
$total_users = $stmt_users->fetchColumn();

$stmt_completed = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND internship_stage = '8_selesai'");
$total_completed = $stmt_completed->fetchColumn();

$stmt_active = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND internship_stage != '8_selesai'");
$total_active = $stmt_active->fetchColumn();

// University Rankings
$stmt_univ = $pdo->query("
    SELECT institution, COUNT(*) as total 
    FROM users 
    WHERE role = 'user' AND institution IS NOT NULL AND institution != '' 
    GROUP BY institution 
    ORDER BY total DESC 
    LIMIT 10
");
$university_rankings = $stmt_univ->fetchAll(PDO::FETCH_ASSOC);

// Find max for percentage calculation
$max_univ_count = !empty($university_rankings) ? $university_rankings[0]['total'] : 1;

// Document Statistics
$stmt_docs_submitted = $pdo->query("SELECT COUNT(*) FROM internship_submissions WHERE status = 'submitted'");
$docs_submitted = $stmt_docs_submitted->fetchColumn();

$stmt_docs_approved = $pdo->query("SELECT COUNT(*) FROM internship_submissions WHERE status = 'approved'");
$docs_approved = $stmt_docs_approved->fetchColumn();

$stmt_docs_rejected = $pdo->query("SELECT COUNT(*) FROM internship_submissions WHERE status = 'rejected'");
$docs_rejected = $stmt_docs_rejected->fetchColumn();

$stmt_docs_total = $pdo->query("SELECT COUNT(*) FROM internship_submissions");
$docs_total = $stmt_docs_total->fetchColumn();

// Recent Participants
$stmt_recent = $pdo->query("
    SELECT id, fullname, institution, photo_path, created_at 
    FROM users 
    WHERE role = 'user' 
    ORDER BY created_at DESC 
    LIMIT 12
");
$recent_participants = $stmt_recent->fetchAll(PDO::FETCH_ASSOC);

// Stage Distribution
$stages_distribution = [];
$all_stages = [
    '1_pengajuan_aplikasi' => ['label' => 'Pengajuan', 'icon' => 'file-plus', 'color' => '#17a2b8'],
    '2_penerbitan_persetujuan' => ['label' => 'Persetujuan', 'icon' => 'check-circle', 'color' => '#6f42c1'],
    '3_pembekalan' => ['label' => 'Pembekalan', 'icon' => 'mic', 'color' => '#fd7e14'],
    '4_penerbitan_surat_jalan' => ['label' => 'Surat Jalan', 'icon' => 'navigation', 'color' => '#20c997'],
    '5_pelaksanaan_magang' => ['label' => 'Pelaksanaan', 'icon' => 'play-circle', 'color' => '#ffc107'],
    '6_seminar_hasil' => ['label' => 'Seminar', 'icon' => 'bar-chart-2', 'color' => '#e83e8c'],
    '7_dokumen_akhir' => ['label' => 'Dokumen Akhir', 'icon' => 'upload-cloud', 'color' => '#dc3545'],
    '8_selesai' => ['label' => 'Selesai', 'icon' => 'award', 'color' => '#28a745']
];

foreach ($all_stages as $key => $data) {
    $stmt_stage = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'user' AND internship_stage = ?");
    $stmt_stage->execute([$key]);
    $count = $stmt_stage->fetchColumn();
    
    if ($count > 0) {
        $stages_distribution[] = [
            'label' => $data['label'],
            'icon' => $data['icon'],
            'color' => $data['color'],
            'count' => $count,
            'percentage' => ($total_users > 0) ? round(($count / $total_users) * 100, 1) : 0
        ];
    }
}

// Redirect if logged in
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
    if ($role === 'admin' || $role === 'superadmin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: user_dashboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MaksiKongsi - Sistem Manajemen Magang BRPL KKP</title>
    
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/feather-icons"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            overflow-x: hidden;
            color: #1a1a1a;
            background: #fff;
        }

        /* Hero Section */
        .hero {
            min-height: 85vh;
            background: linear-gradient(135deg, #005A9C 0%, #00B4D8 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding: 120px 2rem 6rem;
        }

        .hero::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 50%, rgba(255,255,255,0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255,255,255,0.1) 0%, transparent 50%);
        }

        .wave {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 150px;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1200 120'%3E%3Cpath d='M0,0V46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5C438.64,32.43,512.34,53.67,583,72.05c69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1113-14.29,1200,52.47V0Z' opacity='.25' fill='%23ffffff'/%3E%3Cpath d='M0,0V15.81C13,36.92,27.64,56.86,47.69,72.05,99.41,111.27,165,111,224.58,91.58c31.15-10.15,60.09-26.07,89.67-39.8,40.92-19,84.73-46,130.83-49.67,36.26-2.85,70.9,9.42,98.6,31.56,31.77,25.39,62.32,62,103.63,73,40.44,10.79,81.35-6.69,119.13-24.28s75.16-39,116.92-43.05c59.73-5.85,113.28,22.88,168.9,38.84,30.2,8.66,59,6.17,87.09-7.5,22.43-10.89,48-26.93,60.65-49.24V0Z' opacity='.5' fill='%23ffffff'/%3E%3Cpath d='M0,0V5.63C149.93,59,314.09,71.32,475.83,42.57c43-7.64,84.23-20.12,127.61-26.46,59-8.63,112.48,12.24,165.56,35.4C827.93,77.22,886,95.24,951.2,90c86.53-7,172.46-45.71,248.8-84.81V0Z' fill='%23ffffff'/%3E%3C/svg%3E") no-repeat bottom;
            background-size: cover;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            text-align: center;
            color: white;
            max-width: 1000px;
            padding: 2rem;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(10px);
            padding: 0.7rem 1.8rem;
            border-radius: 50px;
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .hero-content h1 {
            font-size: 3.8rem;
            font-weight: 900;
            margin-bottom: 1.5rem;
            line-height: 1.15;
            letter-spacing: -0.02em;
        }

        .hero-highlight {
            background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: inline-block;
        }

        .hero-content p {
            font-size: 1.3rem;
            margin-bottom: 3rem;
            opacity: 0.95;
            line-height: 1.7;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }

        .hero-buttons {
            display: flex;
            gap: 1.5rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-hero {
            padding: 1.2rem 3rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.7rem;
            position: relative;
            overflow: hidden;
        }

        .btn-hero::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn-hero:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-hero span {
            position: relative;
            z-index: 1;
        }

        .btn-hero i {
            position: relative;
            z-index: 1;
        }

        .btn-hero-primary {
            background: white;
            color: #005A9C;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        .btn-hero-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.3);
        }

        .btn-hero-secondary {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border: 2px solid white;
            backdrop-filter: blur(10px);
        }

        .btn-hero-secondary:hover {
            background: white;
            color: #005A9C;
        }

        /* Info Banner */
        .info-banner {
            background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
            padding: 1.2rem 2rem;
            text-align: center;
            color: #333;
            font-weight: 600;
            font-size: 1rem;
            box-shadow: 0 4px 20px rgba(255, 165, 0, 0.3);
        }

        .info-banner i {
            margin-right: 0.5rem;
            animation: ring 2s ease-in-out infinite;
        }

        @keyframes ring {
            0%, 100% { transform: rotate(0deg); }
            10%, 30% { transform: rotate(-15deg); }
            20%, 40% { transform: rotate(15deg); }
        }

        /* Stats Section */
        .stats {
            padding: 5rem 2rem;
            background: white;
            position: relative;
            margin-top: -50px;
            z-index: 2;
        }

        .stats-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .stat-card {
            text-align: center;
            padding: 2.5rem 2rem;
            border-radius: 24px;
            background: white;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #005A9C, #00B4D8);
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 20px 60px rgba(0, 90, 156, 0.2);
            border-color: #00B4D8;
        }

        .stat-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, #005A9C 0%, #00B4D8 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 10px 30px rgba(0, 90, 156, 0.3);
        }

        .stat-number {
            font-size: 3.5rem;
            font-weight: 900;
            background: linear-gradient(135deg, #005A9C 0%, #00B4D8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            line-height: 1;
        }

        .stat-label {
            color: #666;
            font-size: 1.05rem;
            font-weight: 600;
        }

        /* Section Styling */
        .section {
            padding: 5rem 2rem;
        }

        .section-white {
            background: white;
        }

        .section-gray {
            background: linear-gradient(180deg, #f8f9fa 0%, #ffffff 100%);
        }

        .section-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }

        .section-badge {
            display: inline-block;
            background: linear-gradient(135deg, #005A9C 0%, #00B4D8 100%);
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 1rem;
        }

        .section-title {
            font-size: 3rem;
            font-weight: 900;
            color: #1a1a1a;
            margin-bottom: 1rem;
            line-height: 1.2;
        }

        .section-title .highlight {
            background: linear-gradient(135deg, #005A9C 0%, #00B4D8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .section-subtitle {
            font-size: 1.2rem;
            color: #666;
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.7;
        }

        /* Process Timeline */
        .process-timeline {
            position: relative;
            padding: 3rem 0;
        }

        .timeline-line {
            position: absolute;
            top: 50%;
            left: 5%;
            right: 5%;
            height: 4px;
            background: #e9ecef;
            transform: translateY(-50%);
            z-index: 0;
        }

        .timeline-progress {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background: linear-gradient(90deg, #005A9C, #00B4D8);
            width: 0%;
            transition: width 2s ease;
            box-shadow: 0 0 20px rgba(0, 180, 216, 0.5);
        }

        .timeline-steps {
            display: flex;
            justify-content: space-between;
            position: relative;
            z-index: 1;
        }

        .timeline-step {
            flex: 1;
            text-align: center;
            padding: 0 1rem;
        }

        .timeline-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 1rem;
            background: white;
            border: 4px solid #e9ecef;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            transition: all 0.4s ease;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .timeline-step.active .timeline-icon {
            border-color: #00B4D8;
            background: linear-gradient(135deg, #005A9C, #00B4D8);
            color: white;
            transform: scale(1.1);
        }

        .timeline-label {
            font-weight: 700;
            color: #666;
            font-size: 0.95rem;
            margin-top: 0.5rem;
        }

        .timeline-step.active .timeline-label {
            color: #005A9C;
        }

        /* University Rankings with Bar Chart */
        .chart-container {
            background: white;
            border-radius: 24px;
            padding: 3rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            margin-bottom: 3rem;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid #f8f9fa;
        }

        .chart-title {
            font-size: 1.8rem;
            font-weight: 800;
            color: #1a1a1a;
        }

        .chart-legend {
            display: flex;
            gap: 2rem;
            font-size: 0.9rem;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .legend-color {
            width: 20px;
            height: 20px;
            border-radius: 6px;
        }

        .univ-chart-wrapper {
            position: relative;
            height: 500px;
        }

        /* Document Stats Grid */
        .doc-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 2rem;
        }

        .doc-stat-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-left: 5px solid;
            position: relative;
            overflow: hidden;
        }

        .doc-stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, currentColor 0%, transparent 70%);
            opacity: 0.05;
        }

        .doc-stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
        }

        .doc-stat-card.submitted { border-color: #ffc107; color: #ffc107; }
        .doc-stat-card.approved { border-color: #28a745; color: #28a745; }
        .doc-stat-card.rejected { border-color: #dc3545; color: #dc3545; }
        .doc-stat-card.total { border-color: #005A9C; color: #005A9C; }

        .doc-stat-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }

        .doc-stat-number {
            font-size: 3rem;
            font-weight: 900;
            margin-bottom: 0.5rem;
            line-height: 1;
        }

        .doc-stat-label {
            color: #666;
            font-weight: 600;
            font-size: 1rem;
        }

        /* Stage Distribution */
        .stages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }

        .stage-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-top: 4px solid;
        }

        .stage-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
        }

        .stage-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .stage-label-wrapper {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .stage-icon-small {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .stage-label {
            font-weight: 700;
            color: #1a1a1a;
            font-size: 1.1rem;
        }

        .stage-count {
            font-size: 2.2rem;
            font-weight: 900;
            line-height: 1;
        }

        .stage-bar {
            height: 10px;
            background: #f1f3f5;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 0.8rem;
        }

        .stage-progress {
            height: 100%;
            border-radius: 10px;
            transition: width 1.5s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 0 10px currentColor;
        }

        .stage-percentage {
            color: #666;
            font-size: 0.95rem;
            font-weight: 700;
        }

        /* Recent Participants */
        .participants-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 2rem;
        }

        .participant-card {
            background: white;
            padding: 2rem 1.5rem;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .participant-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #005A9C, #00B4D8);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .participant-card:hover::before {
            transform: scaleX(1);
        }

        .participant-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 90, 156, 0.15);
        }

        .participant-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 1.2rem;
            border: 4px solid #00B4D8;
            box-shadow: 0 8px 20px rgba(0, 180, 216, 0.3);
        }

        .participant-name {
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 0.4rem;
            font-size: 1rem;
        }

        .participant-univ {
            color: #666;
            font-size: 0.85rem;
            margin-bottom: 0.6rem;
            line-height: 1.4;
        }

        .participant-date {
            color: #999;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.3rem;
        }

        /* Features Grid */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2.5rem;
        }

        .feature-card {
            background: white;
            padding: 3rem 2.5rem;
            border-radius: 24px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #005A9C, #00B4D8);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.4s ease;
        }

        .feature-card:hover::before {
            transform: scaleX(1);
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 90, 156, 0.15);
            border-color: #00B4D8;
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #005A9C 0%, #00B4D8 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0, 90, 156, 0.3);
        }

        .feature-card h3 {
            color: #1a1a1a;
            font-size: 1.6rem;
            margin-bottom: 1rem;
            font-weight: 800;
        }

        .feature-card p {
            color: #666;
            line-height: 1.8;
            font-size: 1.05rem;
        }

        /* CTA */
        .cta {
            padding: 6rem 2rem;
            background: linear-gradient(135deg, #005A9C 0%, #00B4D8 100%);
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .cta::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: grid-move 20s linear infinite;
        }

        @keyframes grid-move {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        .cta-content {
            position: relative;
            z-index: 1;
            max-width: 900px;
            margin: 0 auto;
        }

        .cta h2 {
            font-size: 3.2rem;
            font-weight: 900;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .cta p {
            font-size: 1.35rem;
            margin-bottom: 3rem;
            opacity: 0.95;
            line-height: 1.7;
        }

        .cta-stats {
            display: flex;
            justify-content: center;
            gap: 3rem;
            margin-top: 3rem;
            flex-wrap: wrap;
        }

        .cta-stat {
            text-align: center;
        }

        .cta-stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            margin-bottom: 0.3rem;
        }

        .cta-stat-label {
            font-size: 0.95rem;
            opacity: 0.9;
        }

        /* Footer */
        .footer {
            background: #0a0e27;
            color: #8b92b0;
            padding: 4rem 2rem 0;
            position: relative;
            overflow: hidden;
        }

        .footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #005A9C, #00B4D8, #FFD700, #00B4D8, #005A9C);
            background-size: 200% 100%;
            animation: gradient-shift 5s ease infinite;
        }

        @keyframes gradient-shift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .footer-top {
            max-width: 1200px;
            margin: 0 auto 3rem;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 3rem;
        }

        .footer-brand h3 {
            font-size: 2.2rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #00B4D8 0%, #FFD700 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 900;
        }

        .footer-brand p {
            line-height: 1.8;
            margin-bottom: 2rem;
            color: #a8afc7;
        }

        .footer-section h4 {
            color: #fff;
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
            position: relative;
            padding-bottom: 0.8rem;
            font-weight: 700;
        }

        .footer-section h4::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background: linear-gradient(90deg, #00B4D8, transparent);
            border-radius: 3px;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 1rem;
        }

        .footer-links a {
            color: #8b92b0;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.7rem;
            font-size: 0.95rem;
        }

        .footer-links a:hover {
            color: #00B4D8;
            padding-left: 10px;
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .social-link {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8b92b0;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .social-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #005A9C, #00B4D8);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .social-link:hover {
            transform: translateY(-5px) rotate(5deg);
            color: white;
        }

        .social-link:hover::before {
            opacity: 1;
        }

        .social-link i {
            position: relative;
            z-index: 1;
        }

        .footer-contact-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1.2rem;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .footer-contact-item:hover {
            background: rgba(0, 180, 216, 0.1);
            transform: translateX(8px);
        }

        .footer-contact-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #005A9C, #00B4D8);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            flex-shrink: 0;
        }

        .footer-contact-info strong {
            color: #fff;
            display: block;
            margin-bottom: 0.4rem;
            font-size: 0.95rem;
        }

        .footer-contact-info a {
            color: #00B4D8;
            text-decoration: none;
            font-weight: 600;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding: 2.5rem 0;
            margin-top: 3rem;
        }

        .footer-bottom-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .footer-copyright {
            color: #6b7394;
            font-size: 0.95rem;
        }

        .footer-copyright a {
            color: #00B4D8;
            text-decoration: none;
            font-weight: 700;
        }

        .footer-links-bottom {
            display: flex;
            gap: 2.5rem;
            list-style: none;
        }

        .footer-links-bottom a {
            color: #8b92b0;
            text-decoration: none;
            transition: color 0.3s ease;
            font-size: 0.9rem;
        }

        .footer-links-bottom a:hover {
            color: #00B4D8;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-content h1 {
                font-size: 2.5rem;
            }

            .section-title {
                font-size: 2.2rem;
            }

            .footer-top {
                grid-template-columns: 1fr;
            }

            .timeline-steps {
                flex-direction: column;
                gap: 2rem;
            }

            .timeline-line {
                display: none;
            }

            .participants-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            }

            .cta h2 {
                font-size: 2.2rem;
            }

            .footer-bottom-content {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>

<?php require_once 'includes/header.php'; ?>

    <!-- Info Banner -->
    <div class="info-banner">
        <i data-feather="bell"></i>
        <strong>Pendaftaran Magang Batch 2025 Dibuka!</strong> | Periode: 1 Januari - 31 Maret 2025
    </div>

    <!-- Hero -->
    <section class="hero">
        <div class="wave"></div>
        <div class="hero-content">
            <div class="hero-badge">
                <i data-feather="award" style="width: 20px; height: 20px;"></i>
                Platform Magang Digital BRPL KKP
            </div>
            <h1>
                Kelola Magang Lebih <span class="hero-highlight">Mudah & Terstruktur</span>
            </h1>
            <p>
                Platform digital modern untuk mengelola seluruh proses magang di Balai Riset Perikanan Laut (BRPL) 
                dengan sistem tracking real-time, notifikasi otomatis, dan dokumentasi terintegrasi
            </p>
            <div class="hero-buttons">
                <a href="register.php" class="btn-hero btn-hero-primary">
                    <i data-feather="user-plus" style="width: 22px; height: 22px;"></i>
                    <span>Daftar Gratis</span>
                </a>
                <a href="login.php" class="btn-hero btn-hero-secondary">
                    <i data-feather="log-in" style="width: 22px; height: 22px;"></i>
                    <span>Login</span>
                </a>
            </div>
        </div>
    </section>

    <!-- Stats -->
    <section class="stats">
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon">
                    <i data-feather="users" style="width: 40px; height: 40px;"></i>
                </div>
                <div class="stat-number" data-target="<?= $total_users ?>">0</div>
                <div class="stat-label">Total Peserta Magang</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i data-feather="trending-up" style="width: 40px; height: 40px;"></i>
                </div>
                <div class="stat-number" data-target="<?= $total_active ?>">0</div>
                <div class="stat-label">Magang Aktif</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i data-feather="award" style="width: 40px; height: 40px;"></i>
                </div>
                <div class="stat-number" data-target="<?= $total_completed ?>">0</div>
                <div class="stat-label">Selesai Magang</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i data-feather="layers" style="width: 40px; height: 40px;"></i>
                </div>
                <div class="stat-number" data-target="9">0</div>
                <div class="stat-label">Tahapan Proses</div>
            </div>
        </div>
    </section>

    <!-- Process Timeline -->
    <section class="section section-white">
        <div class="section-container">
            <div class="section-header">
                <div class="section-badge">Alur Proses</div>
                <h2 class="section-title">9 Tahapan <span class="highlight">Magang Terstruktur</span></h2>
                <p class="section-subtitle">
                    Proses magang yang jelas dan terukur dengan sistem tracking otomatis di setiap tahap
                </p>
            </div>

            <div class="process-timeline">
                <div class="timeline-line">
                    <div class="timeline-progress" style="width: 100%;"></div>
                </div>
                <div class="timeline-steps">
                    <?php 
                    $timeline_steps = [
                        ['icon' => 'file-plus', 'label' => 'Pengajuan'],
                        ['icon' => 'check-circle', 'label' => 'Persetujuan'],
                        ['icon' => 'mic', 'label' => 'Pembekalan'],
                        ['icon' => 'play-circle', 'label' => 'Pelaksanaan'],
                        ['icon' => 'bar-chart-2', 'label' => 'Seminar'],
                        ['icon' => 'upload-cloud', 'label' => 'Dokumen'],
                        ['icon' => 'award', 'label' => 'Sertifikat']
                    ];
                    foreach ($timeline_steps as $index => $step): 
                    ?>
                        <div class="timeline-step active">
                            <div class="timeline-icon">
                                <i data-feather="<?= $step['icon'] ?>" style="width: 28px; height: 28px;"></i>
                            </div>
                            <div class="timeline-label"><?= $step['label'] ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Document Statistics -->
    <section class="section section-gray">
        <div class="section-container">
            <div class="section-header">
                <div class="section-badge">Real-time Data</div>
                <h2 class="section-title">Statistik <span class="highlight">Dokumen Aktif</span></h2>
                <p class="section-subtitle">
                    Monitoring aktivitas pengajuan dokumen secara real-time dengan transparansi penuh
                </p>
            </div>

            <div class="doc-stats-grid">
                <div class="doc-stat-card submitted">
                    <div class="doc-stat-icon">⏳</div>
                    <div class="doc-stat-number"><?= $docs_submitted ?></div>
                    <div class="doc-stat-label">Menunggu Review</div>
                </div>
                <div class="doc-stat-card approved">
                    <div class="doc-stat-icon">✅</div>
                    <div class="doc-stat-number"><?= $docs_approved ?></div>
                    <div class="doc-stat-label">Disetujui</div>
                </div>
                <div class="doc-stat-card rejected">
                    <div class="doc-stat-icon">❌</div>
                    <div class="doc-stat-number"><?= $docs_rejected ?></div>
                    <div class="doc-stat-label">Ditolak</div>
                </div>
                <div class="doc-stat-card total">
                    <div class="doc-stat-icon">📊</div>
                    <div class="doc-stat-number"><?= $docs_total ?></div>
                    <div class="doc-stat-label">Total Dokumen</div>
                </div>
            </div>
        </div>
    </section>

    <!-- University Rankings with Chart -->
    <section class="section section-white">
        <div class="section-container">
            <div class="section-header">
                <div class="section-badge">Top Institutions</div>
                <h2 class="section-title">Peringkat <span class="highlight">Universitas/Institusi</span></h2>
                <p class="section-subtitle">
                    10 institusi pendidikan teratas dengan jumlah peserta magang terbanyak
                </p>
            </div>

            <?php if (!empty($university_rankings)): ?>
                <div class="chart-container">
                    <div class="chart-header">
                        <div class="chart-title">📊 Diagram Interaktif Peserta Magang</div>
                        <div class="chart-legend">
                            <div class="legend-item">
                                <div class="legend-color" style="background: linear-gradient(135deg, #005A9C, #00B4D8);"></div>
                                <span>Jumlah Peserta</span>
                            </div>
                        </div>
                    </div>
                    <div class="univ-chart-wrapper">
                        <canvas id="univChart"></canvas>
                    </div>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 4rem;">Belum ada data institusi.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Stage Distribution -->
    <section class="section section-gray">
        <div class="section-container">
            <div class="section-header">
                <div class="section-badge">Live Analytics</div>
                <h2 class="section-title">Distribusi <span class="highlight">Tahapan Magang</span></h2>
                <p class="section-subtitle">
                    Visualisasi real-time sebaran peserta di setiap tahap proses magang
                </p>
            </div>

            <?php if (!empty($stages_distribution)): ?>
                <div class="stages-grid">
                    <?php foreach ($stages_distribution as $stage): ?>
                        <div class="stage-card" style="border-color: <?= $stage['color'] ?>;">
                            <div class="stage-header">
                                <div class="stage-label-wrapper">
                                    <div class="stage-icon-small" style="background: <?= $stage['color'] ?>;">
                                        <i data-feather="<?= $stage['icon'] ?>" style="width: 20px; height: 20px;"></i>
                                    </div>
                                    <div class="stage-label"><?= htmlspecialchars($stage['label']) ?></div>
                                </div>
                                <div class="stage-count" style="color: <?= $stage['color'] ?>;"><?= $stage['count'] ?></div>
                            </div>
                            <div class="stage-bar">
                                <div class="stage-progress" style="width: 0%; background: <?= $stage['color'] ?>;" data-percent="<?= $stage['percentage'] ?>"></div>
                            </div>
                            <div class="stage-percentage">
                                <strong style="color: <?= $stage['color'] ?>;"><?= $stage['percentage'] ?>%</strong> dari total peserta
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 4rem;">Belum ada data distribusi tahapan.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Recent Participants -->
    <section class="section section-white">
        <div class="section-container">
            <div class="section-header">
                <div class="section-badge">New Members</div>
                <h2 class="section-title">Peserta <span class="highlight">Magang Terbaru</span></h2>
                <p class="section-subtitle">
                    Mahasiswa yang baru saja bergabung dengan program magang BRPL KKP
                </p>
            </div>

            <?php if (!empty($recent_participants)): ?>
                <div class="participants-grid">
                    <?php foreach ($recent_participants as $participant): 
                        $photo_src = $participant['photo_path'] ?: 'default.png';
                        if (filter_var($photo_src, FILTER_VALIDATE_URL)) {
                            $photo_url = $photo_src;
                        } else {
                            $photo_url = '/maksi_kongsi/assets/uploads/photos/' . $photo_src;
                        }
                    ?>
                        <div class="participant-card">
                            <img src="<?= htmlspecialchars($photo_url) ?>" alt="<?= htmlspecialchars($participant['fullname']) ?>" class="participant-photo" onerror="this.src='/maksi_kongsi/assets/uploads/photos/default.png';">
                            <div class="participant-name"><?= htmlspecialchars($participant['fullname']) ?></div>
                            <div class="participant-univ"><?= htmlspecialchars($participant['institution'] ?: 'Institusi tidak tercatat') ?></div>
                            <div class="participant-date">
                                <i data-feather="calendar" style="width: 12px; height: 12px;"></i>
                                <?= date('d M Y', strtotime($participant['created_at'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 4rem;">Belum ada peserta yang mendaftar.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Features -->
    <section class="section section-gray" id="features">
        <div class="section-container">
            <div class="section-header">
                <div class="section-badge">Why Choose Us</div>
                <h2 class="section-title">Fitur <span class="highlight">Unggulan</span></h2>
                <p class="section-subtitle">
                    Sistem lengkap untuk memudahkan proses magang dari pendaftaran hingga sertifikasi
                </p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-feather="upload-cloud" style="color: white; width: 40px; height: 40px;"></i>
                    </div>
                    <h3>Upload Dokumen Mudah</h3>
                    <p>
                        Sistem drag & drop yang intuitif untuk upload dokumen magang. 
                        Support berbagai format file dengan validasi otomatis dan preview real-time.
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-feather="activity" style="color: white; width: 40px; height: 40px;"></i>
                    </div>
                    <h3>Tracking Real-time</h3>
                    <p>
                        Pantau progress magang secara real-time dengan visual timeline yang interaktif. 
                        Notifikasi push untuk setiap perubahan status.
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-feather="bell" style="color: white; width: 40px; height: 40px;"></i>
                    </div>
                    <h3>Notifikasi Otomatis</h3>
                    <p>
                        Dapatkan notifikasi instan untuk setiap update status dokumen, 
                        jadwal kegiatan, dan reminder deadline penting.
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-feather="users" style="color: white; width: 40px; height: 40px;"></i>
                    </div>
                    <h3>Komunikasi Mentor</h3>
                    <p>
                        Komunikasi langsung dengan mentor dan admin melalui sistem feedback 
                        terintegrasi dengan histori lengkap percakapan.
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-feather="shield" style="color: white; width: 40px; height: 40px;"></i>
                    </div>
                    <h3>Data Aman & Terenkripsi</h3>
                    <p>
                        Semua dokumen dan data pribadi tersimpan dengan sistem enkripsi SSL/TLS 
                        dan backup otomatis harian untuk keamanan maksimal.
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-feather="book-open" style="color: white; width: 40px; height: 40px;"></i>
                    </div>
                    <h3>Tutorial Interaktif</h3>
                    <p>
                        Panduan lengkap dengan wizard onboarding 4 langkah, video tutorial step-by-step, 
                        dan dokumentasi komprehensif untuk memudahkan penggunaan sistem.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta">
        <div class="cta-content">
            <h2>Siap Memulai Pengalaman Magang Terbaik?</h2>
            <p>
                Bergabunglah dengan <strong><?= $total_users ?></strong> peserta magang lainnya di BRPL KKP 
                dan rasakan kemudahan sistem manajemen magang digital yang modern dan efisien
            </p>
            <a href="register.php" class="btn-hero btn-hero-primary" style="background: white; color: #005A9C;">
                <i data-feather="rocket" style="width: 24px; height: 24px;"></i>
                <span>Daftar Sekarang - Gratis!</span>
            </a>
            
            <div class="cta-stats">
                <div class="cta-stat">
                    <div class="cta-stat-number"><?= $total_users ?>+</div>
                    <div class="cta-stat-label">Peserta Aktif</div>
                </div>
                <div class="cta-stat">
                    <div class="cta-stat-number"><?= count($university_rankings) ?>+</div>
                    <div class="cta-stat-label">Universitas</div>
                </div>
                <div class="cta-stat">
                    <div class="cta-stat-number">98%</div>
                    <div class="cta-stat-label">Kepuasan</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer" id="tentang">
        <div class="footer-top">
            <div class="footer-brand">
                <h3><span>🌊</span> MaksiKongsi</h3>
                <p>
                    Sistem Manajemen Magang Digital BRPL KKP - Platform modern untuk proses magang yang lebih terstruktur, 
                    efisien, dan transparan. Digitalisasi proses magang untuk generasi masa depan.
                </p>
                <div class="social-links">
                    <a href="#" class="social-link" title="Facebook">
                        <i data-feather="facebook"></i>
                    </a>
                    <a href="#" class="social-link" title="Instagram">
                        <i data-feather="instagram"></i>
                    </a>
                    <a href="#" class="social-link" title="Twitter">
                        <i data-feather="twitter"></i>
                    </a>
                    <a href="#" class="social-link" title="LinkedIn">
                        <i data-feather="linkedin"></i>
                    </a>
                    <a href="#" class="social-link" title="YouTube">
                        <i data-feather="youtube"></i>
                    </a>
                </div>
            </div>

            <div class="footer-section">
                <h4>Menu Cepat</h4>
                <ul class="footer-links">
                    <li><a href="login.php"><i data-feather="log-in" style="width: 16px;"></i> Login</a></li>
                    <li><a href="register.php"><i data-feather="user-plus" style="width: 16px;"></i> Registrasi</a></li>
                    <li><a href="#features"><i data-feather="star" style="width: 16px;"></i> Fitur</a></li>
                    <li><a href="#tentang"><i data-feather="info" style="width: 16px;"></i> Tentang</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h4>Sumber Daya</h4>
                <ul class="footer-links">
                    <li><a href="#"><i data-feather="book-open" style="width: 16px;"></i> Panduan</a></li>
                    <li><a href="#"><i data-feather="help-circle" style="width: 16px;"></i> FAQ</a></li>
                    <li><a href="#"><i data-feather="file-text" style="width: 16px;"></i> Kebijakan</a></li>
                    <li><a href="#"><i data-feather="shield" style="width: 16px;"></i> Privasi</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h4>Kontak</h4>
                <div class="footer-contact-item">
                    <div class="footer-contact-icon">
                        <i data-feather="phone" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div class="footer-contact-info">
                        <strong>Telepon</strong>
                        <a href="tel:+6281234567890">+62 812-3456-7890</a>
                    </div>
                </div>
                <div class="footer-contact-item">
                    <div class="footer-contact-icon">
                        <i data-feather="mail" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div class="footer-contact-info">
                        <strong>Email</strong>
                        <a href="mailto:magang@brpl.kkp.go.id">magang@brpl.kkp.go.id</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="footer-bottom-content">
                <div class="footer-copyright">
                    &copy; 2025 <a href="#">MaksiKongsi BRPL KKP</a>. All rights reserved. 
                    Developed with <span style="color: #ff6b6b;">❤️</span> for better internship management.
                </div>
                <ul class="footer-links-bottom">
                    <li><a href="#">Syarat & Ketentuan</a></li>
                    <li><a href="#">Kebijakan Privasi</a></li>
                    <li><a href="#">Sitemap</a></li>
                </ul>
            </div>
        </div>
    </footer>

    <script>
        // Counter Animation
        function animateCounter(element) {
            const target = parseInt(element.getAttribute('data-target'));
            const duration = 2000;
            const increment = target / (duration / 16);
            let current = 0;

            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    element.textContent = target;
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current);
                }
            }, 16);
        }

        // Intersection Observer
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    if (entry.target.classList.contains('stats')) {
                        const counters = entry.target.querySelectorAll('.stat-number');
                        counters.forEach(counter => animateCounter(counter));
                        observer.unobserve(entry.target);
                    }
                    
                    if (entry.target.classList.contains('stage-progress')) {
                        const percent = entry.target.getAttribute('data-percent');
                        setTimeout(() => {
                            entry.target.style.width = percent + '%';
                        }, 100);
                    }
                }
            });
        }, { threshold: 0.3 });

        observer.observe(document.querySelector('.stats'));
        document.querySelectorAll('.stage-progress').forEach(bar => observer.observe(bar));

        // University Chart
        <?php if (!empty($university_rankings)): ?>
        const ctx = document.getElementById('univChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_column($university_rankings, 'institution')) ?>,
                    datasets: [{
                        label: 'Jumlah Peserta',
                        data: <?= json_encode(array_column($university_rankings, 'total')) ?>,
                        backgroundColor: function(context) {
                            const chart = context.chart;
                            const {ctx, chartArea} = chart;
                            if (!chartArea) return null;
                            const gradient = ctx.createLinearGradient(0, chartArea.bottom, 0, chartArea.top);
                            gradient.addColorStop(0, '#005A9C');
                            gradient.addColorStop(1, '#00B4D8');
                            return gradient;
                        },
                        borderRadius: 10,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            padding: 12,
                            titleFont: {
                                size: 14,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: 13
                            },
                            callbacks: {
                                label: function(context) {
                                    return 'Peserta: ' + context.parsed.y + ' orang';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                font: {
                                    size: 12,
                                    weight: '600'
                                },
                                color: '#666'
                            },
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        },
                        x: {
                            ticks: {
                                font: {
                                    size: 11,
                                    weight: '600'
                                },
                                color: '#666',
                                maxRotation: 45,
                                minRotation: 45
                            },
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        }
        <?php endif; ?>

        // Feather Icons
        feather.replace();

        // Smooth Scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>
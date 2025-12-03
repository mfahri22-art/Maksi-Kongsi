<?php
// maksi_kongsi/api_stats.php
require_once 'includes/db.php';
require_once 'includes/crud_projects.php'; 

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate'); // Mencegah caching browser/proxy

// --- KREASI BARU: Database "Mini" untuk Branding Universitas ---
function getInstitutionVisuals($name) {
    $default = [
        'logo' => '/maksi_kongsi/assets/img/default_logo.png', // Fallback
        'color' => '#6c757d'
    ];

    $map = [
        'Universitas Pendidikan Indonesia' => [
            'logo' => '/maksi_kongsi/assets/img/upi.png', 
            'color' => '#D00000', // Merah
            'initials' => 'UPI'
        ],
        'Universitas Indonesia' => [
            'logo' => '/maksi_kongsi/assets/img/ui.png', // Asumsi ada
            'color' => '#fefe04ff', // Kuning
            'initials' => 'UI'
        ],
        'Universitas Gadjah Mada' => [
            'logo' => '/maksi_kongsi/assets/img/ugm.png', // Asumsi ada
            'color' => '#f59906ff', // Coklat
            'initials' => 'UGM'
        ],
        // Tambahkan universitas lain di sini
    ];

    $visuals = $map[$name] ?? $default;
    
    // Fallback: Jika logo masih default, gunakan huruf pertama
    if ($visuals === $default && strlen($name) > 2) {
        $visuals['initials'] = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $name), 0, 1));
    }

    return $visuals;
}
// -----------------------------------------------------------


try {
    // 1. Statistik Papan Skor (Tidak berubah)
    $total_users = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn(); 
    $total_completed = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE internship_stage = '8_selesai'")->fetchColumn();
    $total_submissions = (int)$pdo->query("SELECT COUNT(*) FROM internship_submissions")->fetchColumn();

    // 2. Peta Universitas (5 Teratas)
    $stmt_univ = $pdo->query("
        SELECT institution, COUNT(id) as count 
        FROM users 
        WHERE role = 'user' AND institution IS NOT NULL AND institution != ''
        GROUP BY institution 
        ORDER BY count DESC 
        LIMIT 5
    ");
    $university_breakdown = $stmt_univ->fetchAll(PDO::FETCH_ASSOC);
    
    $max_count = 0;
    if (!empty($university_breakdown)) {
        $max_count = max(array_column($university_breakdown, 'count'));
    }

    // --- PERBAIKAN: Tambahkan data logo, warna, dan max_count ---
    $processed_university_data = [];
    foreach ($university_breakdown as $univ) {
        $visuals = getInstitutionVisuals($univ['institution']);
        $processed_university_data[] = [
            'institution' => $univ['institution'],
            'count' => $univ['count'],
            'logo' => $visuals['logo'],
            'color' => $visuals['color'],
            'initials' => $visuals['initials'] ?? null
        ];
    }
    // -----------------------------------------------------

    // 3. Galeri Peserta Aktif
    $stmt_interns = $pdo->query("
        SELECT fullname, photo_path, institution 
        FROM users 
        WHERE role = 'user' AND internship_stage != '8_selesai'
        ORDER BY created_at DESC 
        LIMIT 12
    ");
    $active_interns = $stmt_interns->fetchAll(PDO::FETCH_ASSOC);

    // 4. Linimasa Aktivitas (Tidak berubah)
    $stmt_activity = $pdo->query("
        (
            SELECT 
                u.id, 
                u.fullname, 
                'user' as type, 
                'Baru saja bergabung' as activity_name, 
                u.institution, 
                u.created_at as activity_time
            FROM users u
            WHERE u.role = 'user'
        )
        UNION ALL
        (
            SELECT 
                u.id, 
                u.fullname, 
                'submission' as type, 
                s.submission_type as activity_name, 
                u.institution, 
                s.submitted_at as activity_time
            FROM internship_submissions s
            JOIN users u ON s.user_id = u.id
        )
        ORDER BY activity_time DESC
        LIMIT 10
    ");
    $recent_activity = $stmt_activity->fetchAll(PDO::FETCH_ASSOC);

    // Siapkan data untuk dikirim
    $data = [
        'scoreboard' => [
            'total_users' => $total_users,
            'total_completed' => $total_completed,
            'total_submissions' => $total_submissions
        ],
        'university_breakdown' => $processed_university_data,
        'max_university_count' => $max_count, 
        'active_interns' => $active_interns,
        'recent_activity' => $recent_activity
    ];

    echo json_encode($data);

} catch (PDOException $e) {
    echo json_encode(['error' => 'Gagal mengambil data: ' . $e->getMessage()]);
}
?>
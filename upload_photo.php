<?php
// maksi_kongsi/upload_photo.php
require_once 'includes/db.php';
require_once 'includes/crud_users.php';
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user']['id'];
$error_msg = '';
$upload_dir = __DIR__ . '/assets/uploads/photos/';
$redirect_url = 'user_dashboard.php';

// Pastikan folder 'photos' ada dan izinnya benar
if (!is_dir($upload_dir)) {
    // Kita coba buat folder jika belum ada
    if (!mkdir($upload_dir, 0755, true)) {
        $error_msg = 'ERROR: Folder upload tidak dapat dibuat. Hubungi Admin.';
        header('Location: ' . $redirect_url . '?error=' . urlencode($error_msg));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['profile_photo']['name'])) {
    
    $file = $_FILES['profile_photo'];
    $tmp_name = $file['tmp_name'];
    $orig_name = basename($file['name']);
    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
    
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
    $maxSize = 2 * 1024 * 1024; // 2MB

    if (!in_array($ext, $allowed_ext)) {
        $error_msg = 'Tipe file tidak diizinkan. Hanya JPG, PNG, GIF.';
    } elseif ($file['size'] > $maxSize) {
        $error_msg = 'File terlalu besar. Maksimal 2MB.';
    } else {
        // Buat nama file unik: user_ID_timestamp.ext
        $fileName = $user_id . '_' . time() . '.' . $ext;
        $destination = $upload_dir . $fileName;

        if (move_uploaded_file($tmp_name, $destination)) {
            // Hapus foto lama jika bukan 'default.png' dan bukan link eksternal
            $user_data = getUserDetails($user_id);
            if ($user_data && $user_data['photo_path'] && $user_data['photo_path'] !== 'default.png' && strpos($user_data['photo_path'], 'http') === false) {
                 $old_path = $upload_dir . $user_data['photo_path'];
                 if (file_exists($old_path)) {
                     @unlink($old_path); // Gunakan @ untuk menekan error jika gagal hapus
                 }
            }
            
            // Sukses! Update database (Simpan hanya nama file)
            $stmt = $pdo->prepare('UPDATE users SET photo_path = ? WHERE id = ?');
            $stmt->execute([$fileName, $user_id]);
            
            header('Location: ' . $redirect_url . '?status=photo_updated');
            exit;
        } else {
            $error_msg = 'Gagal memindahkan file yang diunggah. Cek izin folder.';
        }
    }
} else {
    // Hanya jika tidak ada file yang dipilih saat menekan tombol "Ganti Foto"
    $error_msg = 'Tidak ada file yang dipilih atau terjadi error saat upload.';
}

// Jika ada error, kembali ke dashboard dengan pesan error terenkripsi
header('Location: ' . $redirect_url . '?error=' . urlencode($error_msg));
exit;
?>
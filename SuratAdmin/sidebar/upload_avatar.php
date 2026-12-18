<?php
session_start();
include "../service/database.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(["success" => false, "message" => "Sesi habis, silakan login ulang."]);
    exit;
}

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["success" => false, "message" => "Tidak ada file yang diupload."]);
    exit;
}

$id   = $_SESSION['id'];
$file = $_FILES['avatar'];

$allowed_ext  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
$max_size     = 2 * 1024 * 1024; // 2MB
$ext          = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowed_ext)) {
    echo json_encode(["success" => false, "message" => "Format file tidak didukung. Gunakan JPG, PNG, WEBP, atau GIF."]);
    exit;
}

if ($file['size'] > $max_size) {
    echo json_encode(["success" => false, "message" => "Ukuran file maksimal 2MB."]);
    exit;
}

$upload_dir = "../image/uploads/avatar/";
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$new_filename = "avatar_" . $id . "_" . time() . "." . $ext;
$target_path  = $upload_dir . $new_filename;

if (!move_uploaded_file($file['tmp_name'], $target_path)) {
    echo json_encode(["success" => false, "message" => "Gagal menyimpan file di server."]);
    exit;
}

// Ambil path foto lama untuk dihapus (biar tidak numpuk file sampah)
$old_path = null;
$stmt = $db->prepare("SELECT profile FROM login WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($old_path);
$stmt->fetch();
$stmt->close();

$db_path = "image/uploads/avatar/" . $new_filename; // path relatif dari root SuratAdmin

$stmt = $db->prepare("UPDATE login SET profile = ? WHERE id = ?");
$stmt->bind_param("si", $db_path, $id);
$stmt->execute();
$stmt->close();

if ($old_path && file_exists("../" . $old_path)) {
    @unlink("../" . $old_path);
}

echo json_encode([
    "success"  => true,
    "message"  => "Foto profil berhasil diperbarui.",
    "file_url" => "../" . $db_path
]);
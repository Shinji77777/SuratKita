<?php
session_start();
include "../service/database.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(["success" => false, "message" => "Sesi habis, silakan login ulang."]);
    exit;
}

if (!isset($_FILES['banner']) || $_FILES['banner']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["success" => false, "message" => "Tidak ada file yang diupload."]);
    exit;
}

$id   = $_SESSION['id'];
$file = $_FILES['banner'];

$allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
$max_size    = 4 * 1024 * 1024; // 4MB, banner biasanya lebih besar
$ext         = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowed_ext)) {
    echo json_encode(["success" => false, "message" => "Format file tidak didukung. Gunakan JPG, PNG, WEBP, atau GIF."]);
    exit;
}

if ($file['size'] > $max_size) {
    echo json_encode(["success" => false, "message" => "Ukuran file maksimal 4MB."]);
    exit;
}

$upload_dir = "../image/uploads/banner/";
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$new_filename = "banner_" . $id . "_" . time() . "." . $ext;
$target_path  = $upload_dir . $new_filename;

if (!move_uploaded_file($file['tmp_name'], $target_path)) {
    echo json_encode(["success" => false, "message" => "Gagal menyimpan file di server."]);
    exit;
}

$old_path = null;
$stmt = $db->prepare("SELECT banner FROM login WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($old_path);
$stmt->fetch();
$stmt->close();

$db_path = "image/uploads/banner/" . $new_filename;

$stmt = $db->prepare("UPDATE login SET banner = ? WHERE id = ?");
$stmt->bind_param("si", $db_path, $id);
$stmt->execute();
$stmt->close();

if ($old_path && file_exists("../" . $old_path)) {
    @unlink("../" . $old_path);
}

echo json_encode([
    "success"  => true,
    "message"  => "Foto sampul berhasil diperbarui.",
    "file_url" => "../" . $db_path
]);
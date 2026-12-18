<?php
session_start();
include "../service/database.php";
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(["success" => false, "message" => "Sesi habis, silakan login ulang."]);
    exit;
}

$id = $_SESSION['id'];
$position = isset($_POST['position']) ? (int) $_POST['position'] : null;

if ($position === null || $position < 0 || $position > 100) {
    echo json_encode(["success" => false, "message" => "Posisi tidak valid."]);
    exit;
}

$stmt = $db->prepare("UPDATE login SET banner_position = ? WHERE id = ?");
$stmt->bind_param("ii", $position, $id);
$stmt->execute();
$stmt->close();

echo json_encode(["success" => true, "message" => "Posisi sampul disimpan."]);
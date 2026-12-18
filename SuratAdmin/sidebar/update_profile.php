<?php
session_start();
include "../service/database.php";

// Pastikan user sudah login
if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id       = $_SESSION['id'];
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $telepon  = trim($_POST['telepon'] ?? '');
    $bio      = trim($_POST['bio'] ?? '');

    // Batasi panjang bio sesuai maxlength di form (180 karakter)
    if (strlen($bio) > 180) {
        $bio = substr($bio, 0, 180);
    }

    $sql = "UPDATE login SET name1 = ?, username = ?, telepon = ?, bio = ? WHERE id = ?";
    $stmt = $db->prepare($sql);

    if ($stmt === false) {
        $_SESSION['profile_error'] = "Terjadi kesalahan pada server. Coba lagi nanti.";
        header("Location: profile.php");
        exit;
    }

    $stmt->bind_param("ssssi", $nama, $username, $telepon, $bio, $id);
    $stmt->execute();
    $stmt->close();

    // Update juga nama di session biar sidebar langsung ikut berubah
    $_SESSION['username'] = $nama;

    header("Location: profile.php");
    exit;
}

// Kalau diakses bukan lewat POST, tendang balik ke profile
header("Location: profile.php");
exit;
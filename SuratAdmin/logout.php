<?php
session_start();
include "service/database.php";

// Catat waktu logout & durasi sesi ini, kalau ada sesi aktivitas yang tercatat
if (isset($_SESSION['aktivitas_id'])) {
    $stmtLogout = $db->prepare("
        UPDATE aktivitas_login
        SET waktu_logout = NOW(),
            durasi_menit = TIMESTAMPDIFF(MINUTE, waktu_login, NOW())
        WHERE id = ?
    ");
    $stmtLogout->bind_param("i", $_SESSION['aktivitas_id']);
    $stmtLogout->execute();
    $stmtLogout->close();
}

if (isset($_SESSION['id'])) {
    // Sesi lama yang dulu nggak sempat logout (tab ditutup dll) dibekukan,
    // biar durasinya nggak terus bertambah di statistik
    $stmtOrphan = $db->prepare("
        UPDATE aktivitas_login
        SET waktu_logout = NOW(),
            durasi_menit = TIMESTAMPDIFF(MINUTE, waktu_login, NOW())
        WHERE user_id = ? AND waktu_logout IS NULL
    ");
    $stmtOrphan->bind_param("i", $_SESSION['id']);
    $stmtOrphan->execute();
    $stmtOrphan->close();

    // Sembunyikan semua histori user ini dari daftar "Histori Login Terbaru"
    // (barisnya tetap ada di database, jadi grafik statistik nggak ikut hilang)
    $stmtHide = $db->prepare("UPDATE aktivitas_login SET sembunyi = 1 WHERE user_id = ?");
    $stmtHide->bind_param("i", $_SESSION['id']);
    $stmtHide->execute();
    $stmtHide->close();
}

// Hapus semua data sesi & session-nya
$_SESSION = [];
session_unset();
session_destroy();

// Kalau datang dari halaman publik, balik ke halaman itu. Kalau tidak, ke login (admin).
$redirect = $_GET['redirect'] ?? '';

// hanya izinkan path lokal (cegah open redirect ke situs lain)
if ($redirect !== '' && $redirect[0] === '/' && substr($redirect, 0, 2) !== '//' && strpos($redirect, '\\') === false) {
    header("Location: " . $redirect);
} else {
    header("Location: login.php"); // default, untuk admin
}
exit; 
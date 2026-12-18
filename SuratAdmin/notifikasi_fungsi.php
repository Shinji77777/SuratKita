<?php
// ==========================================================
// KUMPULAN FUNGSI NOTIFIKASI
// File ini TIDAK bikin koneksi database sendiri.
// $db harus sudah ada duluan di file yang meng-include ini.
// ==========================================================

function buatNotifikasi($db, $user_id, $judul, $pesan, $link = null) {
    $stmt = $db->prepare("INSERT INTO notifikasi (user_id, judul, pesan, link, status_baca, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
    $stmt->bind_param("isss", $user_id, $judul, $pesan, $link);
    $stmt->execute();
    $stmt->close();
}

function hitungNotifikasiBelumDibaca($db, $user_id) {
    $stmt = $db->prepare("SELECT COUNT(*) AS total FROM notifikasi WHERE user_id = ? AND status_baca = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
    return (int) $total;
}
<?php
session_start();
include "service/database.php";

header('Content-Type: application/json');

// harus dalam proses login (belum verifikasi OTP)
if (!isset($_SESSION['pending_id'])) {
    echo json_encode(["status" => "error", "message" => "Sesi tidak valid, silakan login ulang."]);
    exit;
}

$id = $_SESSION['pending_id'];
$cooldownDetik = 60;

// ===== CEK COOLDOWN DI SERVER (jangan percaya JS/client) =====
if (isset($_SESSION['otp_last_sent'])) {
    $lewat = time() - $_SESSION['otp_last_sent'];
    if ($lewat < $cooldownDetik) {
        echo json_encode([
            "status" => "error",
            "message" => "Tunggu beberapa saat sebelum kirim ulang.",
            "sisa_cooldown" => $cooldownDetik - $lewat
        ]);
        exit;
    }
}

// ambil email user dari tabel login
$stmt = $db->prepare("SELECT email1 FROM login WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "Akun tidak ditemukan."]);
    exit;
}

$user = $result->fetch_assoc();
$email = $user['email1'];
$stmt->close();

// ===== GENERATE KODE OTP BARU =====
// GANTI bagian ini kalau login.php generate kode dengan cara berbeda
$kodeOtp = strval(random_int(100000, 999999));

// simpan kode baru + waktu expired (samakan durasi expired dengan yang dipakai login.php, di sini 5 menit)
$update = $db->prepare("UPDATE login SET otp_code = ?, otp_expired = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE id = ?");
$update->bind_param("si", $kodeOtp, $id);

if (!$update->execute()) {
    echo json_encode(["status" => "error", "message" => "Gagal membuat kode baru, coba lagi."]);
    exit;
}
$update->close();

// ===== KIRIM EMAIL PAKAI PHPMAILER =====
// SESUAIKAN path require dan konfigurasi SMTP dengan yang dipakai di login.php
require "PHPMailer/src/PHPMailer.php";
require "PHPMailer/src/SMTP.php";
require "PHPMailer/src/Exception.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    // sama persis dengan konfigurasi di login.php
    $mail->isSMTP();
    $mail->Host       = "smtp.gmail.com";
    $mail->SMTPAuth   = true;
    $mail->Username   = "jiusiam0@gmail.com";
    $mail->Password   = "mutbpugspugmdlgx";
    $mail->SMTPSecure = "tls";
    $mail->Port       = 587;

    $mail->setFrom("jiusiam0@gmail.com", "Surat Diskominfo");
    $mail->addAddress($email);

    $mail->Subject = "Kode OTP Login";
    $mail->Body    = "Kode OTP kamu: $kodeOtp (berlaku 5 menit)";

    $mail->send();

    // catat waktu kirim terakhir buat cooldown
    $_SESSION['otp_last_sent'] = time();

    echo json_encode(["status" => "ok", "message" => "Kode baru sudah dikirim."]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Gagal mengirim email: " . $mail->ErrorInfo]);
}
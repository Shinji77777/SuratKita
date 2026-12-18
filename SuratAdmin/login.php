<?php
session_start();
include "service/database.php";
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = $_POST['username'];
    $password = $_POST['password'];
    $hash_password = hash("sha256", $password);

    $sql = "SELECT * FROM login WHERE name1 = ? AND password1 = ?";
    $stmt = $db->prepare($sql);

    if ($stmt === false) {
        $error = "Terjadi kesalahan pada server. Coba lagi nanti.";
    } else {
        $stmt->bind_param("ss", $username, $hash_password);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {

            $data = $result->fetch_assoc();

            // generate kode OTP 6 digit
            $otp = strval(random_int(100000, 999999));

            // waktu expired dihitung langsung oleh MySQL, biar timezone-nya konsisten dengan NOW() saat verifikasi
            $update = $db->prepare("UPDATE login SET otp_code = ?, otp_expired = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE id = ?");
            $update->bind_param("si", $otp, $data['id']);
            $update->execute();
            $update->close();

            // kirim kode OTP ke email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'jiusiam0@gmail.com';
                $mail->Password = 'mutbpugspugmdlgx';
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('jiusiam0@gmail.com', 'Surat Diskominfo');
                $mail->addAddress($data['email1']);
                $mail->Subject = 'Kode OTP Login';
                $mail->Body = "Kode OTP kamu: $otp (berlaku 5 menit)";

                $mail->send();

                // simpan id sementara, belum login penuh sebelum OTP diverifikasi
                $_SESSION['pending_id'] = $data['id'];
                $_SESSION['otp_last_sent'] = time(); // buat cooldown tombol "Kirim Ulang" di verify_otp.php

                header("Location: verify_otp.php");
                exit;
            } catch (Exception $e) {
                $error = "Gagal mengirim email OTP: " . $mail->ErrorInfo;
            }
        } else {
            $error = "Username atau password salah!";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Form</title>
    <link rel="stylesheet" href="Login page/style.css">
</head>

<body>

    <div class="login-container">

        <div class="login-header">
            <h2>Selamat Datang</h2>
            <h2>di Surat Diskominfo!</h2>
            <p>Silakan masuk ke akun Anda</p>
        </div>

        <?php if ($error != ""): ?>
            <p style="color:red; text-align:center;">
                <?= $error; ?>
            </p>
        <?php endif; ?>

        <form action="" method="POST">

            <div class="form-group">
                <input type="text"
                    name="username"
                    placeholder="Username"
                    required>
            </div>

            <div class="form-group">
                <input type="password"
                    name="password"
                    placeholder="Password"
                    required>
            </div>
            <div class="forgot-password">
                <a href="lupa password.php" class="forgot-password">

                </a>
            </div>

            <button type="submit" name="login" class="btn-login">
                Masuk
            </button>
        </form>

        <div class="login-footer">
            Belum punya akun?
            <a href="Daftar.php">Daftar sekarang</a>
        </div>
        <div class="p">
            <p>develop by Shinji</p>
        </div>

    </div>
</body>

</html>
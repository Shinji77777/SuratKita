<?php
include "service/database.php";

$daftar_message = "";

if (isset($_POST["daftar"])) {

    $username = $_POST["username"];
    $email = $_POST["email"];
    $password = $_POST["password"];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $daftar_message = "Format email tidak valid";
    } else {

        $hash_password = hash("sha256", $password);

        $sql = "INSERT INTO login (name1, email1, password1, role) VALUES (?, ?, ?, 'user')";
        $stmt = $db->prepare($sql);

        if ($stmt === false) {
            $daftar_message = "Daftar gagal";
        } else {
            $stmt->bind_param("sss", $username, $email, $hash_password);

            if ($stmt->execute()) {
                header("Location: login.php");
                exit;
            } else {
                $daftar_message = "Username atau email sudah digunakan";
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun</title>
    <link rel="stylesheet" href="Login page/style.css">
    <style>
        .btn-back {
            margin-top: 10px;
            background-color: #6c757d;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-header">
            <img src="image/kominfo (2).png" alt="Logo Kominfo" class="logo-kominfo">
            <h2>Silahkan Daftar</h2>
        </div>

        <?php if ($daftar_message != ""): ?>
            <p style="text-align:center;color:red;">
                <?= $daftar_message ?>
            </p>
        <?php endif; ?>

        <form action="Daftar.php" method="POST">
            <div class="form-group">
                <input type="text" id="username" name="username" placeholder="username" required>
            </div>

            <div class="form-group">
                <input type="email" id="email" name="email" placeholder="email" required>
            </div>

            <div class="form-group">
                <input type="password" id="password" name="password" placeholder="password" required>
            </div>

            <button type="submit" class="btn-login" name="daftar">daftar</button>
            <button type="button" class="btn-login btn-back" onclick="location.href='login.php'">Kembali</button>
        </form>

        <div class="login-footer">
            sudah punya akun? <a href="login.php"> Login sekarang</a>
        </div>
    </div>

</body>

</html>
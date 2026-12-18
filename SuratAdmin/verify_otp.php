<?php
session_start();
include "service/database.php";

if (!isset($_SESSION['pending_id'])) {
    header("Location: login.php");
    exit;
}

$error = "";

// sisa waktu cooldown resend (detik), dipakai buat inisialisasi countdown di JS
$cooldownDetik = 60;
$sisaCooldown = 0;
if (isset($_SESSION['otp_last_sent'])) {
    $lewat = time() - $_SESSION['otp_last_sent'];
    if ($lewat < $cooldownDetik) {
        $sisaCooldown = $cooldownDetik - $lewat;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kode = $_POST['kode'];
    $id = $_SESSION['pending_id'];

    $sql = "SELECT * FROM login WHERE id = ? AND otp_code = ? AND otp_expired >= NOW()";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("is", $id, $kode);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();

        // login sukses, baru set session penuh
        $_SESSION['id'] = $data['id'];
        $_SESSION['name1'] = $data['name1'];
        $_SESSION['role'] = $data['role'];
        unset($_SESSION['pending_id']);

        // ===== CATAT AKTIVITAS LOGIN (buat grafik di profile) =====
        $stmtAktivitas = $db->prepare("INSERT INTO aktivitas_login (user_id, waktu_login) VALUES (?, NOW())");
        $stmtAktivitas->bind_param("i", $data['id']);
        $stmtAktivitas->execute();
        $_SESSION['aktivitas_id'] = $db->insert_id;
        $stmtAktivitas->close();
        // ============================================================

        // hapus kode OTP biar tidak bisa dipakai ulang
        $clear = $db->prepare("UPDATE login SET otp_code = NULL, otp_expired = NULL WHERE id = ?");
        $clear->bind_param("i", $data['id']);
        $clear->execute();
        $clear->close();

        if ($data['role'] === 'admin') {
            header("Location: /SuratAdmin/Surat.php");
        } else {
            header("Location: /SuratPublik2/index.php");
        }
        exit;
    } else {
        $error = "Kode OTP salah atau sudah kadaluarsa.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP</title>
    <link rel="stylesheet" href="Login page/style.css">
</head>

<body>
    <div class="login-container">
        <div class="login-header">
            <h2>Verifikasi OTP</h2>
            <p>Masukkan kode yang dikirim ke email kamu</p>
        </div>

        <?php if ($error != ""): ?>
            <p style="color:red; text-align:center;"><?= $error; ?></p>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <input type="text" name="kode" placeholder="Kode OTP" maxlength="6" required>
            </div>
            <button type="submit" class="btn-login">Verifikasi</button>
        </form>

        <div style="text-align:center; margin-top:12px;">
            <button type="button" id="btnResend" class="btn-login" style="background-color:#6c757d;" disabled></button>
            <p id="resendMsg" style="margin-top:8px;"></p>
        </div>
    </div>

    <script>
        const cooldownAwal = <?= $sisaCooldown ?>; // detik sisa dari server saat halaman dimuat
        const btnResend = document.getElementById('btnResend');
        const resendMsg = document.getElementById('resendMsg');
        let sisaWaktu = cooldownAwal;
        let timer = null;
        let msgTimeout = null;

        function updateTombol() {
            if (sisaWaktu > 0) {
                btnResend.textContent = `Kirim Ulang (${sisaWaktu}s)`;
                btnResend.disabled = true;
            } else {
                btnResend.textContent = "Kirim Ulang Kode";
                btnResend.disabled = false;
            }
        }

        function mulaiCountdown(detik) {
            sisaWaktu = detik;
            updateTombol();
            clearInterval(timer);
            timer = setInterval(() => {
                sisaWaktu--;
                updateTombol();
                if (sisaWaktu <= 0) {
                    clearInterval(timer);
                }
            }, 1000);
        }

        function tampilkanPesan(teks, warna) {
            resendMsg.textContent = teks;
            resendMsg.style.color = warna;

            clearTimeout(msgTimeout);
            msgTimeout = setTimeout(() => {
                resendMsg.textContent = "";
            }, 5000);
        }

        updateTombol();
        if (cooldownAwal > 0) {
            mulaiCountdown(cooldownAwal);
        }

        btnResend.addEventListener('click', async () => {
            btnResend.disabled = true;
            tampilkanPesan("Mengirim ulang kode...", "black");

            try {
                const res = await fetch('resend_otp.php', { method: 'POST' });
                const data = await res.json();

                if (data.status === 'ok') {
                    tampilkanPesan("Kode baru sudah dikirim ke email kamu.", "green");
                    mulaiCountdown(60);
                } else {
                    tampilkanPesan(data.message || "Gagal mengirim ulang kode.", "red");
                    if (data.sisa_cooldown) {
                        mulaiCountdown(data.sisa_cooldown);
                    } else {
                        btnResend.disabled = false;
                    }
                }
            } catch (e) {
                tampilkanPesan("Terjadi kesalahan jaringan, coba lagi.", "red");
                btnResend.disabled = false;
            }
        });
    </script>
</body>

</html>
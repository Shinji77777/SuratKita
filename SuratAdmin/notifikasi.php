<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/notifikasi_fungsi.php';

$db = new mysqli("localhost", "root", "", "daftar_surat");
if ($db->connect_error) {
    die("Koneksi database gagal: " . $db->connect_error);
}

$userLogin = $_SESSION['id'];
$namaLogin = $_SESSION['username'] ?? 'User';
$inisialLogin = strtoupper(substr($namaLogin, 0, 2));

$stmtFoto = $db->prepare("SELECT profile FROM login WHERE id = ?");
$stmtFoto->bind_param("i", $userLogin);
$stmtFoto->execute();
$fotoRow = $stmtFoto->get_result()->fetch_assoc();
$stmtFoto->close();
$avatarPath = !empty($fotoRow['profile']) ? $fotoRow['profile'] : null;

// ===== Klik satu notifikasi: tandai dibaca lalu redirect ke link-nya =====
if (isset($_GET['buka'])) {
    $notifId = (int) $_GET['buka'];

    $stmt = $db->prepare("UPDATE notifikasi SET status_baca = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notifId, $userLogin);
    $stmt->execute();
    $stmt->close();

    $stmt = $db->prepare("SELECT link FROM notifikasi WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notifId, $userLogin);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!empty($row['link'])) {
        header("Location: " . $row['link']);
    } else {
        header("Location: notifikasi.php");
    }
    exit;
}

// ===== Tombol "Tandai semua sudah dibaca" =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tandai_semua'])) {
    $stmt = $db->prepare("UPDATE notifikasi SET status_baca = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $userLogin);
    $stmt->execute();
    $stmt->close();

    header("Location: notifikasi.php");
    exit;
}

// ===== Hapus notifikasi yang dipilih =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_terpilih'])) {
    $ids = (isset($_POST['ids']) && is_array($_POST['ids'])) ? $_POST['ids'] : [];
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

    if (count($ids) > 0) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = 'i' . str_repeat('i', count($ids));
        $params = array_merge([$userLogin], $ids);

        // user_id ikut dicek supaya user cuma bisa hapus notifikasi miliknya sendiri
        $stmt = $db->prepare("DELETE FROM notifikasi WHERE user_id = ? AND id IN ($placeholders)");
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $jumlahDihapus = $stmt->affected_rows;
        $stmt->close();

        $_SESSION['flash_notif'] = $jumlahDihapus . " notifikasi berhasil dihapus.";
    }

    header("Location: notifikasi.php");
    exit;
}

// ===== Hapus SEMUA notifikasi milik user =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_semua'])) {
    $stmt = $db->prepare("DELETE FROM notifikasi WHERE user_id = ?");
    $stmt->bind_param("i", $userLogin);
    $stmt->execute();
    $jumlahDihapus = $stmt->affected_rows;
    $stmt->close();

    $_SESSION['flash_notif'] = "Semua notifikasi (" . $jumlahDihapus . ") berhasil dihapus.";

    header("Location: notifikasi.php");
    exit;
}

// ===== Ambil semua notifikasi milik user, terbaru di atas =====
$stmt = $db->prepare("SELECT * FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $userLogin);
$stmt->execute();
$daftarNotifikasi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$jumlahNotifBaru = hitungNotifikasiBelumDibaca($db, $userLogin);

// Pesan sukses sekali tampil (diset setelah hapus notifikasi)
$flash = $_SESSION['flash_notif'] ?? null;
unset($_SESSION['flash_notif']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi | Surat Izin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Ubuntu:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="table/css/style.css?v=<?= @filemtime(__DIR__ . '/table/css/style.css') ?>">
</head>

<body>
    <div class="app" id="app">
        <div class="overlay" id="overlay"></div>

        <aside class="sidebar">
            <div class="sidebar-brand">
                <img src="image/kominfo (2).png" alt="Logo Surat Izin" class="logo">
                <div class="name">DISKOMINFO<small>Surat Izin</small></div>
            </div>

            <div class="sidebar-section">Menu Utama</div>
            <nav class="sidebar-nav">
                <a href="Surat.php" class="nav-item"><i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span></a>
                <a href="sidebar/surat masuk.php" class="nav-item"><i class="bi bi-envelope-arrow-down"></i><span>Surat Masuk</span></a>
                <a href="sidebar/surat keluar.php" class="nav-item"><i class="bi bi-envelope-arrow-up"></i><span>Surat Keluar</span></a>
                <a href="sidebar/category.php" class="nav-item"><i class="bi bi-tags"></i><span>Kategori</span></a>
                <a href="sidebar/pengumuman.php" class="nav-item"><i class="bi bi-megaphone-fill"></i><span>Pengumuman</span></a>
                <a href="sidebar/sampah.php" class="nav-item"><i class="bi bi-trash3"></i><span>Sampah</span></a>
            </nav>

            <div class="sidebar-section">Lainnya</div>
            <nav class="sidebar-nav">
                <a href="sidebar/profile.php" class="nav-item"><i class="bi bi-person"></i><span>Profile</span></a>
            </nav>

            <div class="sidebar-footer">
                <?php if ($avatarPath): ?>
                    <img src="<?= htmlspecialchars($avatarPath) ?>" class="avatar" style="object-fit:cover;">
                <?php else: ?>
                    <div class="avatar"><?= htmlspecialchars($inisialLogin); ?></div>
                <?php endif; ?>
                <div class="who"><?= htmlspecialchars($namaLogin); ?><small>staff@instansi.go.id</small></div>
            </div>
        </aside>

        <div class="main">
            <div class="topbar">
                <button class="icon-btn" id="toggleDesktop" title="Ciutkan sidebar">
                    <i class="bi bi-layout-sidebar"></i>
                </button>
                <a href="Surat.php" class="icon-btn" title="Kembali ke Dashboard" style="font-size:18px; display:inline-flex; align-items:center; justify-content:center;">
                    &larr;
                </a>
                <button class="icon-btn" id="toggleMobile" title="Buka menu" style="display:none;">
                    <i class="bi bi-list"></i>
                </button>

                <div class="topbar-right">
                    <a href="notifikasi.php" class="icon-btn bell" style="position:relative;">
                        <i class="bi bi-bell"></i>
                        <?php if ($jumlahNotifBaru > 0): ?>
                            <span class="badge-notif"><?= $jumlahNotifBaru ?></span>
                        <?php endif; ?>
                    </a>

                    <div class="profile-menu" id="profileMenu">
                        <?php if ($avatarPath): ?>
                            <img src="<?= htmlspecialchars($avatarPath) ?>" class="topbar-avatar" id="profileTrigger" style="object-fit:cover;">
                        <?php else: ?>
                            <div class="topbar-avatar" id="profileTrigger"><?= htmlspecialchars($inisialLogin); ?></div>
                        <?php endif; ?>
                        <div class="dropdown-menu" id="dropdownMenu">
                            <a href="sidebar/profile.php" class="dropdown-item"><i class="bi bi-person"></i> Profile</a>
                            <a href="#" class="dropdown-item"><i class="bi bi-pencil"></i> Edit</a>
                            <div class="dropdown-divider"></div>
                            <a href="login.php" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Log Out</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="container-fluid px-3 px-md-5 py-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                    <h1 class="fw-bold m-0">Notifikasi</h1>
                    <?php if (count($daftarNotifikasi) > 0): ?>
                        <form method="POST">
                            <button type="submit" name="tandai_semua" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-check2-all"></i> Tandai semua sudah dibaca
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="notif-list">
                    <?php if ($flash): ?>
                        <div class="alert alert-success py-2 fade show" role="alert" id="flashNotif"><?= htmlspecialchars($flash) ?></div>
                        <script>
                            // Timer 5 detik dimulai SAAT pesan ini muncul (bukan nunggu script di bawah selesai dimuat)
                            setTimeout(function () {
                                var f = document.getElementById('flashNotif');
                                if (!f) return;
                                f.classList.remove('show');           // memudar (class .fade dari Bootstrap)
                                setTimeout(function () { f.remove(); }, 200);
                            }, 5000);
                        </script>
                    <?php endif; ?>

                    <?php if (count($daftarNotifikasi) === 0): ?>
                        <div class="notif-kosong">
                            <i class="bi bi-bell-slash" style="font-size:40px;"></i>
                            <p class="mt-2">Belum ada notifikasi.</p>
                        </div>
                    <?php else: ?>
                        <form method="POST" id="formHapus">
                            <div class="notif-toolbar">
                                <label class="notif-pilih-semua notif-mode-pilih-only">
                                    <input type="checkbox" id="pilihSemua" class="form-check-input">
                                    <span>Pilih semua</span>
                                </label>
                                <div class="notif-toolbar-aksi">
                                    <!-- Mode biasa -->
                                    <button type="button" id="btnMulaiPilih" class="btn btn-outline-danger btn-sm notif-mode-normal-only">
                                        <i class="bi bi-check2-square"></i> Hapus terpilih
                                    </button>
                                    <button type="submit" name="hapus_semua" id="btnHapusSemua" class="btn btn-danger btn-sm notif-mode-normal-only">
                                        <i class="bi bi-trash3-fill"></i> Hapus semua
                                    </button>

                                    <!-- Mode pilih (muncul setelah "Hapus terpilih" ditekan) -->
                                    <button type="submit" name="hapus_terpilih" id="btnHapusTerpilih" class="btn btn-danger btn-sm notif-mode-pilih-only" disabled>
                                        <i class="bi bi-trash"></i> Hapus (<b id="jumlahDipilih">0</b>)
                                    </button>
                                    <button type="button" id="btnBatal" class="btn btn-outline-secondary btn-sm notif-mode-pilih-only">
                                        Batal
                                    </button>
                                </div>
                            </div>

                            <?php foreach ($daftarNotifikasi as $notif): ?>
                                <div class="notif-row">
                                    <input type="checkbox" name="ids[]" value="<?= (int) $notif['id'] ?>" class="form-check-input notif-cek">
                                    <a href="notifikasi.php?buka=<?= (int) $notif['id'] ?>"
                                       class="notif-item <?= $notif['status_baca'] == 0 ? 'belum-dibaca' : '' ?>">
                                        <div class="notif-judul"><?= htmlspecialchars($notif['judul']) ?></div>
                                        <div class="notif-pesan"><?= htmlspecialchars($notif['pesan']) ?></div>
                                        <div class="notif-waktu"><?= date('d M Y, H:i', strtotime($notif['created_at'])) ?></div>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <footer class="bg-dark text-white py-3 px-4 w-100">
                <div class="d-flex justify-content-between align-items-center w-100">
                    <span>&copy;2026 Surat Kita</span>
                    <span>Created By Yaps Team</span>
                </div>
            </footer>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="table/js/script.js"></script>
    <script>
        // Mode pilih: kotak centang baru muncul setelah "Hapus terpilih" ditekan
        (function () {
            const form = document.getElementById('formHapus');
            const btnMulai = document.getElementById('btnMulaiPilih');
            const btnBatal = document.getElementById('btnBatal');
            const btnTerpilih = document.getElementById('btnHapusTerpilih');
            const btnSemua = document.getElementById('btnHapusSemua');
            const pilihSemua = document.getElementById('pilihSemua');
            const jumlahEl = document.getElementById('jumlahDipilih');
            const cekList = document.querySelectorAll('.notif-cek');
            if (!form || !btnMulai || !btnBatal || !btnTerpilih || !btnSemua || !pilihSemua) return;

            function jumlahDipilih() {
                return document.querySelectorAll('.notif-cek:checked').length;
            }

            function update() {
                const n = jumlahDipilih();
                jumlahEl.textContent = n;
                btnTerpilih.disabled = (n === 0);
                pilihSemua.checked = (n > 0 && n === cekList.length);
                pilihSemua.indeterminate = (n > 0 && n < cekList.length);
            }

            function mulaiPilih() {
                form.classList.add('mode-pilih');
                update();
            }

            function batalPilih() {
                form.classList.remove('mode-pilih');
                cekList.forEach(function (c) { c.checked = false; });
                update();
            }

            btnMulai.addEventListener('click', mulaiPilih);
            btnBatal.addEventListener('click', batalPilih);

            pilihSemua.addEventListener('change', function () {
                cekList.forEach(function (c) { c.checked = pilihSemua.checked; });
                update();
            });
            cekList.forEach(function (c) { c.addEventListener('change', update); });

            // Di mode pilih, klik kartu = centang/batal centang (bukan buka link)
            document.querySelectorAll('.notif-row .notif-item').forEach(function (kartu) {
                kartu.addEventListener('click', function (e) {
                    if (!form.classList.contains('mode-pilih')) return;
                    e.preventDefault();
                    const cek = kartu.closest('.notif-row').querySelector('.notif-cek');
                    cek.checked = !cek.checked;
                    update();
                });
            });

            btnTerpilih.addEventListener('click', function (e) {
                if (!confirm('Hapus ' + jumlahDipilih() + ' notifikasi yang dipilih?')) e.preventDefault();
            });
            btnSemua.addEventListener('click', function (e) {
                if (!confirm('Hapus SEMUA notifikasi? Tindakan ini tidak bisa dibatalkan.')) e.preventDefault();
            });

            update();
        })();
    </script>
</body>
</html>
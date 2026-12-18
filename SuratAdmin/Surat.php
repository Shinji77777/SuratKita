<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

$db = new mysqli("localhost", "root", "", "daftar_surat");

if ($db->connect_error) {
    die("Koneksi database gagal: " . $db->connect_error);
}

$userLogin = $_SESSION['id'];
$namaLogin = $_SESSION['name1'] ?? 'User';
$inisialLogin = strtoupper(substr($namaLogin, 0, 2));

$stmtFoto = $db->prepare("SELECT profile, email1 FROM login WHERE id = ?");
$stmtFoto->bind_param("i", $userLogin);
$stmtFoto->execute();
$fotoRow = $stmtFoto->get_result()->fetch_assoc();
$stmtFoto->close();
// foto dipakai hanya kalau filenya beneran ada, kalau nggak tampil inisial
$avatarPath = (!empty($fotoRow['profile']) && file_exists(__DIR__ . '/' . $fotoRow['profile'])) ? $fotoRow['profile'] : null;
$emailLogin = !empty($fotoRow['email1']) ? $fotoRow['email1'] : '-';

require_once __DIR__ . '/notifikasi_fungsi.php';
$jumlahNotifBaru = hitungNotifikasiBelumDibaca($db, $userLogin);

// [DIUBAH] tambah: AND deleted_at IS NULL
$stmt = $db->prepare("SELECT COUNT(*) AS total FROM tampung WHERE user_id = ? AND deleted_at IS NULL");
$stmt->bind_param("i", $userLogin);
$stmt->execute();
$totalSurat = $stmt->get_result()->fetch_assoc()['total'];

// [DIUBAH] tambah: AND tampung.deleted_at IS NULL
$stmt = $db->prepare("
    SELECT COUNT(*) AS total
    FROM tampung
    JOIN surat_jenis ON tampung.jenis_id = surat_jenis.id_jenis1
    WHERE tampung.user_id = ? AND tampung.deleted_at IS NULL AND surat_jenis.jenis = 'Masuk'
");
$stmt->bind_param("i", $userLogin);
$stmt->execute();
$totalMasuk = $stmt->get_result()->fetch_assoc()['total'];

// [DIUBAH] tambah: AND tampung.deleted_at IS NULL
$stmt = $db->prepare("
    SELECT COUNT(*) AS total
    FROM tampung
    JOIN surat_jenis ON tampung.jenis_id = surat_jenis.id_jenis1
    WHERE tampung.user_id = ? AND tampung.deleted_at IS NULL AND surat_jenis.jenis = 'Keluar'
");
$stmt->bind_param("i", $userLogin);
$stmt->execute();
$totalKeluar = $stmt->get_result()->fetch_assoc()['total'];

$namaBulan = [
    '01' => 'Jan',
    '02' => 'Feb',
    '03' => 'Mar',
    '04' => 'Apr',
    '05' => 'Mei',
    '06' => 'Jun',
    '07' => 'Jul',
    '08' => 'Agu',
    '09' => 'Sep',
    '10' => 'Okt',
    '11' => 'Nov',
    '12' => 'Des'
];

$labelBulan = [];
$dataMasukBulan = [];
$dataKeluarBulan = [];

for ($i = 0; $i <= 5; $i++) {
    $kunciBulan = date('Y-m', strtotime("+$i month"));
    $bulanAngka = substr($kunciBulan, 5, 2);
    $labelBulan[] = $namaBulan[$bulanAngka];

    // [DIUBAH] tambah: AND tampung.deleted_at IS NULL
    $stmt = $db->prepare("
        SELECT COUNT(*) AS total
        FROM tampung
        JOIN surat_jenis ON tampung.jenis_id = surat_jenis.id_jenis1
        WHERE tampung.user_id = ?
          AND tampung.deleted_at IS NULL
          AND surat_jenis.jenis = 'Masuk'
          AND DATE_FORMAT(tampung.tanggal1, '%Y-%m') = ?
    ");
    $stmt->bind_param("is", $userLogin, $kunciBulan);
    $stmt->execute();
    $dataMasukBulan[] = (int) $stmt->get_result()->fetch_assoc()['total'];

    // [DIUBAH] tambah: AND tampung.deleted_at IS NULL
    $stmt = $db->prepare("
        SELECT COUNT(*) AS total
        FROM tampung
        JOIN surat_jenis ON tampung.jenis_id = surat_jenis.id_jenis1
        WHERE tampung.user_id = ?
          AND tampung.deleted_at IS NULL
          AND surat_jenis.jenis = 'Keluar'
          AND DATE_FORMAT(tampung.tanggal1, '%Y-%m') = ?
    ");
    $stmt->bind_param("is", $userLogin, $kunciBulan);
    $stmt->execute();
    $dataKeluarBulan[] = (int) $stmt->get_result()->fetch_assoc()['total'];
}
$labelJenis = [];
$dataJenis = [];

$resJenis = $db->query("SELECT id_jenis1, jenis FROM surat_jenis ORDER BY id_jenis1");
while ($j = $resJenis->fetch_assoc()) {
    // [DIUBAH] tambah: AND deleted_at IS NULL
    $stmt = $db->prepare("SELECT COUNT(*) AS total FROM tampung WHERE user_id = ? AND jenis_id = ? AND deleted_at IS NULL");
    $stmt->bind_param("ii", $userLogin, $j['id_jenis1']);
    $stmt->execute();
    $totalPerJenis = (int) $stmt->get_result()->fetch_assoc()['total'];

    $labelJenis[] = $j['jenis'];
    $dataJenis[] = $totalPerJenis;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Izin</title>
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
                <a href="#" class="nav-item active"><i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span></a>
                <a href="sidebar/surat masuk.php" class="nav-item"><i class="bi bi-envelope-arrow-down"></i><span>Surat
                        Masuk</span></a>
                <a href="sidebar/surat keluar.php" class="nav-item"><i class="bi bi-envelope-arrow-up"></i><span>Surat
                        Keluar</span></a>
                <a href="sidebar/category.php" class="nav-item"><i class="bi bi-tags"></i><span>Kategori</span></a>

                <a href="sidebar/pengumuman.php" class="nav-item"><i class="bi bi-megaphone-fill"></i><span>Pengumuman</span></a>
                <!-- [BARU] menu Sampah -->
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
                    <div class="avatar"><?= htmlspecialchars($inisialLogin) ?></div>
                <?php endif; ?>
                <div class="who"><?= htmlspecialchars($namaLogin) ?><small><?= htmlspecialchars($emailLogin) ?></small></div>
            </div>
        </aside>


        <div class="main">
            <div class="topbar">
                <button class="icon-btn" id="toggleDesktop" title="Ciutkan sidebar">
                    <i class="bi bi-layout-sidebar"></i>
                </button>
                <button class="icon-btn" id="toggleMobile" title="Buka menu" style="display:none;">
                    <i class="bi bi-list"></i>
                </button>

                <div class="topbar-right">

                    <!-- ===== Settings menu: Theme / Sidebar / Layout ===== -->
                    <div class="settings-menu" id="settingsMenu">
                        <button class="icon-btn" id="themeToggle" title="Ubah tema cepat">
                            <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
                        </button>

                        <button class="icon-btn" id="settingsTrigger" title="Pengaturan tampilan">
                            <i class="bi bi-gear"></i>
                        </button>

                        <div class="dropdown-menu settings-panel" id="settingsPanel">

                            <div class="settings-section">
                                <div class="settings-title">
                                    <span>Theme</span>
                                    <button class="reset-btn" id="resetTheme" title="Reset ke System"><i class="bi bi-arrow-counterclockwise"></i></button>
                                </div>
                                <div class="option-grid">
                                    <button class="opt-card" data-group="theme" data-value="system">
                                        <span class="mini-mock mock-theme-system"><span class="mini-side"></span><span class="mini-body"><span class="mini-line"></span><span class="mini-line short"></span><span class="mini-row"><span class="mini-bars"></span><span class="mini-donut"></span></span></span></span>
                                        <span>System</span>
                                    </button>
                                    <button class="opt-card" data-group="theme" data-value="light">
                                        <span class="mini-mock mock-theme-light"><span class="mini-side"></span><span class="mini-body"><span class="mini-line"></span><span class="mini-line short"></span><span class="mini-row"><span class="mini-bars"></span><span class="mini-donut"></span></span></span></span>
                                        <span>Light</span>
                                    </button>
                                    <button class="opt-card" data-group="theme" data-value="dark">
                                        <span class="mini-mock mock-theme-dark"><span class="mini-side"></span><span class="mini-body"><span class="mini-line"></span><span class="mini-line short"></span><span class="mini-row"><span class="mini-bars"></span><span class="mini-donut"></span></span></span></span>
                                        <span>Dark</span>
                                    </button>
                                </div>
                            </div>

                            <div class="settings-section">
                                <div class="settings-title"><span>Sidebar</span></div>
                                <div class="option-grid">
                                    <button class="opt-card" data-group="sidebar" data-value="inset">
                                        <span class="mini-mock mock-sidebar-inset"><span class="mini-side"></span><span class="mini-body"></span></span>
                                        <span>Inset</span>
                                    </button>
                                    <button class="opt-card" data-group="sidebar" data-value="floating">
                                        <span class="mini-mock mock-sidebar-floating"><span class="mini-side"></span><span class="mini-body"></span></span>
                                        <span>Floating</span>
                                    </button>
                                    <button class="opt-card" data-group="sidebar" data-value="sidebar">
                                        <span class="mini-mock mock-sidebar-sidebar"><span class="mini-side"></span><span class="mini-body"></span></span>
                                        <span>Sidebar</span>
                                    </button>
                                </div>
                            </div>

                            <div class="settings-section">
                                <div class="settings-title"><span>Layout</span></div>
                                <div class="option-grid">
                                    <button class="opt-card" data-group="layout" data-value="default">
                                        <span class="mini-mock mock-layout-default"><span class="mini-side"></span><span class="mini-body"><span class="mini-line"></span><span class="mini-row"><span class="mini-bars"></span><span class="mini-donut"></span></span></span></span>
                                        <span>Default</span>
                                    </button>
                                    <button class="opt-card" data-group="layout" data-value="compact">
                                        <span class="mini-mock mock-layout-compact"><span class="mini-side thin"></span><span class="mini-body"><span class="mini-line"></span><span class="mini-row"><span class="mini-bars"></span><span class="mini-donut"></span></span></span></span>
                                        <span>Compact</span>
                                    </button>
                                    <button class="opt-card" data-group="layout" data-value="full">
                                        <span class="mini-mock mock-layout-full"><span class="mini-body wide"><span class="mini-line"></span><span class="mini-row"><span class="mini-bars"></span><span class="mini-donut"></span></span></span></span>
                                        <span>Full layout</span>
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>
                    <!-- ===== /Settings menu ===== -->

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
                            <a href="sidebar/profile.php" class="dropdown-item"><i class="bi bi-person"></i>
                                Profile</a>
                            <a href="logout.php" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Log
                                Out</a>
                        </div>
                    </div>
                </div>
            </div>



            <div class="container-fluid px-5 py-4">

                <div class="text-center mb-5">
                    <h1 class="fw-bold">Dashboard</h1>
                    <p class="subtitle">
                        Selamat datang di tempat pengelolaan surat
                    </p>
                </div>

                <div class="main-pages" id="kontent">
                    <div class="container-fluid">
                        <div class="row">
                            <div class="col-12">
                                <div class="d-block bg-white rounded shadow p-3">
                                    <h2>kominfo letter</h2>
                                    <p>Tempat dimana surat surat yang beroperasi dari masyarakat di Kota Singkawang,
                                        dan diweb ini adalah tempat pengampungan surat dan lain sebagainya😁👍.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class=" container-fluid py-5 row g-4 mb-5">
                    <div class="col-md-4">
                        <div class="info-card text-center">
                            <i class="bi bi-envelope-paper-fill"></i>
                            <h3 class="font-size">Total Surat</h3>
                            <p><?= $totalSurat; ?></p>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="info-card text-center">
                            <i class="bi bi-hourglass"></i>
                            <h3 class="font-size">Total Masuk</h3>
                            <p><?= $totalMasuk; ?></p>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="info-card text-center">
                            <i class="bi bi-files"></i>
                            <h3 class="font-size">Total keluar</h3>
                            <p><?= $totalKeluar; ?></p>
                        </div>
                    </div>

                </div>


                <div class="chart-container">

                    <div class="card-chart rounded shadow">
                        <h3>Data Surat</h3>
                        <div id="chart"></div>
                    </div>

                    <div class="card-pie rounded shadow">
                        <h5 class="mb-4">Statistik Jenis Surat</h5>
                        <div id="chart-pie"></div>
                    </div>

                </div>
            </div>
            <footer class="bg-dark text-white py-3 px-4 w-100">
                <div class="d-flex justify-content-between align-items-center w-100">
                    <span>&copy;2026 Surat Kita</span>
                    <span>Created By Yaps Team</span>
                </div>
            </footer>

        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
        <script>
            window.dataChartBulan = <?= json_encode($labelBulan); ?>;
            window.dataChartMasuk = <?= json_encode($dataMasukBulan); ?>;
            window.dataChartKeluar = <?= json_encode($dataKeluarBulan); ?>;
            window.dataPieLabels = <?= json_encode($labelJenis); ?>;
            window.dataPieSeries = <?= json_encode($dataJenis); ?>;
        </script>
        <script src="table/js/script.js"></script>
    </div>
</body>

</html>
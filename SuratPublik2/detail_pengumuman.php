<?php
session_start();
include '../SuratAdmin/service/database.php';

function tanggal_indo($tanggal)
{
    $bulan = array(
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    );
    $pecah = explode('-', $tanggal);
    return $pecah[2] . ' ' . $bulan[(int) $pecah[1]] . ' ' . $pecah[0];
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = mysqli_prepare($db, "SELECT id, judul, Pengumuman, gambar, Date FROM pengumuman WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$row) {
    header("Location: pengumuman.php");
    exit;
}

$judul   = htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8');
$isi     = htmlspecialchars($row['Pengumuman'], ENT_QUOTES, 'UTF-8');
$tanggal = tanggal_indo($row['Date']);

// Path gambar disimpan root-relative terhadap folder SuratAdmin,
// jadi dari SuratPublik2 butuh awalan ../SuratAdmin/
$gambar = !empty($row['gambar'])
    ? '../SuratAdmin/' . htmlspecialchars($row['gambar'], ENT_QUOTES, 'UTF-8')
    : null;

// Pengumuman lain untuk sidebar (kecuali yang sedang dibuka)
$stmtLain = mysqli_prepare(
    $db,
    "SELECT id, judul, Date FROM pengumuman WHERE id != ? ORDER BY Date DESC LIMIT 5"
);
mysqli_stmt_bind_param($stmtLain, "i", $id);
mysqli_stmt_execute($stmtLain);
$pengumumanLain = mysqli_fetch_all(mysqli_stmt_get_result($stmtLain), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $judul; ?> — Surat Kita</title>
    <link rel="icon" type="image/png" href="image/logo-kominfo.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <link href="css/custom.css" rel="stylesheet">
    <link href="css/pengumuman.css" rel="stylesheet">
    <link href="css/chatbot.css" rel="stylesheet">
</head>

<body>

    <!-- ========== NAVBAR ========== -->
    <nav class="navbar navbar-expand-lg navbar-nexora fixed-top">
        <div class="container">
            <a class="navbar-brand navbar-brand-custom d-flex align-items-center gap-2" href="index.php">
                <img src="image/logo-kominfo.png" alt="Logo Kominfo" style="height:34px;width:auto;">
                <span class="brand-text">Surat Kita</span>
            </a>

            <button class="navbar-toggler navbar-toggler-custom" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-1 mt-3 mt-lg-0">
                    <li class="nav-item"><a class="nav-link nav2" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link nav2" href="daftar_surat.php">Daftar Surat</a></li>
                    <li class="nav-item"><a class="nav-link nav2 active" href="pengumuman.php">Pengumuman</a></li>
                    <li class="nav-item"><a class="nav-link nav2" href="tentang.php">Tentang</a></li>
                    <li class="nav-item"><a class="nav-link nav2" href="kontak.php">Kontak</a></li>

                    <li class="nav-item dropdown">
                        <a class="nav-link nav2 dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Profile
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="profileDropdown">
                            <li><a class="dropdown-item" href="profile.php">Profil</a></li>
                            <li><a class="dropdown-item" href="profile.php">Visi Misi</a></li>
                        </ul>
                    </li>

                    <?php if (isset($_SESSION['id'])): ?>
                        <li class="nav-item dropdown user-menu ms-lg-2 mt-2 mt-lg-0">
                            <a class="nav-link dropdown-toggle user-button" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <?php echo htmlspecialchars($_SESSION['name1'] ?? 'User'); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li><a class="dropdown-item" href="/SuratAdmin/logout.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>">Log Out</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item dropdown user-menu ms-lg-2 mt-2 mt-lg-0">
                            <a class="nav-link dropdown-toggle user-button" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                User
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li><a class="dropdown-item" href="../SuratAdmin/login.php">Login</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- ========== HEADER ========== -->
    <header class="page-header">
        <div class="container">
            <h1 class="mb-3">Pengumuman</h1>
            <div class="breadcrumb-custom">
                <a href="index.php">Home</a>
                <span>/</span>
                <a href="pengumuman.php">Pengumuman</a>
                <span>/</span>
                <span class="active">Detail</span>
            </div>
        </div>
    </header>

    <!-- ========== DETAIL PENGUMUMAN ========== -->
    <section class="section pengumuman-detail-page">
        <div class="container">
            <div class="row">

                <!-- ISI PENGUMUMAN -->
                <div class="col-lg-8">
                    <div class="pengumuman-detail-card">
                        <span class="badge-kategori">PENGUMUMAN</span>

                        <h1 class="pengumuman-detail-judul"><?php echo $judul; ?></h1>

                        <div class="pengumuman-meta">
                            <span class="penerbit">DISKOMINFO</span>
                            <span class="pemisah">·</span>
                            <span class="tanggal"><?php echo $tanggal; ?></span>
                        </div>

                        <?php if ($gambar): ?>
                            <div class="pengumuman-detail-gambar">
                                <img src="<?php echo $gambar; ?>" alt="<?php echo $judul; ?>">
                            </div>
                        <?php endif; ?>

                        <div class="pengumuman-detail-isi">
                            <?php echo nl2br($isi); ?>
                        </div>
                    </div>
                </div>

                <!-- SIDEBAR: PENGUMUMAN LAIN -->
                <div class="col-lg-4">
                    <div class="sidebar-box">
                        <div class="sidebar-box-header">PENGUMUMAN LAIN</div>

                        <ul class="sidebar-list">
                            <?php if (count($pengumumanLain) > 0): ?>
                                <?php foreach ($pengumumanLain as $lain): ?>
                                    <li>
                                        <a href="detail_pengumuman.php?id=<?php echo $lain['id']; ?>">
                                            <?php echo htmlspecialchars($lain['judul'], ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="text-muted">Belum ada pengumuman lain.</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ========== FOOTER ========== -->
    <footer class="footer-nexora">
        <div class="container">
            <div class="row gy-4">
                <div class="col-lg-5 col-md-6">
                    <a class="navbar-brand-custom d-inline-flex align-items-center gap-2 mb-3" href="index.php" style="color:#fff !important;">
                        <img src="image/logo-kominfo.png" alt="Logo Kominfo" style="height:34px;width:auto;">
                        Surat Kita
                    </a>
                    <p class="text-white-50 mb-4" style="max-width:320px;">
                        Portal resmi DISKOMINFO untuk pengelolaan surat masuk, surat keluar, dan pengumuman secara digital.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="#" class="social-icon"><i class="bi bi-twitter-x"></i></a>
                        <a href="#" class="social-icon"><i class="bi bi-instagram"></i></a>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-6">
                    <h6>Menu</h6>
                    <a href="index.php">Home</a>
                    <a href="daftar_surat.php">Daftar Surat</a>
                    <a href="pengumuman.php">Pengumuman</a>
                    <a href="tentang.php">Tentang</a>
                    <a href="tentang.php">Kontak</a>
                </div>

                <div class="col-lg-4 col-md-6 col-6">
                    <h6>Profil</h6>
                    <a href="profile.php">Profil</a>
                    <a href="profile.php">Visi Misi</a>
                </div>
            </div>

            <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 text-center text-md-start">
                <p class="mb-0 footer-copy">&copy; 2026 Nexora
                    <a target="_blank" href="https://github.com/HarshadMahadik">Jiusiam, william</a>
                    &bull; Distributed by
                    <a target="_blank" href="https://themewagon.com/">Themewagon</a>
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3 gap-md-4">
                    <a href="#" class="mb-0">Privacy Policy</a>
                    <a href="#" class="mb-0">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <button class="back-to-top" aria-label="Back to top">
        <i class="bi bi-arrow-up"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
    <?php include __DIR__ . '/chatbot/widget.php'; ?>
</body>

</html>
<?php
session_start();

$nama_user = $_SESSION['username'] ?? 'User';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil — Surat Kita</title>
  <meta name="description" content="Profil, visi, dan misi Surat Kita — portal layanan surat digital DISKOMINFO.">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='22' fill='%23155EEF'/%3E%3Ctext x='50' y='68' font-size='58' font-family='Arial' font-weight='800' fill='white' text-anchor='middle'%3ES%3C/text%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="css/custom.css" rel="stylesheet">
  <link href="css/chatbot.css" rel="stylesheet">
</head>

<body>

  <!-- NAVBAR -->
  <nav class="navbar navbar-expand-lg navbar-nexora fixed-top">
    <div class="container">
      <a class="navbar-brand navbar-brand-custom d-flex align-items-center gap-2" href="index.php">
        <img src="image/logo-kominfo.png" alt="Logo Kominfo" style="height:34px;width:auto;">
        <span class="brand-text">Surat Kita</span>
      </a>
      <button class="navbar-toggler navbar-toggler-custom" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="bar"></span><span class="bar"></span><span class="bar"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-1 mt-3 mt-lg-0">
          <li class="nav-item"><a class="nav-link nav2" href="index.php">Home</a></li>
          <li class="nav-item"><a class="nav-link nav2" href="daftar_surat.php">Daftar Surat</a></li>
          <li class="nav-item"><a class="nav-link nav2" href="pengumuman.php">Pengumuman</a></li>
          <li class="nav-item"><a class="nav-link nav2" href="tentang.php">Tentang</a></li>
          <li class="nav-item"><a class="nav-link nav2" href="kontak.php">Kontak</a></li>

          <!-- Dropdown Profile: Profil & Visi Misi -->
          <li class="nav-item dropdown">
            <a class="nav-link nav2 dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              Profile
            </a>
            <ul class="dropdown-menu" aria-labelledby="profileDropdown">
              <li><a class="dropdown-item" href="profile.php">Profil</a></li>
              <li><a class="dropdown-item" href="profile.php">Visi Misi</a></li>
            </ul>
          </li>

          <!-- Nama user + dropdown Logout / Tombol Login -->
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
                <?php echo htmlspecialchars($_SESSION['name1'] ?? 'User'); ?>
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

  <header class="page-header">
    <div class="container">
      <h1 class="mb-3">Profil Surat Kita</h1>
      <div class="breadcrumb-custom">
        <a href="index.php">Home</a> <span>/</span> <span class="active">Profil</span>
      </div>
    </div>
  </header>

  <!-- PROFIL -->
  <section class="section">
    <div class="container">
      <div class="row align-items-center g-5">
        <div class="col-lg-6 reveal">
          <span class="eyebrow">Tentang Kami</span>
          <h2 class="section-title">Surat Kita</h2>
          <p class="section-subtitle">
            Surat Kita merupakan portal digital untuk membantu pengelolaan administrasi
            surat secara lebih tertib, cepat, dan mudah diakses.
          </p>
          <p>
            Sistem ini mendukung proses pengelolaan surat masuk, surat keluar,
            serta penyampaian pengumuman dalam satu platform digital.
            Dengan adanya Surat Kita, informasi dan administrasi persuratan
            diharapkan menjadi lebih efektif dan terorganisir.
          </p>
        </div>

        <div class="col-lg-6 reveal">
          <div class="card-premium h-100 text-center">
            <div class="icon-box icon-box-lg icon-box-primary mx-auto mb-4">
              <i class="bi bi-building"></i>
            </div>
            <h3 class="card-title">DISKOMINFO</h3>
            <p class="mb-0">
              Surat Kita hadir sebagai bagian dari pemanfaatan teknologi informasi
              untuk mendukung pelayanan administrasi dan komunikasi yang lebih
              terintegrasi secara digital.
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- VISI MISI -->
  <section class="section bg-soft">
    <div class="container">
      <div class="row section-header justify-content-center text-center">
        <div class="col-lg-8 reveal">
          <span class="eyebrow">Arah dan Tujuan</span>
          <h2 class="section-title">Visi &amp; Misi</h2>
          <p class="section-subtitle mx-auto">
            Landasan Surat Kita dalam memberikan layanan administrasi persuratan digital.
          </p>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-6 reveal">
          <div class="card-premium h-100">
            <div class="icon-box icon-box-lg icon-box-primary mb-4">
              <i class="bi bi-eye"></i>
            </div>
            <h3 class="card-title">Visi</h3>
            <p class="mb-0">
              Mewujudkan pengelolaan persuratan yang modern, tertib, efektif,
              dan berbasis teknologi informasi untuk mendukung pelayanan publik
              yang lebih baik.
            </p>
          </div>
        </div>

        <div class="col-lg-6 reveal">
          <div class="card-premium h-100">
            <div class="icon-box icon-box-lg icon-box-secondary mb-4">
              <i class="bi bi-bullseye"></i>
            </div>
            <h3 class="card-title">Misi</h3>
            <ul class="list-check mb-0">
              <li>
                <i class="bi bi-check"></i>
                <div>Mempermudah proses pengelolaan surat masuk dan surat keluar.</div>
              </li>
              <li>
                <i class="bi bi-check"></i>
                <div>Menyediakan informasi persuratan secara terstruktur dan mudah diakses.</div>
              </li>
              <li>
                <i class="bi bi-check"></i>
                <div>Mendukung pelayanan administrasi yang cepat, tertib, dan efisien.</div>
              </li>
              <li>
                <i class="bi bi-check"></i>
                <div>Mendorong pemanfaatan teknologi dalam pengelolaan administrasi pemerintahan.</div>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- NILAI LAYANAN -->
  <section class="section">
    <div class="container">
      <div class="row section-header justify-content-center text-center">
        <div class="col-lg-7 reveal">
          <span class="eyebrow">Layanan Digital</span>
          <h2 class="section-title">Pengelolaan Surat yang Lebih Mudah</h2>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-md-4 reveal">
          <div class="card-premium text-center h-100">
            <div class="icon-box mx-auto mb-3"><i class="bi bi-lightning-charge"></i></div>
            <h3 class="card-title">Efisien</h3>
            <p class="mb-0">Membantu mempercepat proses administrasi dan pencatatan surat.</p>
          </div>
        </div>
        <div class="col-md-4 reveal">
          <div class="card-premium text-center h-100">
            <div class="icon-box mx-auto mb-3"><i class="bi bi-folder2-open"></i></div>
            <h3 class="card-title">Terorganisir</h3>
            <p class="mb-0">Data dan informasi surat dapat dikelola dalam satu sistem.</p>
          </div>
        </div>
        <div class="col-md-4 reveal">
          <div class="card-premium text-center h-100">
            <div class="icon-box mx-auto mb-3"><i class="bi bi-shield-check"></i></div>
            <h3 class="card-title">Terintegrasi</h3>
            <p class="mb-0">Mendukung pengelolaan informasi administrasi secara digital.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- FOOTER -->
  <footer class="footer-nexora">
    <div class="container">
      <div class="row gy-4">
        <div class="col-lg-5 col-md-6">

          <a class="navbar-brand-custom d-inline-flex align-items-center gap-2 mb-3" href="index.php" style="color:#fff !important;">
            <img src="image/logo-kominfo.png" alt="Logo Kominfo" style="height:34px;width:auto;">
            Surat Kita
          </a>
          <p class="text-white-50 mb-4" style="max-width:320px;">Portal resmi DISKOMINFO untuk pengelolaan surat masuk, surat keluar, dan pengumuman secara digital.</p>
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
          <a href="kontak.php">Kontak</a>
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
  <button class="back-to-top" aria-label="Back to top"><i class="bi bi-arrow-up"></i></button>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="js/main.js"></script>
  <?php include __DIR__ . '/chatbot/widget.php'; ?>
</body>

</html>
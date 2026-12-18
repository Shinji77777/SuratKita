<?php
session_start();

$nama_user = $_SESSION['username'] ?? 'User';
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tentang Kami — Surat Kita</title>
  <meta name="description" content="Kenali Surat Kita — sistem informasi surat digital DISKOMINFO yang membantu pengguna mendapatkan informasi surat dan pengumuman dengan lebih mudah dan cepat.">
  <link rel="icon" type="image/png" href="image/logo-kominfo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="css/custom.css" rel="stylesheet">
  <link href="css/kontak.css" rel="stylesheet">

  <link href="css/chatbot.css" rel="stylesheet">
</head>

<body>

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
          <li class="nav-item"><a class="nav-link nav2 active" href="kontak.php">Kontak</a></li>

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
                <?= htmlspecialchars($nama_user) ?>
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
      <h1 class="mb-3">Kontak</h1>
      <div class="breadcrumb-custom">
        <a href="index.php">Home</a> <span>/</span> <span class="active">Kontak</span>
      </div>
    </div>
  </header>

  <!-- TENTANG -->

  <main class="tentang-page">
    <!-- TENTANG SURAT KITA -->

    <!-- KONTAK KAMI -->
    <section class="kontak-section">
      <div class="container">

        <div class="row gy-4">
          <!-- Alamat Kantor -->
          <div class="col-lg-6">
            <div class="kontak-card h-100">
              <div class="d-flex gap-3">
                <div class="kontak-icon icon-blue">
                  <i class="bi bi-geo-alt-fill"></i>
                </div>
                <div>
                  <h5 class="kontak-title">Alamat Kantor</h5>
                  <p class="kontak-text mb-2">
                    Jl. Ahmad Yani No.76, Pasiran,<br>
                    Kota Singkawang,<br>
                    Kalimantan Barat 79123
                  </p>
                  <a href="https://maps.google.com/?q=Jl.+Ahmad+Yani+No.76,+Pasiran,+Singkawang" target="_blank" class="kontak-link">
                    Buka di Google Maps <i class="bi bi-box-arrow-up-right"></i>
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- Layanan Panggilan -->
          <div class="col-lg-6">
            <div class="kontak-card h-100">
              <div class="d-flex gap-3">
                <div class="kontak-icon icon-green">
                  <i class="bi bi-whatsapp"></i>
                </div>
                <div class="w-100">
                  <h5 class="kontak-title">Layanan Panggilan</h5>

                  <span class="kontak-label">TELEPON KANTOR</span>
                  <p class="kontak-text mb-2">
                    <i class="bi bi-telephone-fill me-1"></i> (0562) 636331
                  </p>

                  <span class="kontak-label">WHATSAPP CENTER</span>
                  <p class="kontak-text mb-2">
                    <i class="bi bi-whatsapp me-1"></i> 0896-2886-7979
                  </p>

                  <div class="kontak-jam">
                    <i class="bi bi-clock-fill me-1"></i> Senin - Jumat: 08.00 - 16.00 WIB
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Email Resmi -->
          <div class="col-12">
            <div class="kontak-card">
              <div class="d-flex gap-3 mb-3">
                <div class="kontak-icon icon-purple">
                  <i class="bi bi-envelope-fill"></i>
                </div>
                <h5 class="kontak-title mb-0 align-self-center">Email Resmi</h5>
              </div>

              <div class="row g-3">
                <div class="col-md-6">
                  <div class="kontak-email-box">
                    <span class="kontak-label">EMAIL UTAMA (OFFICIAL)</span>
                    <a href="mailto:kominfo@singkawangkota.go.id" class="kontak-email-link">
                      kominfo@singkawangkota.go.id
                    </a>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="kontak-email-box">
                    <span class="kontak-label">EMAIL ALTERNATIF / CC</span>
                    <span class="kontak-email-text">
                      dinaskominfosingkawang@gmail.com
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>

  </main>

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
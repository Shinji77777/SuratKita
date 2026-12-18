<?php
session_start();
include '../SuratAdmin/service/database.php';

// --- fungsi bantu ---
function tanggal_indo($tanggal)
{
  $bulan = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
  $pecah = explode('-', $tanggal); // format dari DB: Y-m-d
  return $pecah[2] . ' ' . $bulan[(int)$pecah[1]] . ' ' . $pecah[0];
}

function pill_status($status)
{
  switch (strtolower($status)) {
    case 'selesai':
      return 'pill-green';
    case 'diproses':
      return 'pill-amber';
    case 'disetujui':
      return 'pill-blue';
    case 'ditolak':
      return 'pill-red';
    default:
      return 'pill-blue';
  }
}

function pill_jenis($jenis)
{
  return strtolower($jenis) === 'keluar' ? 'pill-purple' : 'pill-blue';
}

function icon_jenis($jenis)
{
  return strtolower($jenis) === 'keluar' ? 'bi-envelope-arrow-up-fill' : 'bi-envelope-arrow-down-fill';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Surat Kita — Layanan Surat Menyurat DISKOMINFO</title>
  <meta name="description" content="Surat Kita adalah aplikasi layanan surat menyurat DISKOMINFO — memudahkan pengelolaan surat masuk, surat keluar, dan pengumuman secara digital.">
  <meta name="keywords" content="surat kita, diskominfo, surat masuk, surat keluar, layanan surat digital">
  <meta property="og:title" content="Surat Kita — Layanan Surat Menyurat DISKOMINFO">
  <meta property="og:description" content="Kelola surat masuk, surat keluar, dan pengumuman DISKOMINFO secara digital lewat satu portal.">
  <meta property="og:type" content="website">
  <link rel="icon" type="image/png" href="image/logo-kominfo.png">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap 5.3 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <!-- Custom CSS -->
  <link href="css/custom.css" rel="stylesheet">
  <link href="css/chatbot.css" rel="stylesheet">
  <style>
    .btn-lihat {
      display: inline-flex;
      align-items: center;
      padding: 6px 16px;
      font-size: 0.85rem;
      font-weight: 600;
      color: #fff;
      background-color: var(--bs-primary, #0d6efd);
      border: none;
      border-radius: 30px;
      transition: all .2s ease;
    }

    .btn-lihat:hover {
      color: #fff;
      background-color: #0b5ed7;
      transform: translateX(2px);
    }

    .pill-red {
      background-color: #fee2e2;
      color: #dc2626;
    }
  </style>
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
          <li class="nav-item"><a class="nav-link nav2 active" href="index.php">Home</a></li>
          <li class="nav-item"><a class="nav-link nav2" href="daftar_surat.php">Daftar Surat</a></li>
          <li class="nav-item"><a class="nav-link nav2" href="pengumuman.php">Pengumuman</a></li>
          <li class="nav-item"><a class="nav-link nav2" href="tentang.php">Tentang</a></li>
          <li class="nav-item"><a class="nav-link nav2" href="kontak.php">Kontak</a></li>


          <!-- Dropdown Profile: Profil & Visi Misi -->
          <li class="nav-item dropdown">
            <a class="nav-link nav2 dropdown-toggle" href="javascript:void(0)" id="profileDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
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
              <a class="nav-link dropdown-toggle user-button" href="javascript:void(0)" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <?php echo htmlspecialchars($_SESSION['name1'] ?? 'User'); ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                <li><a class="dropdown-item" href="/SuratAdmin/logout.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>">Log Out</a></li>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-item dropdown user-menu ms-lg-2 mt-2 mt-lg-0">
              <a class="nav-link dropdown-toggle user-button" href="javascript:void(0)" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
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

  <!-- HERO -->
  <header class="hero">
    <div class="container">
      <div class="row align-items-center gy-5">
        <div class="col-lg-6 hero-content">
          <span class="eyebrow">Layanan Resmi DISKOMINFO</span>
          <h1 class="mb-4">Kelola surat menyurat jadi lebih <span class="text-primary-custom">cepat dan transparan</span>.</h1>
          <p class="fs-5 mb-4" style="max-width: 540px;">Surat Kita adalah portal digital untuk mengelola surat masuk, surat keluar, dan pengumuman DISKOMINFO — semua tercatat rapi dan bisa dipantau statusnya kapan saja.</p>
        </div>
        <div class="col-lg-6">
          <div class="hero-visual position-relative mx-auto text-center" style="max-width: 420px;">
            <img src="image/logo-kominfo transparent.png" alt="Logo Kominfo" class="img-fluid" style="max-width: 320px;">
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- FUNGSI -->
  <section class="section section-fungsi">
    <div class="container">
      <div class="row section-header justify-content-center text-center">
        <div class="col-lg-7 reveal">
          <h2 class="section-title text-black">Fungsi</h2>
        </div>
      </div>
      <div class="row g-4">
        <div class="col-md-4 reveal">
          <div class="card-premium text-center h-100">
            <div class="icon-box icon-box-primary mx-auto mb-3"><i class="bi bi-envelope-arrow-down-fill"></i></div>
            <h3 class="card-title">Surat Masuk</h3>
            <p>Melihat informasi surat yang diterima.</p>
          </div>
        </div>
        <div class="col-md-4 reveal">
          <div class="card-premium text-center h-100">
            <div class="icon-box icon-box-primary mx-auto mb-3"><i class="bi bi-envelope-arrow-up-fill"></i></div>
            <h3 class="card-title">Surat Keluar</h3>
            <p>Melihat informasi surat yang dikeluarkan.</p>
          </div>
        </div>
        <div class="col-md-4 reveal">
          <div class="card-premium text-center h-100">
            <div class="icon-box icon-box-primary mx-auto mb-3"><i class="bi bi-search"></i></div>
            <h3 class="card-title">Cari Surat</h3>
            <p>Mencari surat dengan mudah.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- SURAT TERBARU -->
  <section class="section">
    <div class="container">
      <div class="row section-header justify-content-center text-center">
        <div class="col-lg-7 reveal">
          <span class="eyebrow">Arsip Digital</span>
          <h2 class="section-title">Surat Terbaru</h2>
          <p class="section-subtitle mx-auto">Surat masuk dan keluar DISKOMINFO yang baru saja tercatat.</p>
        </div>
      </div>

      <div class="row g-4">
        <?php
        $query = "SELECT t.id, t.`nomor surat1` AS nomor_surat, t.tanggal1, t.perihal1,
                         j.jenis, s.status1
                  FROM tampung t
                  LEFT JOIN surat_jenis j  ON t.jenis_id  = j.id_jenis1
                  LEFT JOIN surat_status s ON t.status_id = s.id_status1
                  ORDER BY t.tanggal1 DESC
                  LIMIT 3";
        $result = mysqli_query($db, $query);

        if ($result && mysqli_num_rows($result) > 0) {
          while ($row = mysqli_fetch_assoc($result)) {
            $jenis  = $row['jenis'] ?? '-';
            $status = $row['status1'] ?? '-';
        ?>
            <div class="col-md-4 reveal">
              <div class="card-premium h-100">
                <div class="d-flex justify-content-between align-items-start mb-3">
                  <div class="icon-box icon-box-primary"><i class="bi <?php echo icon_jenis($jenis); ?>"></i></div>
                  <span class="pill <?php echo pill_jenis($jenis); ?>"><?php echo htmlspecialchars(ucfirst($jenis)); ?></span>
                </div>
                <h3 class="card-title"><?php echo htmlspecialchars($row['perihal1']); ?></h3>
                <p class="text-slate mb-2"><?php echo htmlspecialchars($row['nomor_surat']); ?></p>
                <div class="d-flex justify-content-between align-items-center">
                  <small class="text-slate"><?php echo tanggal_indo($row['tanggal1']); ?></small>
                  <span class="pill <?php echo pill_status($status); ?>"><?php echo htmlspecialchars(ucfirst($status)); ?></span>
                </div>
                <div class="mt-3 text-end">
                  <a href="daftar_surat.php#surat-<?php echo $row['id']; ?>" class="btn btn-sm btn-lihat">Lihat <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
              </div>
            </div>
          <?php
          }
        } else {
          ?>
          <p class="text-center">Belum ada surat.</p>
        <?php } ?>
      </div>

      <div class="text-center mt-4 reveal">
        <a href="daftar_surat.php#daftar-surat-list" class="btn btn-light-custom btn-lg-custom">Lihat Semua Surat <i class="bi bi-arrow-right ms-1"></i></a>
      </div>
    </div>
  </section>

  <!-- CTA -->
  <section class="section">
    <div class="container">
      <div class="cta-section reveal">
        <div class="row align-items-center">
          <div class="col-lg-8">
            <h2 class="mb-2">Butuh bantuan terkait surat?</h2>
            <p class="mb-0 fs-5">Hubungi kami atau langsung cek daftar surat dan pengumuman terbaru.</p>
          </div>
          <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
            <a href="daftar_surat.php#daftar-surat-list" class="btn btn-primary btn-lg-custom">Lihat Daftar Surat <i class="bi bi-arrow-right ms-1"></i></a>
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

  <!-- Bootstrap Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="js/main.js"></script>
  <?php include __DIR__ . '/chatbot/widget.php'; ?>
</body>

</html>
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
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Surat — Surat Kita DISKOMINFO</title>
  <meta name="description" content="Daftar surat masuk dan surat keluar DISKOMINFO — cari dan pantau status surat secara digital.">
  <meta name="keywords" content="daftar surat, surat masuk, surat keluar, diskominfo, surat kita">
  <meta property="og:title" content="Daftar Surat — Surat Kita DISKOMINFO">
  <meta property="og:description" content="Cari dan pantau surat masuk maupun surat keluar DISKOMINFO secara digital.">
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
  <!-- DataTables CSS (integrasi Bootstrap 5, biar ikut style Bootstrap situs) -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" />
  <style>
    .pill-red {
      background-color: #fee2e2;
      color: #dc2626;
    }

    #tabelSurat tbody tr.row-highlight td {
      animation: suratHighlight 2.5s ease;
    }

    @keyframes suratHighlight {
      0% {
        background-color: #ffe066;
      }

      70% {
        background-color: #ffe066;
      }

      100% {
        background-color: transparent;
      }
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
          <li class="nav-item"><a class="nav-link nav2" href="index.php">Home</a></li>
          <li class="nav-item"><a class="nav-link nav2 active" href="daftar_surat.php">Daftar Surat</a></li>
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

  <!-- PAGE HEADER -->
  <header class="page-header">
    <div class="container">
      <h1 class="mb-3">Daftar Surat</h1>
      <div class="breadcrumb-custom">
        <a href="index.php">Home</a> <span>/</span> <span class="active">Daftar Surat</span>
      </div>
    </div>
  </header>

  <!-- DAFTAR SURAT -->
  <section class="section">
    <div class="container">
      <div class="row section-header justify-content-center text-center">
        <div class="col-lg-7 reveal">
          <span class="eyebrow">Arsip Digital</span>
          <h2 class="section-title">Surat Masuk &amp; Surat Keluar</h2>
          <p class="section-subtitle">Semua surat DISKOMINFO tercatat dan dapat dipantau statusnya di sini.</p>
        </div>
      </div>

      <div class="card-premium reveal" id="daftar-surat-list">
        <div class="table-responsive dt-surat-wrapper">
          <table id="tabelSurat" class="table align-middle w-100">
            <thead>
              <tr>
                <th scope="col">Nomor Surat</th>
                <th scope="col">Perihal</th>
                <th scope="col">Kategori</th>
                <th scope="col">Tanggal</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $query = "SELECT t.id, t.`nomor surat1` AS nomor_surat, t.tanggal1, t.perihal1,
                               j.jenis, s.status1
                        FROM tampung t
                        LEFT JOIN surat_jenis j  ON t.jenis_id  = j.id_jenis1
                        LEFT JOIN surat_status s ON t.status_id = s.id_status1
                        ORDER BY t.tanggal1 DESC";
              $result = mysqli_query($db, $query);

              if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                  $jenis   = $row['jenis'] ?? '-';
                  $status  = $row['status1'] ?? '-';
              ?>
                  <tr id="surat-<?php echo $row['id']; ?>">
                    <td><?php echo htmlspecialchars($row['nomor_surat']); ?></td>
                    <td><?php echo htmlspecialchars($row['perihal1']); ?></td>
                    <td><span class="pill <?php echo pill_jenis($jenis); ?>"><?php echo htmlspecialchars(ucfirst($jenis)); ?></span></td>
                    <td><?php echo tanggal_indo($row['tanggal1']); ?></td>
                    <td><span class="pill <?php echo pill_status($status); ?>"><?php echo htmlspecialchars(ucfirst($status)); ?></span></td>
                  </tr>
                <?php
                }
              } else {
                ?>
                <tr>
                  <td colspan="5" class="text-center">Belum ada data surat.</td>
                </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Pagination sekarang otomatis dari DataTables -->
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

  <!-- jQuery (wajib, DataTables butuh ini) -->
  <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
  <!-- DataTables JS (integrasi Bootstrap 5) -->
  <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
  <script>
    $(document).ready(function() {
      var table = $('#tabelSurat').DataTable({
        language: {
          search: "Cari:",
          lengthMenu: "Tampilkan _MENU_ surat",
          info: "Menampilkan _START_–_END_ dari _TOTAL_ surat",
          paginate: {
            first: "&laquo;",
            previous: "&lsaquo;",
            next: "&rsaquo;",
            last: "&raquo;"
          },
          zeroRecords: "Surat tidak ditemukan",
          infoEmpty: "Tidak ada data surat"
        },
        pagingType: "full_numbers"
      });

      // Kalau datang dari link "Lihat" (contoh: daftar_surat.php#surat-12)
      // otomatis lompat ke halaman yang tepat, scroll, dan sorot barisnya.
      var hash = window.location.hash;
      if (hash && hash.indexOf('#surat-') === 0) {
        var targetId = hash.replace('#surat-', '');
        var targetRowId = 'surat-' + targetId;
        var matchedIndex = -1;

        // cari row-nya lewat data internal DataTables, bukan lewat DOM,
        // soalnya row di halaman lain sudah dilepas dari DOM sama DataTables
        table.rows().every(function(rowIdx) {
          var node = this.node();
          if (node && node.id === targetRowId) {
            matchedIndex = rowIdx;
          }
        });

        if (matchedIndex > -1) {
          var pageLength = table.page.len();
          var rowPosition = table.rows({
            search: 'applied'
          }).indexes().indexOf(matchedIndex);

          if (rowPosition > -1 && pageLength > 0) {
            var targetPage = Math.floor(rowPosition / pageLength);
            table.page(targetPage).draw('page');
          }

          setTimeout(function() {
            var el = document.getElementById(targetRowId);
            if (el) {
              el.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
              });
              el.classList.add('row-highlight');
              setTimeout(function() {
                el.classList.remove('row-highlight');
              }, 2500);
            }
          }, 300);
        }
      }
    });
  </script>
  <?php include __DIR__ . '/chatbot/widget.php'; ?>
</body>

</html>
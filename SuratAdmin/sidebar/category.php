<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

$db = new mysqli("localhost", "root", "", "daftar_surat");

if ($db->connect_error) {
    die("Koneksi database gagal: " . $db->connect_error);
}

$userLogin = $_SESSION['id'];

require_once __DIR__ . '/../notifikasi_fungsi.php';
$jumlahNotifBaru = hitungNotifikasiBelumDibaca($db, $userLogin);

// ===== Proses Tambah Surat =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_surat'])) {

    $tanggal    = $_POST['tanggal'];
    $pengirim   = trim($_POST['pengirim']);
    $perihal    = trim($_POST['perihal']);
    $jenisId    = (int) $_POST['jenis_id'];
    $statusId   = (int) $_POST['status_id'];
    $kategoriId = (int) $_POST['kategori_id'];

    // Generate nomor surat otomatis, format: 001/2026 (reset tiap ganti tahun)
    $tahunIni = date('Y');
    $stmtNomor = $db->prepare("SELECT `nomor surat1` FROM tampung WHERE `nomor surat1` LIKE ? ORDER BY id DESC LIMIT 1");
    $likeTahun = "%/" . $tahunIni;
    $stmtNomor->bind_param("s", $likeTahun);
    $stmtNomor->execute();
    $resNomor = $stmtNomor->get_result();
    if ($rowNomor = $resNomor->fetch_assoc()) {
        $urutBaru = (int) explode('/', $rowNomor['nomor surat1'])[0] + 1;
    } else {
        $urutBaru = 1;
    }
    $stmtNomor->close();
    $nomor = str_pad($urutBaru, 3, '0', STR_PAD_LEFT) . '/' . $tahunIni;

    $stmt = $db->prepare("
        INSERT INTO tampung (`nomor surat1`, tanggal1, pengirim1, perihal1, user_id, jenis_id, status_id, kategori_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("ssssiiii", $nomor, $tanggal, $pengirim, $perihal, $userLogin, $jenisId, $statusId, $kategoriId);
    $stmt->execute();
    $stmt->close();

    header("Location: category.php");
    exit;
}

// ===== Proses Edit Surat =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_surat'])) {

    $id         = (int) $_POST['id'];
    $nomor      = trim($_POST['nomor']);
    $tanggal    = $_POST['tanggal'];
    $pengirim   = trim($_POST['pengirim']);
    $perihal    = trim($_POST['perihal']);
    $jenisId    = (int) $_POST['jenis_id'];
    $statusId   = (int) $_POST['status_id'];
    $kategoriId = (int) $_POST['kategori_id'];

    $stmt = $db->prepare("
        UPDATE tampung
        SET `nomor surat1` = ?, tanggal1 = ?, pengirim1 = ?, perihal1 = ?, jenis_id = ?, status_id = ?, kategori_id = ?
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ssssiiiii", $nomor, $tanggal, $pengirim, $perihal, $jenisId, $statusId, $kategoriId, $id, $userLogin);
    $stmt->execute();
    $stmt->close();

    header("Location: category.php");
    exit;
}

// ===== Proses Hapus Surat -> PINDAH KE TEMPAT SAMPAH (soft delete) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_surat'])) {

    $id = (int) $_POST['id'];

    $stmt = $db->prepare("UPDATE tampung SET deleted_at = NOW() WHERE id = ? AND user_id = ? AND deleted_at IS NULL");
    $stmt->bind_param("ii", $id, $userLogin);
    $stmt->execute();
    $stmt->close();

    header("Location: category.php");
    exit;
}

// ===== Pencarian =====
$kataKunci = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

// ===== Ambil daftar kategori, jenis, status buat dropdown & tab =====
$daftarKategori = $db->query("SELECT id_kategori1, kategori FROM surat_kategori ORDER BY id_kategori1")->fetch_all(MYSQLI_ASSOC);
$daftarJenis    = $db->query("SELECT id_jenis1, jenis FROM surat_jenis ORDER BY id_jenis1")->fetch_all(MYSQLI_ASSOC);
$daftarStatus   = $db->query("SELECT id_status1, status1 FROM surat_status ORDER BY id_status1")->fetch_all(MYSQLI_ASSOC);

// ===== Ambil surat per kategori (dipakai buat isi tiap tab) =====
function ambilSuratPerKategori($db, $userLogin, $kategoriId, $kataKunci)
{
    $sql = "
        SELECT tampung.*, surat_jenis.jenis, surat_status.status1,
               login.name1 AS nama_akun, login.profile AS foto_akun
        FROM tampung
        LEFT JOIN surat_jenis ON tampung.jenis_id = surat_jenis.id_jenis1
        LEFT JOIN surat_status ON tampung.status_id = surat_status.id_status1
        LEFT JOIN login ON tampung.user_id = login.id
        WHERE tampung.user_id = ? AND tampung.kategori_id = ? AND tampung.deleted_at IS NULL
    ";
    $params = [$userLogin, $kategoriId];
    $types  = "ii";

    if ($kataKunci !== '') {
        $sql .= " AND (`nomor surat1` LIKE ? OR pengirim1 LIKE ? OR perihal1 LIKE ?)";
        $like = "%$kataKunci%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= "sss";
    }

    $sql .= " ORDER BY tampung.tanggal1 DESC, tampung.id DESC";

    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $data;
}

$dataPerKategori = [];
foreach ($daftarKategori as $kat) {
    $dataPerKategori[$kat['id_kategori1']] = ambilSuratPerKategori($db, $userLogin, $kat['id_kategori1'], $kataKunci);
}

$stmtProfil = $db->prepare("SELECT name1, profile, email1 FROM login WHERE id = ?");
$stmtProfil->bind_param("i", $userLogin);
$stmtProfil->execute();
$profilRow = $stmtProfil->get_result()->fetch_assoc();
$stmtProfil->close();
$namaLogin = $profilRow['name1'] ?? ($_SESSION['username'] ?? 'User');
$inisialLogin = strtoupper(substr($namaLogin, 0, 2));
$avatarPath = (!empty($profilRow['profile']) && file_exists(__DIR__ . '/../' . $profilRow['profile'])) ? '../' . $profilRow['profile'] : null;
$emailLogin = !empty($profilRow['email1']) ? $profilRow['email1'] : '-';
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../table/css/style.css">
    <link rel="stylesheet" href="../surat-masuk.css">
    <link rel="stylesheet" href="../fab.css">
    <link href="https://cdn.datatables.net/v/dt/dt-3.0.1/e-3.0.0/datatables.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../table/css/datatables.min.css">
    <style>
        .kategori-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .kategori-btn {
            padding: 9px 22px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #475569;
            border-radius: 999px;
            font-weight: 500;
            font-size: 14px;
            font-family: 'Ubuntu', sans-serif;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .kategori-btn:hover {
            background: #eef2f7;
            border-color: #cbd5e1;
            color: #1e293b;
        }

        .kategori-btn.active {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            border-color: #1d4ed8;
            color: #fff;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
        }
    </style>
</head>

<body>

    <div class="app" id="app">

        <div class="overlay" id="overlay"></div>

        <aside class="sidebar">
            <div class="sidebar-brand">
                <img src="../image/kominfo (2).png" alt="Logo Surat Izin" class="logo">
                <div class="name">DISKOMINFO<small>Surat Izin</small></div>
            </div>

            <div class="sidebar-section">Menu Utama</div>
            <nav class="sidebar-nav">
                <a href="../Surat.php" class="nav-item"><i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span></a>
                <a href="surat masuk.php" class="nav-item"><i class="bi bi-envelope-arrow-down"></i><span>Surat
                        Masuk</span></a>
                <a href="surat keluar.php" class="nav-item"><i class="bi bi-envelope-arrow-up"></i><span>Surat
                        Keluar</span></a>
                <a href="category.php" class="nav-item active"><i class="bi bi-tags"></i><span>Kategori</span></a>
                <a href="pengumuman.php" class="nav-item"><i class="bi bi-megaphone-fill"></i><span>Pengumuman</span></a>
                <!-- [BARU] menu Sampah -->
                <a href="sampah.php" class="nav-item"><i class="bi bi-trash3"></i><span>Sampah</span></a>
            </nav>

            <div class="sidebar-section">Lainnya</div>
            <nav class="sidebar-nav">
                <a href="profile.php" class="nav-item"><i class="bi bi-person"></i><span>Profile</span></a>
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
                        </div>
                    </div>

                    <a href="../notifikasi.php" class="icon-btn bell" style="position:relative;">
                        <i class="bi bi-bell"></i>
                        <?php if ($jumlahNotifBaru > 0): ?>
                            <span class="badge-notif"><?= $jumlahNotifBaru ?></span>
                        <?php endif; ?>
                    </a>

                    <div class="profile-menu" id="profileMenu">
                        <?php if ($avatarPath): ?>
                            <img src="<?= htmlspecialchars($avatarPath) ?>" class="topbar-avatar" id="profileTrigger" style="object-fit:cover;">
                        <?php else: ?>
                            <div class="topbar-avatar" id="profileTrigger"><?= htmlspecialchars($inisialLogin) ?></div>
                        <?php endif; ?>

                        <div class="dropdown-menu" id="dropdownMenu">
                            <a href="profile.php" class="dropdown-item"><i class="bi bi-person"></i> Profile</a>
                            <a href="../logout.php" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Log
                                Out</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="container-fluid px-3 px-md-5 py-4">

                <div class="text-center mb-5">
                    <h1 class="fw-bold">Kategori</h1>
                    <p class="subtitle">
                        Selamat datang di tempat pengelolaan surat
                    </p>
                </div>

                <div class="kategori-filter">
                    <button type="button" class="kategori-btn active" data-filter="all">Semua</button>
                    <?php foreach ($daftarKategori as $kat): ?>
                        <button type="button" class="kategori-btn" data-filter="<?= (int) $kat['id_kategori1'] ?>">
                            <?= htmlspecialchars($kat['kategori']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="kategori-wrap">
                    <table id="myTable" class="tabel-kategori">
                        <thead>
                            <tr>
                                <th>Nomor Surat</th>
                                <th>Tanggal</th>
                                <th>Pengirim/Tujuan</th>
                                <th>Perihal</th>
                                <th>Jenis</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $semuaSurat = [];
                            foreach ($dataPerKategori as $katId => $katData) {
                                foreach ($katData as $row) {
                                    $row['_kategori_id'] = $katId;
                                    $semuaSurat[] = $row;
                                }
                            }
                            ?>
                            <?php if (count($semuaSurat) > 0): ?>
                                <?php foreach ($semuaSurat as $row): ?>
                                    <tr data-kategori-id="<?= (int) $row['_kategori_id'] ?>">
                                        <td><?= htmlspecialchars($row['nomor surat1']) ?></td>
                                        <td><?= htmlspecialchars($row['tanggal1']) ?></td>
                                        <td><?= htmlspecialchars($row['pengirim1']) ?></td>
                                        <td><?= htmlspecialchars($row['perihal1']) ?></td>
                                        <td><?= htmlspecialchars($row['jenis']) ?></td>
                                        <td><?= htmlspecialchars($row['status1']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>


            <script type="text/javascript" src="jquery/jquery-4.0.0.min.js"></script>
            <script src="https://cdn.datatables.net/v/dt/dt-3.0.1/e-3.0.0/datatables.min.js"></script>
            <script>
                const table = new DataTable('#myTable', {
                    columnControl: ['order', ['orderAsc', 'orderDesc', 'search']],
                    language: {
                        emptyTable: 'Belum ada data surat.'
                    }
                });

                let filterKategoriAktif = 'all';

                document.querySelectorAll('.kategori-btn').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        document.querySelectorAll('.kategori-btn').forEach(function(b) {
                            b.classList.remove('active');
                        });
                        this.classList.add('active');
                        filterKategoriAktif = this.dataset.filter;
                        table.draw();
                    });
                });

                DataTable.ext.search.push(function(settings, data, dataIndex) {
                    if (filterKategoriAktif === 'all') return true;
                    const baris = table.row(dataIndex).node();
                    return baris.dataset.kategoriId === filterKategoriAktif;
                });
            </script>

            <script src='https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js'></script>
            <script src='https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js'></script>
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
            <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
            <script src="../table/js/script.js"></script>
            <script src="../table/js/datatables.min.js"></script>

            <footer class="bg-dark text-white py-3 px-4 w-100">
                <div class="d-flex justify-content-between align-items-center w-100">
                    <span>&copy;2026 Surat Kita</span>
                    <span>Created By Yaps Team</span>
                </div>
            </footer>
</body>

</html>
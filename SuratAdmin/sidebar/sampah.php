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

require_once __DIR__ . '/sampah_fungsi.php';
require_once __DIR__ . '/../notifikasi_fungsi.php';

$userLogin = (int) $_SESSION['id'];
$jumlahNotifBaru = hitungNotifikasiBelumDibaca($db, $userLogin);

$stmtProfil = $db->prepare("SELECT name1, profile, email1 FROM login WHERE id = ?");
$stmtProfil->bind_param("i", $userLogin);
$stmtProfil->execute();
$profilRow = $stmtProfil->get_result()->fetch_assoc();
$stmtProfil->close();
$namaLogin    = $profilRow['name1'] ?? ($_SESSION['username'] ?? 'User');
$inisialLogin = strtoupper(substr($namaLogin, 0, 2));
$avatarPath   = (!empty($profilRow['profile']) && file_exists(__DIR__ . '/../' . $profilRow['profile'])) ? '../' . $profilRow['profile'] : null;
$emailLogin = !empty($profilRow['email1']) ? $profilRow['email1'] : '-';

// ---- Filter: semua / masuk / keluar ----
$filter = $_GET['filter'] ?? 'semua';
if (!in_array($filter, ['semua', 'masuk', 'keluar'], true)) {
    $filter = 'semua';
}

$sql = "
    SELECT tampung.id, tampung.`nomor surat1` AS nomor, tampung.tanggal1,
           tampung.pengirim1, tampung.perihal1, tampung.deleted_at,
           surat_jenis.jenis
    FROM tampung
    LEFT JOIN surat_jenis ON tampung.jenis_id = surat_jenis.id_jenis1
    WHERE tampung.user_id = ? AND tampung.deleted_at IS NOT NULL
";
$params = [$userLogin];
$types  = "i";

if ($filter === 'masuk') {
    $sql .= " AND surat_jenis.jenis = ?";
    $params[] = 'Masuk';
    $types .= "s";
} elseif ($filter === 'keluar') {
    $sql .= " AND surat_jenis.jenis = ?";
    $params[] = 'Keluar';
    $types .= "s";
}

$sql .= " ORDER BY tampung.deleted_at DESC, tampung.id DESC";

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Total seluruh isi sampah (untuk tombol Kosongkan)
$stmtTotal = $db->prepare("SELECT COUNT(*) AS total FROM tampung WHERE user_id = ? AND deleted_at IS NOT NULL");
$stmtTotal->bind_param("i", $userLogin);
$stmtTotal->execute();
$totalSampah = (int) $stmtTotal->get_result()->fetch_assoc()['total'];
$stmtTotal->close();

$csrf = csrfToken();

$pesanMap = [
    'dipulihkan'  => ['success', 'Surat berhasil dipulihkan.'],
    'dihapus'     => ['success', 'Surat dihapus permanen.'],
    'dikosongkan' => ['success', 'Tempat Sampah dikosongkan.'],
    'gagal'       => ['danger',  'Aksi gagal atau surat tidak ditemukan.'],
];
$notif = $pesanMap[$_GET['pesan'] ?? ''] ?? null;

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tempat Sampah | Surat Izin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Ubuntu:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../table/css/style.css">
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
                <a href="category.php" class="nav-item"><i class="bi bi-tags"></i><span>Kategori</span></a>
                <a href="pengumuman.php" class="nav-item"><i class="bi bi-megaphone-fill"></i><span>Pengumuman</span></a>
                <a href="sampah.php" class="nav-item active"><i class="bi bi-trash3"></i><span>Sampah</span></a>
            </nav>

            <div class="sidebar-section">Lainnya</div>
            <nav class="sidebar-nav">
                <a href="profile.php" class="nav-item"><i class="bi bi-person"></i><span>Profile</span></a>
            </nav>

            <div class="sidebar-footer">
                <?php if ($avatarPath): ?>
                    <img src="<?= e($avatarPath) ?>" class="avatar" style="object-fit:cover;">
                <?php else: ?>
                    <div class="avatar"><?= e($inisialLogin) ?></div>
                <?php endif; ?>
                <div class="who"><?= e($namaLogin) ?><small><?= e($emailLogin) ?></small></div>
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
                            <span class="badge-notif"><?= (int) $jumlahNotifBaru ?></span>
                        <?php endif; ?>
                    </a>

                    <div class="profile-menu" id="profileMenu">
                        <?php if ($avatarPath): ?>
                            <img src="<?= e($avatarPath) ?>" class="topbar-avatar" id="profileTrigger" style="object-fit:cover;">
                        <?php else: ?>
                            <div class="topbar-avatar" id="profileTrigger"><?= e($inisialLogin) ?></div>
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

                <div class="text-center mb-4">
                    <h1 class="fw-bold">Tempat Sampah</h1>
                    <p class="subtitle">
                        Surat yang dihapus disimpan di sini sampai Anda menghapusnya permanen.
                    </p>
                </div>

                <?php if ($notif): ?>
                    <div class="alert alert-<?= $notif[0] ?> alert-dismissible fade show" role="alert">
                        <?= e($notif[1]) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="btn-group" role="group" aria-label="Filter jenis surat">
                        <a href="sampah.php?filter=semua" class="btn <?= $filter === 'semua' ? 'btn-primary' : 'btn-outline-primary' ?>">Semua</a>
                        <a href="sampah.php?filter=masuk" class="btn <?= $filter === 'masuk' ? 'btn-primary' : 'btn-outline-primary' ?>">Surat Masuk</a>
                        <a href="sampah.php?filter=keluar" class="btn <?= $filter === 'keluar' ? 'btn-primary' : 'btn-outline-primary' ?>">Surat Keluar</a>
                    </div>

                    <form method="POST" action="sampah_aksi.php"
                        onsubmit="return confirm('Kosongkan Tempat Sampah?\n\nSEMUA <?= $totalSampah ?> surat di sampah (termasuk berkasnya) akan dihapus PERMANEN dan tidak bisa dikembalikan.');">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="aksi" value="kosongkan">
                        <button type="submit" class="btn btn-danger" <?= $totalSampah === 0 ? 'disabled' : '' ?>>
                            <i class="bi bi-trash3-fill"></i> Kosongkan Sampah
                        </button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="tabel-kategori tabel-lebar">
                        <thead>
                            <tr>
                                <th>Nomor Surat</th>
                                <th>Tanggal</th>
                                <th>Pengirim/Tujuan</th>
                                <th>Perihal</th>
                                <th>Jenis</th>
                                <th>Dipindahkan Pada</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($daftar) === 0): ?>
                                <tr>
                                    <td colspan="7" class="py-4">Tempat Sampah kosong.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftar as $s): ?>
                                    <tr>
                                        <td><?= e($s['nomor']) ?></td>
                                        <td><?= e($s['tanggal1']) ?></td>
                                        <td><?= e($s['pengirim1']) ?></td>
                                        <td><?= e($s['perihal1']) ?></td>
                                        <td><?= e($s['jenis'] ?? '-') ?></td>
                                        <td><?= e(date('d-m-Y H:i', strtotime($s['deleted_at']))) ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1 flex-nowrap justify-content-center">
                                                <form method="POST" action="sampah_aksi.php" class="d-inline"
                                                    onsubmit="return confirm('Pulihkan surat ini?');">
                                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                                    <input type="hidden" name="aksi" value="pulihkan">
                                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-success">
                                                        <i class="bi bi-arrow-counterclockwise"></i> Pulihkan
                                                    </button>
                                                </form>
                                                <form method="POST" action="sampah_aksi.php" class="d-inline"
                                                    onsubmit="return confirm('Hapus permanen surat ini?\n\nSurat dan berkasnya tidak bisa dikembalikan.');">
                                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                                    <input type="hidden" name="aksi" value="hapus_permanen">
                                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="bi bi-x-octagon"></i> Hapus Permanen
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
    <script src="../table/js/script.js"></script>
</body>

</html>
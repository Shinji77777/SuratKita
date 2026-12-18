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

// ==========================================================
// KONFIGURASI UPLOAD GAMBAR PENGUMUMAN
// Fisik disimpan di SuratAdmin/image/uploads/foto_pengumuman/
// (folder yang sama dengan avatar/banner/file_surat lainnya).
// Path yang DISIMPAN ke database dibuat root-relative terhadap
// folder SuratAdmin (TANPA "../"), supaya path yang sama bisa
// dipakai baik di admin (sidebar/) maupun nanti di web publik -
// tinggal beda prefix aja pas ditampilkan.
// ==========================================================
$uploadDir = __DIR__ . '/../image/uploads/foto_pengumuman/';
$uploadUrl = 'image/uploads/foto_pengumuman/';
$maxFileSize = 5 * 1024 * 1024; // maksimal 5 MB
$allowedMime = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp'
];

// Buat folder upload jika belum ada
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// ==========================================================
// FUNGSI UPLOAD GAMBAR
// ==========================================================
function uploadGambarPengumuman($file, $uploadDir, $uploadUrl, $allowedMime, $maxFileSize)
{
    // Tidak ada file yang dipilih = tidak masalah karena upload bersifat opsional
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        die('Upload gambar gagal. Silakan coba lagi.');
    }

    if ($file['size'] > $maxFileSize) {
        die('Ukuran gambar terlalu besar. Maksimal 5 MB.');
    }

    // Cek MIME asli file, bukan hanya ekstensi
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMime[$mime])) {
        die('Format gambar tidak didukung. Gunakan JPG, PNG, atau WEBP.');
    }

    $extension = $allowedMime[$mime];
    $newName = 'pengumuman_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $destination = $uploadDir . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        die('Gambar gagal disimpan ke server.');
    }

    return $uploadUrl . $newName;
}

// ==========================================================
// PROSES TAMBAH PENGUMUMAN
// Bisa ketik berita, upload gambar, atau keduanya.
// ==========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_pengumuman'])) {
    $judulPengumuman = trim($_POST['judul_pengumuman'] ?? '');
    $isiPengumuman   = trim($_POST['isi_pengumuman'] ?? '');

    if ($judulPengumuman === '') {
        die('Judul pengumuman wajib diisi.');
    }

    // Upload gambar bersifat opsional
    $gambarPengumuman = uploadGambarPengumuman(
        $_FILES['gambar_pengumuman'] ?? null,
        $uploadDir,
        $uploadUrl,
        $allowedMime,
        $maxFileSize
    );

    $stmt = $db->prepare("INSERT INTO pengumuman (judul, Pengumuman, gambar, Date) VALUES (?, ?, ?, CURDATE())");
    $stmt->bind_param("sss", $judulPengumuman, $isiPengumuman, $gambarPengumuman);
    $stmt->execute();
    $stmt->close();

    buatNotifikasi($db, $userLogin, 'Pengumuman Baru', "Pengumuman \"$judulPengumuman\" telah dipublikasikan.", 'sidebar/pengumuman.php');

    header("Location: pengumuman.php");
    exit;
}

// ==========================================================
// PROSES EDIT PENGUMUMAN
// Gambar lama tetap dipakai kalau tidak upload gambar baru.
// ==========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_pengumuman'])) {
    $id              = (int) ($_POST['id'] ?? 0);
    $judulPengumuman = trim($_POST['judul_pengumuman'] ?? '');
    $isiPengumuman   = trim($_POST['isi_pengumuman'] ?? '');

    if ($id <= 0 || $judulPengumuman === '') {
        die('Data pengumuman tidak valid.');
    }

    // Ambil gambar lama
    $stmtOld = $db->prepare("SELECT gambar FROM pengumuman WHERE id = ?");
    $stmtOld->bind_param("i", $id);
    $stmtOld->execute();
    $oldRow = $stmtOld->get_result()->fetch_assoc();
    $stmtOld->close();

    $gambarLama = $oldRow['gambar'] ?? null;

    // Cek apakah user memilih gambar baru
    $adaGambarBaru = isset($_FILES['gambar_pengumuman']) &&
        $_FILES['gambar_pengumuman']['error'] !== UPLOAD_ERR_NO_FILE;

    if ($adaGambarBaru) {
        $gambarBaru = uploadGambarPengumuman(
            $_FILES['gambar_pengumuman'],
            $uploadDir,
            $uploadUrl,
            $allowedMime,
            $maxFileSize
        );

        $stmt = $db->prepare("UPDATE pengumuman SET judul = ?, Pengumuman = ?, gambar = ? WHERE id = ?");
        $stmt->bind_param("sssi", $judulPengumuman, $isiPengumuman, $gambarBaru, $id);
        $stmt->execute();
        $stmt->close();

        // Hapus gambar lama setelah database berhasil di-update
        if (!empty($gambarLama)) {
            $oldFile = __DIR__ . '/../' . $gambarLama;
            if (is_file($oldFile)) {
                unlink($oldFile);
            }
        }
    } else {
        // Tidak upload gambar baru = gambar lama tetap digunakan
        $stmt = $db->prepare("UPDATE pengumuman SET judul = ?, Pengumuman = ? WHERE id = ?");
        $stmt->bind_param("ssi", $judulPengumuman, $isiPengumuman, $id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: pengumuman.php");
    exit;
}

// ==========================================================
// PROSES HAPUS PENGUMUMAN
// Gambar juga ikut dihapus dari folder.
// ==========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_pengumuman'])) {
    $id = (int) ($_POST['id'] ?? 0);

    // Ambil nama/path gambar sebelum menghapus data
    $stmtOld = $db->prepare("SELECT gambar FROM pengumuman WHERE id = ?");
    $stmtOld->bind_param("i", $id);
    $stmtOld->execute();
    $oldRow = $stmtOld->get_result()->fetch_assoc();
    $stmtOld->close();

    $gambarLama = $oldRow['gambar'] ?? null;

    $stmt = $db->prepare("DELETE FROM pengumuman WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    // Hapus file gambar dari folder
    if (!empty($gambarLama)) {
        $oldFile = __DIR__ . '/../' . $gambarLama;
        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }

    header("Location: pengumuman.php");
    exit;
}

// ==========================================================
// AMBIL SEMUA PENGUMUMAN
// ==========================================================
$daftarPengumuman = $db->query(
    "SELECT id, judul, Pengumuman, gambar, Date FROM pengumuman ORDER BY id DESC"
)->fetch_all(MYSQLI_ASSOC);

// ==========================================================
// ARRAY NAMA BULAN INDONESIA
// ==========================================================
$bulan_indo = [
    1 => "Januari",
    2 => "Februari",
    3 => "Maret",
    4 => "April",
    5 => "Mei",
    6 => "Juni",
    7 => "Juli",
    8 => "Agustus",
    9 => "September",
    10 => "Oktober",
    11 => "November",
    12 => "Desember"
];

function formatTanggalIndo($tanggal, $bulan_indo)
{
    if (empty($tanggal) || $tanggal === "0000-00-00") {
        return "-";
    }

    $ts = strtotime($tanggal);
    return date("j", $ts) . " " . $bulan_indo[(int) date("n", $ts)] . " " . date("Y", $ts);
}

// ==========================================================
// AMBIL PROFIL USER
// ==========================================================
$stmtProfil = $db->prepare("SELECT name1, profile, email1 FROM login WHERE id = ?");
$stmtProfil->bind_param("i", $userLogin);
$stmtProfil->execute();
$profilRow = $stmtProfil->get_result()->fetch_assoc();
$stmtProfil->close();

$namaLogin    = $profilRow['name1'] ?? ($_SESSION['username'] ?? 'User');
$inisialLogin = strtoupper(substr($namaLogin, 0, 2));
$avatarPath   = (!empty($profilRow['profile']) && file_exists(__DIR__ . '/../' . $profilRow['profile'])) ? '../' . $profilRow['profile'] : null;
$emailLogin = !empty($profilRow['email1']) ? $profilRow['email1'] : '-';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengumuman | Surat Izin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Ubuntu:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.datatables.net/v/dt/dt-3.0.1/e-3.0.0/datatables.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../table/css/datatables.min.css">
    <link rel="stylesheet" href="../table/css/style.css">
    <link rel="stylesheet" href="../table/css/pengumuman.css">

    <style>
        /* ===== Preview gambar di tabel ===== */
        .pengumuman-gambar {
            width: 70px;
            height: 48px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            cursor: pointer;
            transition: .2s ease;
        }

        .pengumuman-gambar:hover {
            transform: scale(1.04);
        }

        /* ===== Preview gambar di modal ===== */
        .preview-gambar {
            width: 100%;
            max-height: 220px;
            object-fit: contain;
            border-radius: 10px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
        }

        .gambar-lama-edit {
            margin-top: 10px;
        }
    </style>
</head>

<body>
    <div class="app" id="app">
        <div class="overlay" id="overlay"></div>

        <!-- ================= SIDEBAR ================= -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <img src="../image/kominfo (2).png" alt="Logo Surat Izin" class="logo">
                <div class="name">
                    DISKOMINFO
                    <small>Surat Izin</small>
                </div>
            </div>

            <div class="sidebar-section">Menu Utama</div>

            <nav class="sidebar-nav">
                <a href="../Surat.php" class="nav-item">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
                <a href="surat masuk.php" class="nav-item">
                    <i class="bi bi-envelope-arrow-down"></i>
                    <span>Surat Masuk</span>
                </a>
                <a href="surat keluar.php" class="nav-item">
                    <i class="bi bi-envelope-arrow-up"></i>
                    <span>Surat Keluar</span>
                </a>
                <a href="category.php" class="nav-item">
                    <i class="bi bi-tags"></i>
                    <span>Kategori</span>
                </a>
                <a href="pengumuman.php" class="nav-item active">
                    <i class="bi bi-megaphone-fill"></i>
                    <span>Pengumuman</span>
                </a>
                 <a href="sampah.php" class="nav-item">
                    <i class="bi bi-trash3"></i>
                    <span>Sampah</span>
                </a>
            </nav>

            <div class="sidebar-section">Lainnya</div>

            <nav class="sidebar-nav">
                <a href="profile.php" class="nav-item">
                    <i class="bi bi-person"></i>
                    <span>Profile</span>
                </a>
            </nav>

            <!-- PROFILE SIDEBAR -->
            <div class="sidebar-footer">
                <?php if ($avatarPath): ?>
                    <img src="<?= htmlspecialchars($avatarPath) ?>" class="avatar" style="object-fit:cover;">
                <?php else: ?>
                    <div class="avatar"><?= htmlspecialchars($inisialLogin) ?></div>
                <?php endif; ?>

                <div class="who">
                    <?= htmlspecialchars($namaLogin) ?>
                    <small><?= htmlspecialchars($emailLogin) ?></small>
                </div>
            </div>
        </aside>

        <!-- ================= MAIN ================= -->
        <div class="main">

            <!-- TOPBAR -->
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
                            <a href="profile.php" class="dropdown-item">
                                <i class="bi bi-person"></i>
                                Profile
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="../logout.php" class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-right"></i>
                                Log Out
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================= CONTENT ================= -->
            <div class="container-fluid px-3 px-md-4 py-4">

                <!-- JUDUL -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                    <div class="text-center text-md-start">
                        <h1 class="fw-bold mb-1">Pengumuman</h1>
                        <p class="subtitle mb-0">Kelola pengumuman yang tampil untuk pengunjung</p>
                    </div>

                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                        <i class="bi bi-plus-lg"></i>
                        Tambah Pengumuman
                    </button>
                </div>

                <!-- ================= TABEL ================= -->
                <div class="kategori-wrap">
                    <div class="table-responsive">
                        <table id="myTable" class="tabel-kategori" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Judul Pengumuman</th>
                                    <th>Isi Pengumuman</th>
                                    <th>Gambar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daftarPengumuman as $row): ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars(formatTanggalIndo($row['Date'], $bulan_indo)) ?>
                                        </td>

                                        <td class="judul-cell">
                                            <div class="pengumuman-judul">
                                                <?= htmlspecialchars($row['judul']) ?>
                                            </div>
                                        </td>

                                        <td class="isi-cell">
                                            <?php if (!empty($row['Pengumuman'])): ?>
                                                <div class="pengumuman-preview text-muted small">
                                                    <?= htmlspecialchars($row['Pengumuman']) ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="gambar-cell">
                                            <?php if (!empty($row['gambar'])): ?>
                                                <div class="pengumuman-gambar-wrap">
                                                    <img
                                                        src="../<?= htmlspecialchars($row['gambar']) ?>"
                                                        alt="Gambar Pengumuman"
                                                        class="pengumuman-gambar"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalGambar"
                                                        data-gambar="../<?= htmlspecialchars($row['gambar'], ENT_QUOTES) ?>">
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="aksi-cell">
                                            <!-- EDIT -->
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-primary btn-edit-pengumuman"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEdit"
                                                data-id="<?= (int) $row['id'] ?>"
                                                data-judul="<?= htmlspecialchars($row['judul'], ENT_QUOTES) ?>"
                                                data-isi="<?= htmlspecialchars($row['Pengumuman'], ENT_QUOTES) ?>"
                                                data-gambar="<?= !empty($row['gambar']) ? '../' . htmlspecialchars($row['gambar'], ENT_QUOTES) : '' ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>

                                            <!-- HAPUS -->
                                            <form action="pengumuman.php" method="POST" class="form-hapus-pengumuman d-inline">
                                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <button type="submit" name="hapus_pengumuman" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ================= FOOTER ================= -->
            <footer class="bg-dark text-white py-3 px-4">
                <div class="d-flex justify-content-between align-items-center w-100">
                    <span>&copy;2026 Surat Kita</span>
                    <span>Created By Yaps Team</span>
                </div>
            </footer>

        </div>
        <!-- END MAIN -->
    </div>
    <!-- END APP -->

    <!-- ================= MODAL TAMBAH ================= -->
    <div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="pengumuman.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Pengumuman</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <label for="judul_pengumuman_tambah" class="form-label">Judul Pengumuman</label>
                        <input
                            type="text"
                            class="form-control mb-3"
                            id="judul_pengumuman_tambah"
                            name="judul_pengumuman"
                            placeholder="Masukkan judul pengumuman"
                            required>

                        <label for="isi_pengumuman_tambah" class="form-label">
                            Isi Pengumuman <span class="text-muted">(opsional)</span>
                        </label>
                        <textarea
                            class="form-control mb-3"
                            id="isi_pengumuman_tambah"
                            name="isi_pengumuman"
                            rows="5"
                            placeholder="Tulis berita/pengumuman di sini..."></textarea>

                        <label for="gambar_pengumuman_tambah" class="form-label">
                            Gambar / Infografis <span class="text-muted">(opsional)</span>
                        </label>
                        <input
                            type="file"
                            class="form-control"
                            id="gambar_pengumuman_tambah"
                            name="gambar_pengumuman"
                            accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">Format: JPG, PNG, WEBP. Maksimal 5 MB.</div>

                        <div class="mt-3 d-none" id="previewTambahWrap">
                            <img src="" alt="Preview gambar" class="preview-gambar" id="previewTambah">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_pengumuman" class="btn btn-primary">
                            <i class="bi bi-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODAL EDIT ================= -->
    <div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="pengumuman.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Pengumuman</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">

                        <label for="judul_pengumuman_edit" class="form-label">Judul Pengumuman</label>
                        <input
                            type="text"
                            class="form-control mb-3"
                            id="judul_pengumuman_edit"
                            name="judul_pengumuman"
                            required>

                        <label for="isi_pengumuman_edit" class="form-label">
                            Isi Pengumuman <span class="text-muted">(opsional)</span>
                        </label>
                        <textarea
                            class="form-control mb-3"
                            id="isi_pengumuman_edit"
                            name="isi_pengumuman"
                            rows="5"></textarea>

                        <label for="gambar_pengumuman_edit" class="form-label">
                            Ganti Gambar / Infografis <span class="text-muted">(opsional)</span>
                        </label>
                        <input
                            type="file"
                            class="form-control"
                            id="gambar_pengumuman_edit"
                            name="gambar_pengumuman"
                            accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">Kosongkan jika ingin tetap memakai gambar lama.</div>

                        <div class="gambar-lama-edit d-none" id="gambarLamaWrap">
                            <small class="text-muted d-block mb-2">Gambar saat ini:</small>
                            <img src="" alt="Gambar lama" class="preview-gambar" id="gambarLamaEdit">
                        </div>

                        <div class="mt-3 d-none" id="previewEditWrap">
                            <small class="text-muted d-block mb-2">Preview gambar baru:</small>
                            <img src="" alt="Preview gambar baru" class="preview-gambar" id="previewEdit">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit_pengumuman" class="btn btn-primary">
                            <i class="bi bi-save"></i> Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODAL LIHAT GAMBAR ================= -->
    <div class="modal fade" id="modalGambar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-dark">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-white">Gambar Pengumuman</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img src="" alt="Gambar Pengumuman" id="gambarModal" style="max-width:100%; max-height:75vh; object-fit:contain;">
                </div>
            </div>
        </div>
    </div>

    <!-- ================= JAVASCRIPT ================= -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../table/js/script.js"></script>
    <script src="https://cdn.datatables.net/v/dt/dt-3.0.1/e-3.0.0/datatables.min.js"></script>

    <script>
        // DataTables
        new DataTable('#myTable', {
            columnControl: ['order', ['orderAsc', 'orderDesc', 'search']],
            columnDefs: [{
                targets: 4,
                orderable: false,
                searchable: false
            }]
        });

        // =====================================================
        // PREVIEW GAMBAR SAAT TAMBAH
        // =====================================================
        const inputGambarTambah = document.getElementById('gambar_pengumuman_tambah');
        const previewTambah = document.getElementById('previewTambah');
        const previewTambahWrap = document.getElementById('previewTambahWrap');

        inputGambarTambah.addEventListener('change', function() {
            const file = this.files[0];

            if (!file) {
                previewTambahWrap.classList.add('d-none');
                previewTambah.removeAttribute('src');
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                previewTambah.src = e.target.result;
                previewTambahWrap.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });

        // =====================================================
        // ISI MODAL EDIT
        // =====================================================
        document.querySelectorAll('.btn-edit-pengumuman').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('edit_id').value = this.getAttribute('data-id');
                document.getElementById('judul_pengumuman_edit').value = this.getAttribute('data-judul');
                document.getElementById('isi_pengumuman_edit').value = this.getAttribute('data-isi');

                const gambar = this.getAttribute('data-gambar');
                const gambarLamaWrap = document.getElementById('gambarLamaWrap');
                const gambarLamaEdit = document.getElementById('gambarLamaEdit');

                if (gambar) {
                    gambarLamaEdit.src = gambar;
                    gambarLamaWrap.classList.remove('d-none');
                } else {
                    gambarLamaEdit.removeAttribute('src');
                    gambarLamaWrap.classList.add('d-none');
                }

                // Reset preview gambar baru
                document.getElementById('gambar_pengumuman_edit').value = '';
                document.getElementById('previewEditWrap').classList.add('d-none');
                document.getElementById('previewEdit').removeAttribute('src');
            });
        });

        // =====================================================
        // PREVIEW GAMBAR BARU SAAT EDIT
        // =====================================================
        const inputGambarEdit = document.getElementById('gambar_pengumuman_edit');
        const previewEdit = document.getElementById('previewEdit');
        const previewEditWrap = document.getElementById('previewEditWrap');

        inputGambarEdit.addEventListener('change', function() {
            const file = this.files[0];

            if (!file) {
                previewEditWrap.classList.add('d-none');
                previewEdit.removeAttribute('src');
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                previewEdit.src = e.target.result;
                previewEditWrap.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });

        // =====================================================
        // MODAL LIHAT GAMBAR
        // =====================================================
        document.querySelectorAll('.pengumuman-gambar').forEach(function(img) {
            img.addEventListener('click', function() {
                document.getElementById('gambarModal').src = this.getAttribute('data-gambar');
            });
        });

        // =====================================================
        // KONFIRMASI HAPUS
        // =====================================================
        document.querySelectorAll('.form-hapus-pengumuman').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                if (!confirm('Yakin ingin menghapus pengumuman ini?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>

</html>
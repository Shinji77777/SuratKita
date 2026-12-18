<?php
session_start();
// Kalau belum login, tendang ke halaman login
if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}
$db = new mysqli("localhost", "root", "", "daftar_surat");
if ($db->connect_error) {
    die("Koneksi database gagal: " . $db->connect_error);
}
// ID user yang sedang login
$userLogin = $_SESSION['id'];
// ======================================================
// PROFIL USER
// ======================================================
$stmtProfil = $db->prepare("SELECT name1, profile, email1 FROM login WHERE id = ?");
$stmtProfil->bind_param("i", $userLogin);
$stmtProfil->execute();
$profilRow = $stmtProfil->get_result()->fetch_assoc();
$stmtProfil->close();
$namaLogin = $profilRow['name1'] ?? ($_SESSION['username'] ?? 'User');
$inisialLogin = strtoupper(substr($namaLogin, 0, 2));
$avatarPath = (!empty($profilRow['profile']) && file_exists(__DIR__ . '/../' . $profilRow['profile'])) ? '../' . $profilRow['profile'] : null;
$emailLogin = !empty($profilRow['email1']) ? $profilRow['email1'] : '-';

require_once __DIR__ . '/../notifikasi_fungsi.php';
$jumlahNotifBaru = hitungNotifikasiBelumDibaca($db, $userLogin);

// ======================================================
// TAMBAH SURAT
// ======================================================
if (isset($_POST['tambah_surat'])) {
    $tanggal = $_POST['tanggal'] ?? '';
    $pengirim = $_POST['pengirim'] ?? '';
    $perihal = $_POST['perihal'] ?? '';
    $user_id = $userLogin;
    $jenis_id = $_POST['jenis_id'] ?? '';
    $status_id = $_POST['status_id'] ?? '';
    $kategori_id = $_POST['kategori_id'] ?? '';
    // UPLOAD FILE PDF
    $namaFile = null;
    if (
        isset($_FILES['file_surat']) &&
        $_FILES['file_surat']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $file = $_FILES['file_surat'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            die("File gagal diupload.");
        }
        $maxSize = 100 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            die("Ukuran file maksimal 100 MB.");
        }
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $ekstensiDiizinkan = ['pdf', 'jpg', 'jpeg', 'png'];
        if (!in_array($ekstensi, $ekstensiDiizinkan)) {
            die("File harus berformat PDF, JPG, JPEG, atau PNG.");
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $mimeDiizinkan = ['application/pdf', 'application/x-pdf', 'application/octet-stream', 'image/jpeg', 'image/pjpeg', 'image/png'];
        if (!in_array($mimeType, $mimeDiizinkan)) {
            die("File yang dipilih bukan PDF/JPG/PNG yang valid.");
        }
        $folderUpload = "../image/uploads/file_surat/";
        if (!is_dir($folderUpload)) {
            mkdir($folderUpload, 0777, true);
        }
        $namaFile = date('YmdHis') . "_" . uniqid() . "." . $ekstensi;
        $lokasiFile = $folderUpload . $namaFile;
        if (!move_uploaded_file($file['tmp_name'], $lokasiFile)) {
            die("Gagal menyimpan file.");
        }
    }
    // GENERATE NOMOR SURAT
    $tahunIni = date('Y');
    $stmtNomor = $db->prepare("
        SELECT `nomor surat1`
        FROM tampung
        WHERE `nomor surat1` LIKE ?
        ORDER BY id DESC
        LIMIT 1
    ");
    $likeTahun = "%/" . $tahunIni;
    $stmtNomor->bind_param("s", $likeTahun);
    $stmtNomor->execute();
    $resNomor = $stmtNomor->get_result();
    if ($rowNomor = $resNomor->fetch_assoc()) {
        $urutTerakhir = (int) explode('/', $rowNomor['nomor surat1'])[0];
        $urutBaru = $urutTerakhir + 1;
    } else {
        $urutBaru = 1;
    }
    $nomor = str_pad($urutBaru, 3, '0', STR_PAD_LEFT) . '/' . $tahunIni;
    // SIMPAN SURAT KE DATABASE
    $stmt = $db->prepare("
        INSERT INTO tampung
        (`nomor surat1`, tanggal1, pengirim1, perihal1, user_id, jenis_id, status_id, kategori_id, upload)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "ssssiiiss",
        $nomor,
        $tanggal,
        $pengirim,
        $perihal,
        $user_id,
        $jenis_id,
        $status_id,
        $kategori_id,
        $namaFile
    );
    if (!$stmt->execute()) {
        if ($namaFile && file_exists("../image/uploads/file_surat/" . $namaFile)) {
            unlink("../image/uploads/file_surat/" . $namaFile);
        }
        die("Gagal menyimpan surat: " . $stmt->error);
    }
    // NOTIFIKASI SURAT MASUK BARU
    $namaJenis = $db->query("SELECT jenis FROM surat_jenis WHERE id_jenis1 = " . (int) $jenis_id)->fetch_assoc()['jenis'] ?? '';
    if ($namaJenis === 'Masuk') {
        buatNotifikasi($db, $userLogin, 'Surat Masuk Baru', "Surat dari $pengirim perihal \"$perihal\" telah ditambahkan.", 'sidebar/surat masuk.php');
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
// ======================================================
// EDIT SURAT
// ======================================================
if (isset($_POST['edit_surat'])) {
    $id = $_POST['id'];
    $nomor = $_POST['nomor_surat'];
    $tanggal = $_POST['tanggal'];
    $pengirim = $_POST['pengirim'];
    $perihal = $_POST['perihal'];
    $jenis_id = $_POST['jenis_id'];
    $status_id = $_POST['status_id'];
    $kategori_id = $_POST['kategori_id'];

    // AMBIL STATUS LAMA
    $stmtStatusLama = $db->prepare("SELECT status_id FROM tampung WHERE id = ? AND user_id = ?");
    $stmtStatusLama->bind_param("ii", $id, $userLogin);
    $stmtStatusLama->execute();
    $statusLama = $stmtStatusLama->get_result()->fetch_assoc()['status_id'] ?? null;
    $stmtStatusLama->close();

    // GANTI BERKAS (OPSIONAL)
    $namaFileBaru = null;
    if (
        isset($_FILES['file_surat_edit']) &&
        $_FILES['file_surat_edit']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $fileEdit = $_FILES['file_surat_edit'];

        if ($fileEdit['error'] !== UPLOAD_ERR_OK) {
            die("File gagal diupload.");
        }

        $maxSize = 100 * 1024 * 1024;
        if ($fileEdit['size'] > $maxSize) {
            die("Ukuran file maksimal 100 MB.");
        }

        $ekstensiEdit = strtolower(pathinfo($fileEdit['name'], PATHINFO_EXTENSION));
        $ekstensiDiizinkan = ['pdf', 'jpg', 'jpeg', 'png'];
        if (!in_array($ekstensiEdit, $ekstensiDiizinkan)) {
            die("File harus berformat PDF, JPG, JPEG, atau PNG.");
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeTypeEdit = finfo_file($finfo, $fileEdit['tmp_name']);
        finfo_close($finfo);
        $mimeDiizinkan = ['application/pdf', 'application/x-pdf', 'application/octet-stream', 'image/jpeg', 'image/pjpeg', 'image/png'];
        if (!in_array($mimeTypeEdit, $mimeDiizinkan)) {
            die("File yang dipilih bukan PDF/JPG/PNG yang valid.");
        }

        $folderUpload = "../image/uploads/file_surat/";
        if (!is_dir($folderUpload)) {
            mkdir($folderUpload, 0777, true);
        }

        $namaFileBaru = date('YmdHis') . "_" . uniqid() . "." . $ekstensiEdit;
        $lokasiFileBaru = $folderUpload . $namaFileBaru;

        if (!move_uploaded_file($fileEdit['tmp_name'], $lokasiFileBaru)) {
            die("Gagal menyimpan file.");
        }
    }

    // Ambil nama file lama
    $namaFileLama = null;
    if ($namaFileBaru) {
        $stmtLama = $db->prepare("SELECT upload FROM tampung WHERE id = ? AND user_id = ?");
        $stmtLama->bind_param("ii", $id, $userLogin);
        $stmtLama->execute();
        $rowLama = $stmtLama->get_result()->fetch_assoc();
        $stmtLama->close();
        $namaFileLama = $rowLama['upload'] ?? null;
    }

    // UPDATE DATABASE
    if ($namaFileBaru) {
        $stmt = $db->prepare("
            UPDATE tampung
            SET `nomor surat1` = ?, tanggal1 = ?, pengirim1 = ?, perihal1 = ?,
                jenis_id = ?, status_id = ?, kategori_id = ?, upload = ?
            WHERE id = ? AND user_id = ?
        ");
        $stmt->bind_param(
            "ssssiiisii",
            $nomor,
            $tanggal,
            $pengirim,
            $perihal,
            $jenis_id,
            $status_id,
            $kategori_id,
            $namaFileBaru,
            $id,
            $userLogin
        );
    } else {
        $stmt = $db->prepare("
            UPDATE tampung
            SET `nomor surat1` = ?, tanggal1 = ?, pengirim1 = ?, perihal1 = ?,
                jenis_id = ?, status_id = ?, kategori_id = ?
            WHERE id = ? AND user_id = ?
        ");
        $stmt->bind_param(
            "ssssiiiii",
            $nomor,
            $tanggal,
            $pengirim,
            $perihal,
            $jenis_id,
            $status_id,
            $kategori_id,
            $id,
            $userLogin
        );
    }
    if (!$stmt->execute()) {
        if ($namaFileBaru && file_exists("../image/uploads/file_surat/" . $namaFileBaru)) {
            unlink("../image/uploads/file_surat/" . $namaFileBaru);
        }
        die("Gagal mengubah surat: " . $stmt->error);
    }

    if (
        $namaFileBaru &&
        $namaFileLama &&
        file_exists("../image/uploads/file_surat/" . $namaFileLama)
    ) {
        unlink("../image/uploads/file_surat/" . $namaFileLama);
    }

    // NOTIFIKASI PERUBAHAN STATUS
    if ($statusLama != $status_id) {
        $namaStatusBaru = $db->query("SELECT status1 FROM surat_status WHERE id_status1 = " . (int) $status_id)->fetch_assoc()['status1'] ?? '';
        buatNotifikasi($db, $userLogin, 'Status Surat Diperbarui', "Surat \"$perihal\" statusnya berubah menjadi \"$namaStatusBaru\".", 'sidebar/surat masuk.php');

        if (strtolower($namaStatusBaru) === 'selesai') {
            buatNotifikasi($db, $userLogin, 'Surat Selesai Diproses', "Surat \"$perihal\" telah selesai diproses.", 'sidebar/surat masuk.php');
        }
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
// ======================================================
// HAPUS SURAT -> PINDAH KE TEMPAT SAMPAH (soft delete)
// Data & file TIDAK dihapus. Hanya diberi tanda deleted_at.
// Hapus permanen dilakukan dari halaman sampah.php.
// ======================================================
if (isset($_POST['hapus_surat'])) {
    $id = (int) $_POST['id'];

    $stmt = $db->prepare("
        UPDATE tampung
        SET deleted_at = NOW()
        WHERE id = ? AND user_id = ? AND deleted_at IS NULL
    ");
    $stmt->bind_param("ii", $id, $userLogin);
    if (!$stmt->execute()) {
        die("Gagal memindahkan surat ke Tempat Sampah: " . $stmt->error);
    }
    $stmt->close();

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
// ======================================================
// SEARCH SURAT
// ======================================================
$keyword = $_GET['keyword'] ?? '';
if ($keyword != '') {
    $keywordLike = "%" . $keyword . "%";
    $stmt = $db->prepare("
        SELECT tampung.*, surat_jenis.jenis, surat_status.status1
        FROM tampung
        LEFT JOIN surat_jenis ON tampung.jenis_id = surat_jenis.id_jenis1
        LEFT JOIN surat_status ON tampung.status_id = surat_status.id_status1
        WHERE tampung.user_id = ?
        AND tampung.deleted_at IS NULL
        AND (`nomor surat1` LIKE ? OR pengirim1 LIKE ? OR perihal1 LIKE ?)
        ORDER BY tampung.id DESC
    ");
    $stmt->bind_param("isss", $userLogin, $keywordLike, $keywordLike, $keywordLike);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $stmt = $db->prepare("
        SELECT tampung.*, surat_jenis.jenis, surat_status.status1
        FROM tampung
        LEFT JOIN surat_jenis ON tampung.jenis_id = surat_jenis.id_jenis1
        LEFT JOIN surat_status ON tampung.status_id = surat_status.id_status1
        WHERE tampung.user_id = ?
        AND tampung.deleted_at IS NULL
        ORDER BY tampung.id DESC
    ");
    $stmt->bind_param("i", $userLogin);
    $stmt->execute();
    $result = $stmt->get_result();
}
// ======================================================
// DROPDOWN
// ======================================================
$daftarJenis = $db->query("SELECT id_jenis1, jenis FROM surat_jenis ORDER BY id_jenis1")->fetch_all(MYSQLI_ASSOC);
$daftarStatus = $db->query("SELECT id_status1, status1 FROM surat_status ORDER BY id_status1")->fetch_all(MYSQLI_ASSOC);
$daftarKategori = $db->query("SELECT id_kategori1, kategori FROM surat_kategori ORDER BY id_kategori1")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Izin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Ubuntu:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../table/css/style.css">
    <link rel="stylesheet" href="../table/css/upload.css">
    <link href="https://cdn.datatables.net/v/dt/dt-3.0.1/e-3.0.0/datatables.min.css" rel="stylesheet">
</head>

<body>
    <div class="app" id="app">
        <div class="overlay" id="overlay"></div>

        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <img src="../image/kominfo (2).png" alt="Logo Surat Izin" class="logo">
                <div class="name">DISKOMINFO<small>Surat Izin</small></div>
            </div>
            <div class="sidebar-section">Menu Utama</div>
            <nav class="sidebar-nav">
                <a href="../Surat.php" class="nav-item"><i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span></a>
                <a href="#" class="nav-item active"><i class="bi bi-envelope-arrow-down"></i><span>Surat Masuk</span></a>
                <a href="surat keluar.php" class="nav-item"><i class="bi bi-envelope-arrow-up"></i><span>Surat Keluar</span></a>
                <a href="category.php" class="nav-item"><i class="bi bi-tags"></i><span>Kategori</span></a>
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

        <!-- MAIN -->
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
                                <i class="bi bi-person"></i> Profile
                            </a>
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="../logout.php" class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-right"></i> Log Out
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CONTENT -->
            <div class="container-fluid px-3 px-md-5 py-4">
                <div class="text-center mb-5">
                    <h1 class="fw-bold">Surat Masuk</h1>
                    <p class="subtitle">Selamat datang di tempat pengelolaan surat</p>
                </div>
                <!-- TOMBOL TAMBAH -->
                <button type="button" class="btn btn-success" data-bs-toggle="modal"
                    data-bs-target="#tambahModal" id="btnTambahSurat" style="display:none;">
                    <i class="bi bi-plus-lg"></i> Tambah Surat
                </button>
                <!-- EXPORT -->
                <button type="button" class="btn btn-outline-success" id="btnExportExcel" style="display:none;">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel
                </button>
                <!-- TABLE -->
                <div class="table-responsive">
                    <table id="myTable" class="tabel-kategori tabel-lebar">
                        <thead>
                            <tr>
                                <th>Nomor Surat</th>
                                <th>Tanggal</th>
                                <th>Pengirim/Tujuan</th>
                                <th>Perihal</th>
                                <th>Jenis</th>
                                <th>Status</th>
                                <th>File</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['nomor surat1']) ?></td>
                                        <td><?= htmlspecialchars($row['tanggal1']) ?></td>
                                        <td><?= htmlspecialchars($row['pengirim1']) ?></td>
                                        <td><?= htmlspecialchars($row['perihal1']) ?></td>
                                        <td><?= htmlspecialchars($row['jenis']) ?></td>
                                        <td><?= htmlspecialchars($row['status1']) ?></td>
                                        <td>
                                            <?php if (!empty($row['upload'])): ?>
                                                <?php
                                                $extFile = strtolower(pathinfo($row['upload'], PATHINFO_EXTENSION));
                                                $urlFile = "../image/uploads/file_surat/" . htmlspecialchars($row['upload']);
                                                $isGambar = in_array($extFile, ['jpg', 'jpeg', 'png']);
                                                ?>
                                                <a href="<?= $urlFile ?>" target="_blank" class="file-cell-link" title="<?= htmlspecialchars($row['upload']) ?>">
                                                    <i class="bi <?= $isGambar ? 'bi-file-earmark-image-fill' : 'bi-file-earmark-pdf-fill' ?> file-cell-icon"></i>
                                                    <span class="file-cell-name"><?= htmlspecialchars($row['upload']) ?></span>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1 flex-nowrap">
                                                <!-- EDIT -->
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary btn-edit"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal"
                                                    data-id="<?= $row['id'] ?>"
                                                    data-nomor="<?= htmlspecialchars($row['nomor surat1']) ?>"
                                                    data-tanggal="<?= htmlspecialchars($row['tanggal1']) ?>"
                                                    data-pengirim="<?= htmlspecialchars($row['pengirim1']) ?>"
                                                    data-perihal="<?= htmlspecialchars($row['perihal1']) ?>"
                                                    data-jenis="<?= $row['jenis_id'] ?>"
                                                    data-status="<?= $row['status_id'] ?>"
                                                    data-kategori="<?= $row['kategori_id'] ?>"
                                                    data-upload="<?= htmlspecialchars($row['upload'] ?? '') ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <!-- HAPUS (pindah ke Tempat Sampah) -->
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-danger btn-hapus"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#hapusModal"
                                                    data-id="<?= $row['id'] ?>"
                                                    title="Pindahkan ke Tempat Sampah">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- FOOTER -->
            <footer class="bg-dark text-white py-3 px-4 w-100">
                <div class="d-flex justify-content-between align-items-center w-100">
                    <span>&copy;2026 Surat Kita</span>
                    <span>Created By Yaps Team</span>
                </div>
            </footer>
        </div>
    </div>

    <!-- MODAL TAMBAH SURAT -->
    <div class="modal fade" id="tambahModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Surat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pengirim</label>
                            <input type="text" name="pengirim" class="form-control" placeholder="Nama pengirim" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Perihal</label>
                            <input type="text" name="perihal" class="form-control" placeholder="Perihal surat" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis Surat</label>
                            <select name="jenis_id" class="form-select" required>
                                <option value="" selected disabled hidden>Pilih jenis surat</option>
                                <?php foreach ($daftarJenis as $j): ?>
                                    <option value="<?= $j['id_jenis1']; ?>"><?= htmlspecialchars($j['jenis']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status_id" class="form-select" required>
                                <option value="" selected disabled hidden>Pilih status</option>
                                <?php foreach ($daftarStatus as $s): ?>
                                    <option value="<?= $s['id_status1']; ?>"><?= htmlspecialchars($s['status1']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="kategori_id" class="form-select" required>
                                <option value="" selected disabled hidden>Pilih kategori</option>
                                <?php foreach ($daftarKategori as $k): ?>
                                    <option value="<?= $k['id_kategori1']; ?>"><?= htmlspecialchars($k['kategori']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <!-- UPLOAD BERKAS -->
                        <div class="mb-3 upload-wrapper">
                            <label class="form-label upload-label">Uploud File</label>
                            <div class="upload-description">Upload maksimum 1 file 100 MB per file.</div>
                            <input
                                type="file"
                                name="file_surat"
                                id="fileSurat"
                                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                hidden>
                            <label for="fileSurat" class="btn-upload-file">
                                <i class="bi bi-upload"></i>
                                <span>Tambahkan file</span>
                            </label>
                            <div id="fileInfo" class="file-info" style="display:none;">
                                <div class="file-info-inner">
                                    <div class="file-icon"><i class="bi bi-file-earmark-pdf-fill"></i></div>
                                    <div class="file-detail">
                                        <div id="fileName" class="file-name"></div>
                                        <div id="fileSize" class="file-size"></div>
                                    </div>
                                    <button type="button" id="hapusFile" class="btn-hapus-file" title="Hapus file">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_surat" class="btn btn-success">
                            <i class="bi bi-plus-circle"></i> Tambah Surat
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Surat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="editId">
                        <div class="mb-3">
                            <label class="form-label">Nomor Surat</label>
                            <input type="text" name="nomor_surat" id="editNomor" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="tanggal" id="editTanggal" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pengirim</label>
                            <input type="text" name="pengirim" id="editPengirim" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Perihal</label>
                            <input type="text" name="perihal" id="editPerihal" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis Surat</label>
                            <select name="jenis_id" id="editJenis" class="form-select" required>
                                <?php foreach ($daftarJenis as $j): ?>
                                    <option value="<?= $j['id_jenis1']; ?>"><?= htmlspecialchars($j['jenis']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status_id" id="editStatus" class="form-select" required>
                                <?php foreach ($daftarStatus as $s): ?>
                                    <option value="<?= $s['id_status1']; ?>"><?= htmlspecialchars($s['status1']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="kategori_id" id="editKategori" class="form-select" required>
                                <?php foreach ($daftarKategori as $k): ?>
                                    <option value="<?= $k['id_kategori1']; ?>"><?= htmlspecialchars($k['kategori']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Berkas Surat (PDF/JPG/PNG)</label>
                            <div id="editFileLama" class="small text-muted mb-2"></div>
                            <input type="file" name="file_surat_edit" id="editFile" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <div class="form-text">Kosongkan kalau tidak mau ganti berkas yang sudah ada.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit_surat" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL HAPUS (pindah ke Tempat Sampah) -->
    <div class="modal fade" id="hapusModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Pindahkan ke Tempat Sampah</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="hapusId">
                    <p class="mb-0">
                        Pindahkan surat ini ke Tempat Sampah?
                        Surat tidak dihapus permanen dan masih bisa dipulihkan dari menu Sampah.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="hapus_surat" class="btn btn-danger">Ya, Pindahkan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.querySelectorAll('.btn-edit').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var namaFileLama = this.dataset.upload || '';
                var infoBox = document.getElementById('editFileLama');
                var inputFile = document.getElementById('editFile');

                inputFile.value = '';

                if (namaFileLama) {
                    infoBox.innerHTML = 'Berkas saat ini: <strong>' + namaFileLama + '</strong>';
                } else {
                    infoBox.innerHTML = 'Belum ada berkas terupload.';
                }
            });
        });
    </script>

    <!-- JAVASCRIPT LIBRARY -->
    <script src="jquery/jquery-4.0.0.min.js"></script>
    <script src="https://cdn.datatables.net/v/dt/dt-3.0.1/e-3.0.0/datatables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script src="../table/js/script.js"></script>
    <script src="../table/js/surat-masuk.js"></script>
    <script src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
</body>

</html>
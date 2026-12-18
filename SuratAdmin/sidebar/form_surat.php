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

$resJenis = $db->query("SELECT id_jenis1 FROM surat_jenis WHERE jenis = 'Keluar' LIMIT 1");
$jenisKeluarId = $resJenis && $resJenis->num_rows > 0 ? $resJenis->fetch_assoc()['id_jenis1'] : null;

// ===== Generate nomor surat otomatis: 001/SK/VIII/2026 =====
function romawiBulan($bulanAngka) {
    $romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    return $romawi[(int) $bulanAngka] ?? '';
}

function ambilNomorSuratBaru($db, $jenisKeluarId, $tanggalAcuan) {
    $bagian = explode('-', $tanggalAcuan);
    $tahun = $bagian[0] ?? date('Y');
    $bulan = $bagian[1] ?? date('m');

    $stmt = $db->prepare("SELECT COUNT(*) AS total FROM tampung WHERE jenis_id = ? AND YEAR(tanggal1) = ? AND MONTH(tanggal1) = ?");
    $stmt->bind_param("iii", $jenisKeluarId, $tahun, $bulan);
    $stmt->execute();
    $total = (int) $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    $urutan = str_pad($total + 1, 3, '0', STR_PAD_LEFT);
    return "{$urutan}/SK/" . romawiBulan($bulan) . "/{$tahun}";
}

// ===== Deteksi mode: Tambah (tanpa id) atau Edit (?id=...) =====
$idEdit = isset($_GET['id']) ? (int) $_GET['id'] : null;
$modeEdit = $idEdit !== null;

$dataSurat = [
    'id'          => '',
    'nomor'       => '',
    'tanggal1'    => date('Y-m-d'),
    'tujuan'      => '',
    'perihal1'    => '',
    'isi_surat'   => '',
    'status_id'   => '',
    'kategori_id' => '',
];

if ($modeEdit) {
    $stmt = $db->prepare("SELECT id, `nomor surat1` AS nomor, tanggal1, pengirim1 AS tujuan, perihal1, isi_surat, status_id, kategori_id
                           FROM tampung WHERE id = ? AND user_id = ? AND jenis_id = ?");
    $stmt->bind_param("iii", $idEdit, $userLogin, $jenisKeluarId);
    $stmt->execute();
    $hasil = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$hasil) {
        // Surat tidak ditemukan / bukan milik user ini -> balik ke daftar
        header("Location: surat%20keluar.php");
        exit;
    }

    $dataSurat = $hasil;
} else {
    $dataSurat['nomor'] = ambilNomorSuratBaru($db, $jenisKeluarId, $dataSurat['tanggal1']);
}

// ===== Proses Simpan (Tambah / Edit) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tujuan     = trim($_POST['tujuan']);
    $perihal    = trim($_POST['perihal']);
    $isiSurat   = trim($_POST['isi_surat']);
    $tanggal    = $_POST['tanggal'];
    $statusId   = (int) $_POST['status_id'];
    $kategoriId = (int) $_POST['kategori_id'];

    if (isset($_POST['id']) && $_POST['id'] !== '') {
        // ===== Mode Edit =====
        $id    = (int) $_POST['id'];
        $nomor = trim($_POST['nomor']);

        $stmt = $db->prepare("UPDATE tampung SET `nomor surat1` = ?, tanggal1 = ?, pengirim1 = ?, perihal1 = ?, isi_surat = ?, status_id = ?, kategori_id = ? WHERE id = ? AND user_id = ? AND jenis_id = ?");
        $stmt->bind_param("sssssiiiii", $nomor, $tanggal, $tujuan, $perihal, $isiSurat, $statusId, $kategoriId, $id, $userLogin, $jenisKeluarId);
        $stmt->execute();
        $stmt->close();
    } else {
        // ===== Mode Tambah =====
        // Nomor surat SELALU digenerate ulang di server (bukan dari input user)
        $nomor = ambilNomorSuratBaru($db, $jenisKeluarId, $tanggal);

        $stmt = $db->prepare("INSERT INTO tampung (`nomor surat1`, tanggal1, pengirim1, perihal1, isi_surat, user_id, jenis_id, status_id, kategori_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssiiii", $nomor, $tanggal, $tujuan, $perihal, $isiSurat, $userLogin, $jenisKeluarId, $statusId, $kategoriId);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: surat%20keluar.php");
    exit;
}

// ===== Daftar kategori & status buat dropdown =====
$daftarStatus = $db->query("SELECT id_status1, status1 FROM surat_status ORDER BY id_status1")->fetch_all(MYSQLI_ASSOC);
$daftarKategori = $db->query("SELECT id_kategori1, kategori FROM surat_kategori ORDER BY id_kategori1")->fetch_all(MYSQLI_ASSOC);

// ===== Profil sidebar =====
$stmtProfil = $db->prepare("SELECT name1, profile FROM login WHERE id = ?");
$stmtProfil->bind_param("i", $userLogin);
$stmtProfil->execute();
$profilRow = $stmtProfil->get_result()->fetch_assoc();
$stmtProfil->close();

$namaLogin    = $profilRow['name1'] ?? ($_SESSION['username'] ?? 'User');
$inisialLogin = strtoupper(substr($namaLogin, 0, 2));
$avatarPath   = !empty($profilRow['profile']) ? '../' . $profilRow['profile'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $modeEdit ? 'Edit Surat' : 'Tambah Surat' ?> | Surat Izin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Ubuntu:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../table/css/style.css">
    <link rel="stylesheet" href="../table/css/form_surat.css">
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
                <a href="surat masuk.php" class="nav-item"><i class="bi bi-envelope-arrow-down"></i><span>Surat Masuk</span></a>
                <a href="surat keluar.php" class="nav-item active"><i class="bi bi-envelope-arrow-up"></i><span>Surat Keluar</span></a>
                <a href="category.php" class="nav-item"><i class="bi bi-tags"></i><span>Kategori</span></a>
                <a href="pengumuman.php" class="nav-item"><i class="bi bi-megaphone-fill"></i><span>Pengumuman</span></a>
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
                <div class="who"><?= htmlspecialchars($namaLogin) ?><small>staff@instansi.go.id</small></div>
            </div>
        </aside>

        <div class="main">
            <div class="topbar">
                <button class="icon-btn" id="toggleDesktop" title="Ciutkan sidebar"><i class="bi bi-layout-sidebar"></i></button>
                <button class="icon-btn" id="toggleMobile" title="Buka menu" style="display:none;"><i class="bi bi-list"></i></button>
                <div class="topbar-right">
                    <button class="icon-btn bell"><i class="bi bi-bell"></i><span class="dot"></span></button>
                </div>
            </div>

            <div class="container-fluid px-3 px-md-5 py-4">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                    <div>
                        <h1 class="fw-bold mb-1"><?= $modeEdit ? 'Edit Surat' : 'Tambah Surat' ?></h1>
                        <p class="subtitle mb-0">Lengkapi data surat keluar di bawah ini</p>
                    </div>
                    <a href="surat%20keluar.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>
                </div>

                <form method="POST" class="form-surat-card">
                    <?php if ($modeEdit): ?>
                        <input type="hidden" name="id" value="<?= $dataSurat['id'] ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nomor Surat</label>
                            <?php if ($modeEdit): ?>
                                <input type="text" name="nomor" class="form-control" value="<?= htmlspecialchars($dataSurat['nomor']) ?>" required>
                            <?php else: ?>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($dataSurat['nomor']) ?>" disabled>
                                <small class="text-muted">Dibuat otomatis sesuai tanggal & urutan bulan berjalan.</small>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($dataSurat['tanggal1']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tujuan</label>
                            <input type="text" name="tujuan" class="form-control" placeholder="Nama instansi/pihak tujuan" value="<?= htmlspecialchars($dataSurat['tujuan']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Perihal</label>
                            <input type="text" name="perihal" class="form-control" placeholder="Perihal surat" value="<?= htmlspecialchars($dataSurat['perihal1']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Kategori</label>
                            <select name="kategori_id" class="form-select" required>
                                <option value="" disabled <?= $dataSurat['kategori_id'] === '' ? 'selected' : '' ?> hidden>Pilih kategori</option>
                                <?php foreach ($daftarKategori as $k): ?>
                                    <option value="<?= $k['id_kategori1'] ?>" <?= (string) $dataSurat['kategori_id'] === (string) $k['id_kategori1'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['kategori']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status_id" class="form-select" required>
                                <option value="" disabled <?= $dataSurat['status_id'] === '' ? 'selected' : '' ?> hidden>Pilih status</option>
                                <?php foreach ($daftarStatus as $s): ?>
                                    <option value="<?= $s['id_status1'] ?>" <?= (string) $dataSurat['status_id'] === (string) $s['id_status1'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['status1']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Isi Surat</label>
                            <textarea name="isi_surat" class="form-control isi-surat-textarea" rows="16" placeholder="Tulis isi lengkap surat di sini. Ini yang akan tampil di dokumen PDF." required><?= htmlspecialchars($dataSurat['isi_surat']) ?></textarea>
                        </div>
                    </div>

                    <div class="form-surat-footer">
                        <a href="surat%20keluar.php" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle"></i>
                            <?= $modeEdit ? 'Simpan Perubahan' : 'Tambah Surat' ?>
                        </button>
                    </div>
                </form>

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
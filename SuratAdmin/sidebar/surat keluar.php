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

// Ambil id_jenis1 untuk 'Keluar' secara dinamis (bukan hardcode angka), biar aman kalau datanya berubah
$jenisKeluarId = null;
$resJenis = $db->query("SELECT id_jenis1 FROM surat_jenis WHERE jenis = 'Keluar' LIMIT 1");
if ($resJenis && $resJenis->num_rows > 0) {
    $jenisKeluarId = $resJenis->fetch_assoc()['id_jenis1'];
}

// ===== Generate nomor surat otomatis: 001/SK/VIII/2026 =====
// Urutannya reset tiap bulan, dihitung dari surat keluar yang tanggalnya di bulan & tahun yang sama.
function romawiBulan($bulanAngka)
{
    $romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    return $romawi[(int) $bulanAngka] ?? '';
}

function ambilNomorSuratBaru($db, $jenisKeluarId, $tanggalAcuan)
{
    $bagian = explode('-', $tanggalAcuan); // Y-m-d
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

// ===== Proses Hapus Surat -> PINDAH KE TEMPAT SAMPAH (soft delete) =====
// Data tidak dihapus, hanya diberi tanda deleted_at.
// Hapus permanen dilakukan dari halaman sampah.php.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_surat'])) {

    $id = (int) $_POST['id'];

    $stmt = $db->prepare("UPDATE tampung SET deleted_at = NOW() WHERE id = ? AND user_id = ? AND jenis_id = ? AND deleted_at IS NULL");
    $stmt->bind_param("iii", $id, $userLogin, $jenisKeluarId);
    $stmt->execute();
    $stmt->close();

    header("Location: surat%20keluar.php");
    exit;
}

// ===== Pencarian =====
$kataKunci = isset($_GET['search']) ? trim($_GET['search']) : '';

// ===== Ambil daftar surat keluar milik user yang login =====
$sql = "
    SELECT tampung.id, `nomor surat1` AS nomor, tanggal1, pengirim1 AS tujuan, perihal1, isi_surat,
           surat_status.id_status1, surat_status.status1,
           surat_kategori.id_kategori1, surat_kategori.kategori
    FROM tampung
    JOIN surat_status ON tampung.status_id = surat_status.id_status1
    LEFT JOIN surat_kategori ON tampung.kategori_id = surat_kategori.id_kategori1
    WHERE tampung.user_id = ? AND tampung.jenis_id = ? AND tampung.deleted_at IS NULL
";
$params = [$userLogin, $jenisKeluarId];
$types  = "ii";

if ($kataKunci !== '') {
    $sql .= " AND (`nomor surat1` LIKE ? OR pengirim1 LIKE ? OR perihal1 LIKE ?)";
    $like = "%$kataKunci%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

$sql .= " ORDER BY tanggal1 DESC, tampung.id DESC";

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$daftarSurat = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$namaBulanID = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];

function formatTanggalIndo($tanggalDb, $namaBulanID)
{
    $bagian = explode('-', $tanggalDb);
    if (count($bagian) !== 3) return $tanggalDb;
    $bln = $namaBulanID[$bagian[1]] ?? $bagian[1];
    return $bagian[2] . ' ' . $bln . ' ' . $bagian[0];
}

function warnaBadgeStatus($status1)
{
    switch (strtolower($status1)) {
        case 'diproses':
            return 'bg-info-subtle text-info-emphasis';
        case 'ditolak':
            return 'bg-danger-subtle text-danger-emphasis';
        case 'disetujui':
            return 'bg-primary-subtle text-primary-emphasis';
        case 'selesai':
            return 'bg-success-subtle text-success-emphasis';
        default:
            return 'bg-secondary-subtle text-secondary-emphasis';
    }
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
    <link href="https://cdn.datatables.net/v/dt/dt-3.0.1/e-3.0.0/datatables.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../table/css/datatables.min.css">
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
                <a href="#" class="nav-item active"><i class="bi bi-envelope-arrow-up"></i><span>Surat
                        Keluar</span></a>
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
                    <h1 class="fw-bold">Surat Keluar</h1>
                    <p class="subtitle">
                        Selamat datang di tempat pengelolaan surat
                    </p>
                </div>

                <a href="form_surat.php" class="btn btn-success" id="btnTambahSurat" style="display:none;">
                    <i class="bi bi-plus-lg"></i> Tambah Surat
                </a>
                <button type="button" class="btn btn-outline-success" id="btnExportExcel" style="display:none;">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel
                </button>

                <div class="table-responsive">
                    <table id="myTable" class="tabel-kategori tabel-lebar">
                        <thead>
                            <tr>
                                <th>Nomor Surat</th>
                                <th>Tanggal</th>
                                <th>Tujuan</th>
                                <th>Perihal</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($daftarSurat) > 0): ?>
                                <?php foreach ($daftarSurat as $row): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['nomor']) ?></td>
                                        <td><?= formatTanggalIndo($row['tanggal1'], $namaBulanID) ?></td>
                                        <td><?= htmlspecialchars($row['tujuan']) ?></td>
                                        <td><?= htmlspecialchars($row['perihal1']) ?></td>
                                        <td><?= htmlspecialchars($row['kategori'] ?? '-') ?></td>
                                        <td>
                                            <span class="badge <?= warnaBadgeStatus($row['status1']) ?>">
                                                <?= htmlspecialchars($row['status1']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1 flex-nowrap">
                                                <?php if (strtolower($row['status1']) === 'disetujui'): ?>
                                                    <a href="cetak_surat.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                                                        <i class="bi bi-printer"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-sm btn-outline-dark" disabled
                                                        title="Surat hanya bisa dicetak setelah status Disetujui">
                                                        <i class="bi bi-printer"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <a href="form_surat.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-outline-danger btn-hapus"
                                                    data-bs-toggle="modal" data-bs-target="#hapusModal"
                                                    data-id="<?= $row['id'] ?>"
                                                    title="Pindahkan ke Tempat Sampah">
                                                    <i class="bi bi-trash"></i>
                                                </button>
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
                    <p class="mb-0">Pindahkan surat ini ke Tempat Sampah? Surat tidak dihapus permanen dan masih bisa dipulihkan dari menu Sampah.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="hapus_surat" class="btn btn-danger">Ya, Pindahkan</button>
                </div>
            </form>
        </div>
    </div>

    <script type="text/javascript" src="jquery/jquery-4.0.0.min.js"></script>
    <script src="https://cdn.datatables.net/v/dt/dt-3.0.1/e-3.0.0/datatables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script>
        const table = new DataTable('#myTable', {
            layout: {
                topStart: 'pageLength',
                topEnd: 'search'
            },
            columnControl: ['order', ['orderAsc', 'orderDesc', 'search']],
            language: {
                emptyTable: 'Belum ada data surat.'
            }
        });

        // Pindahkan tombol "Tambah Surat" & "Export Excel" ke sebelah kiri kontrol "entries per page".
        // Dicari lewat <select name="myTable_length"> karena nama atribut ini konsisten
        // di semua versi DataTables, walau nama class pembungkusnya beda-beda per versi.
        const lengthSelect = document.querySelector('select[name="myTable_length"]');
        const lengthControl = lengthSelect ? lengthSelect.closest('div') : null;
        const btnTambah = document.getElementById('btnTambahSurat');
        const btnExport = document.getElementById('btnExportExcel');
        if (lengthControl && btnTambah) {
            lengthControl.style.display = 'flex';
            lengthControl.style.alignItems = 'center';
            lengthControl.style.gap = '12px';
            lengthControl.insertBefore(btnTambah, lengthControl.firstChild);
            btnTambah.style.display = 'inline-flex';
            btnTambah.style.alignItems = 'center';
            btnTambah.style.gap = '6px';

            if (btnExport) {
                // Taruh persis di sebelah kanan tombol Tambah Surat
                btnTambah.insertAdjacentElement('afterend', btnExport);
                btnExport.style.display = 'inline-flex';
                btnExport.style.alignItems = 'center';
                btnExport.style.gap = '6px';
            }
        } else {
            // Fallback kalau strukturnya beda: tetap tampilkan tombolnya di posisi asal
            // biar tombolnya tidak hilang sama sekali.
            if (btnTambah) btnTambah.style.display = 'inline-flex';
            if (btnExport) btnExport.style.display = 'inline-flex';
        }

        // ===== Export Excel =====
        // Ambil data langsung dari tabel yang lagi ditampilkan (menghormati hasil search di DataTables),
        // lalu diubah jadi file .xlsx pakai library SheetJS (xlsx.full.min.js) yang sudah di-load di atas.
        if (btnExport) {
            btnExport.addEventListener('click', function() {
                // table.rows({ search: 'applied' }) -> hanya ambil baris yang lolos filter/search saat ini
                const header = ['Nomor Surat', 'Tanggal', 'Tujuan', 'Perihal', 'Kategori', 'Status'];
                const data = [header];

                table.rows({
                    search: 'applied'
                }).every(function() {
                    const rowNode = this.node();
                    const cells = rowNode.querySelectorAll('td');
                    // Kalau tabel lagi kosong (baris "Belum ada data surat"), skip
                    if (cells.length < 7) return;

                    data.push([
                        cells[0].innerText.trim(),
                        cells[1].innerText.trim(),
                        cells[2].innerText.trim(),
                        cells[3].innerText.trim(),
                        cells[4].innerText.trim(),
                        cells[5].innerText.trim()
                    ]);
                });

                if (data.length === 1) {
                    alert('Tidak ada data surat untuk di-export.');
                    return;
                }

                const worksheet = XLSX.utils.aoa_to_sheet(data);
                worksheet['!cols'] = [{
                        wch: 16
                    }, // Nomor Surat
                    {
                        wch: 14
                    }, // Tanggal
                    {
                        wch: 25
                    }, // Tujuan
                    {
                        wch: 30
                    }, // Perihal
                    {
                        wch: 16
                    }, // Kategori
                    {
                        wch: 14
                    } // Status
                ];

                const workbook = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(workbook, worksheet, 'Surat Keluar');

                const namaFile = 'Surat_Keluar_' + new Date().toISOString().slice(0, 10) + '.xlsx';
                XLSX.writeFile(workbook, namaFile);
            });
        }
    </script>

    <script src='https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js'></script>
    <script src='https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js'></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script src="../table/js/script.js"></script>
    <script>
        // Isi id surat yang mau dihapus ke modal konfirmasi
        document.querySelectorAll('.btn-hapus').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('hapusId').value = this.dataset.id;
            });
        });
    </script>
</body>

</html>
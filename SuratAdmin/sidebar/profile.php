<?php
session_start();
include "../service/database.php";

// Pastikan user sudah login
if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

$id = $_SESSION['id'];

require_once __DIR__ . '/../notifikasi_fungsi.php';
$jumlahNotifBaru = hitungNotifikasiBelumDibaca($db, $id);

$stmt = $db->prepare("SELECT id, name1, username, email1, telepon, bio, profile, banner, banner_position, date1 FROM login WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// Siapkan nilai tampilan, kasih fallback kalau kolom masih kosong
$nama     = $user['name1'] ?? 'User';
$username = $user['username'] ?: 'user';
$email    = $user['email1'] ?: '-';
$telepon  = $user['telepon'] ?: '-';
$bio      = $user['bio'] ?: 'Belum ada bio.';
// foto dipakai hanya kalau filenya beneran ada, kalau nggak tampil inisial
$avatar_path = (!empty($user['profile']) && file_exists(__DIR__ . '/../' . $user['profile'])) ? '../' . $user['profile'] : null;
$banner_path = !empty($user['banner']) ? '../' . $user['banner'] : null;
$banner_position = isset($user['banner_position']) && $user['banner_position'] !== null ? (int) $user['banner_position'] : 50;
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

$joined = '-';
if (!empty($user['date1']) && $user['date1'] !== '0000-00-00') {
    $bagianTanggal = explode('-', $user['date1']); // format DB: YYYY-MM-DD
    if (count($bagianTanggal) === 3) {
        $tgl = (int) $bagianTanggal[2];
        $bln = $namaBulanID[$bagianTanggal[1]] ?? $bagianTanggal[1];
        $thn = $bagianTanggal[0];
        $joined = "{$tgl} {$bln} {$thn}";
    }
}

// Inisial buat avatar fallback (2 huruf pertama nama)
$words = preg_split('/\s+/', trim($nama));
$initial = strtoupper(substr($words[0] ?? 'U', 0, 1) . substr($words[1] ?? '', 0, 1));
if (strlen($initial) < 2) {
    $initial = strtoupper(substr($nama, 0, 2));
}

$flash_error = $_SESSION['profile_error'] ?? '';
unset($_SESSION['profile_error']);

// Hitung total surat masuk & keluar milik user yang login, dari database
$stmt = $db->prepare("
    SELECT COUNT(*) AS total
    FROM tampung
    JOIN surat_jenis ON tampung.jenis_id = surat_jenis.id_jenis1
    WHERE tampung.user_id = ? AND tampung.deleted_at IS NULL AND surat_jenis.jenis = 'Masuk'
");
$stmt->bind_param("i", $id);
$stmt->execute();
$totalMasuk = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $db->prepare("
    SELECT COUNT(*) AS total
    FROM tampung
    JOIN surat_jenis ON tampung.jenis_id = surat_jenis.id_jenis1
    WHERE tampung.user_id = ? AND tampung.deleted_at IS NULL AND surat_jenis.jenis = 'Keluar'
");
$stmt->bind_param("i", $id);
$stmt->execute();
$totalKeluar = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// =====================================================================
// AKTIVITAS LOGIN (7 HARI TERAKHIR) — untuk grafik di bagian bawah profile
// Butuh tabel aktivitas_login (lihat catatan SQL di bawah/di chat).
// =====================================================================
$stmt = $db->prepare("
    SELECT DATE(waktu_login) AS tanggal,
           SUM(COALESCE(durasi_menit, TIMESTAMPDIFF(MINUTE, waktu_login, NOW()))) AS total_menit
    FROM aktivitas_login
    WHERE user_id = ? AND waktu_login >= (CURDATE() - INTERVAL 6 DAY)
    GROUP BY DATE(waktu_login)
");
$stmt->bind_param("i", $id);
$stmt->execute();
$resAktivitas = $stmt->get_result();
$aktivitasHarian = [];
while ($row = $resAktivitas->fetch_assoc()) {
    $aktivitasHarian[$row['tanggal']] = (int) $row['total_menit'];
}
$stmt->close();

$labelHari = [];
$dataMenit = [];
for ($i = 6; $i >= 0; $i--) {
    $tglLoop = date('Y-m-d', strtotime("-$i day"));
    $labelHari[] = date('d M', strtotime($tglLoop));
    $dataMenit[] = $aktivitasHarian[$tglLoop] ?? 0;
}

// Ambil histori sesi login terbaru (buat daftar detail di bawah grafik)
$stmt = $db->prepare("
    SELECT waktu_login, waktu_logout,
           COALESCE(durasi_menit, TIMESTAMPDIFF(MINUTE, waktu_login, NOW())) AS durasi_menit
    FROM aktivitas_login
    WHERE user_id = ? AND sembunyi = 0
    ORDER BY waktu_login DESC
    LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$resHistori = $stmt->get_result();
$historiLogin = [];
while ($row = $resHistori->fetch_assoc()) {
    $historiLogin[] = $row;
}
$stmt->close();

function formatDurasi($menit)
{
    $menit = (int) $menit;
    $jam = intdiv($menit, 60);
    $sisaMenit = $menit % 60;
    if ($jam > 0) {
        return "{$jam}j {$sisaMenit}m";
    }
    return "{$sisaMenit}m";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Surat Izin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Ubuntu:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="profile.css">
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
                <a href="sampah.php" class="nav-item"><i class="bi bi-trash3"></i><span>Sampah</span></a>
            </nav>

            <div class="sidebar-section">Lainnya</div>
            <nav class="sidebar-nav">
                <a href="#" class="nav-item active"><i class="bi bi-person"></i><span>Profile</span></a>
            </nav>

            <div class="sidebar-footer">
                <?php if ($avatar_path): ?>
                    <img src="<?= htmlspecialchars($avatar_path) ?>" class="avatar" style="object-fit:cover;">
                <?php else: ?>
                    <div class="avatar"><?= htmlspecialchars($initial) ?></div>
                <?php endif; ?>
                <div class="who"><?= htmlspecialchars($nama) ?><small><?= htmlspecialchars($email) ?></small></div>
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
                    <?php if ($avatar_path): ?>
                        <img src="<?= htmlspecialchars($avatar_path) ?>" class="topbar-avatar" style="object-fit:cover;">
                    <?php else: ?>
                        <div class="topbar-avatar"><?= htmlspecialchars($initial) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="container-fluid px-3 px-md-5 py-4">

                <?php if ($flash_error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($flash_error) ?></div>
                <?php endif; ?>

                <div class="profile-card">

                    <div class="profile-banner" id="profileBanner" data-position="<?= (int) $banner_position ?>"
                        <?php if ($banner_path): ?>style="background-image:url('<?= htmlspecialchars($banner_path) ?>'); background-size:cover; background-position: center <?= (int) $banner_position ?>%;" <?php endif; ?>>

                        <div class="banner-menu" id="bannerMenu">
                            <button class="banner-edit-btn" id="btnEditBanner" title="Opsi sampul">
                                <i class="bi bi-camera-fill"></i> Ganti Sampul
                            </button>
                            <div class="banner-dropdown d-none" id="bannerDropdown">
                                <button type="button" class="banner-dropdown-item" id="btnGantiFoto">
                                    <i class="bi bi-image"></i> Ganti Foto
                                </button>
                                <button type="button" class="banner-dropdown-item" id="btnAturPosisi"
                                    <?php if (!$banner_path): ?>style="display:none;" <?php endif; ?>>
                                    <i class="bi bi-arrows-move"></i> Atur Posisi
                                </button>
                            </div>
                        </div>
                        <input type="file" id="inputBanner" accept="image/*" hidden>

                        <div class="banner-reposition-bar d-none" id="repositionBar">
                            <span><i class="bi bi-arrows-vertical"></i> Seret gambar untuk atur posisi</span>
                            <div class="reposition-actions">
                                <button type="button" class="btn btn-sm btn-light" id="btnBatalPosisi">Batal</button>
                                <button type="button" class="btn btn-sm btn-primary" id="btnSimpanPosisi">Simpan</button>
                            </div>
                        </div>
                    </div>

                    <div class="profile-head">
                        <div class="profile-avatar-wrap">
                            <div class="profile-avatar" id="profileAvatar"
                                <?php if ($avatar_path): ?>style="background-image:url('<?= htmlspecialchars($avatar_path) ?>'); background-size:cover; background-position:center;" <?php endif; ?>>
                                <span id="avatarInitial" <?php if ($avatar_path): ?>style="display:none;" <?php endif; ?>><?= htmlspecialchars($initial) ?></span>
                            </div>
                            <button class="avatar-edit-btn" id="btnEditAvatar" title="Ganti foto profil">
                                <i class="bi bi-camera-fill"></i>
                            </button>
                            <input type="file" id="inputAvatar" accept="image/*" hidden>
                            <span class="status-dot" title="Sedang aktif"></span>
                        </div>

                        <div class="profile-head-info">
                            <div class="profile-name-row">
                                <h2 class="profile-name"><?= htmlspecialchars($nama) ?></h2>
                                <span class="badge-role"><i class="bi bi-patch-check-fill"></i> Staff</span>
                            </div>
                            <div class="profile-username">@<?= htmlspecialchars($username) ?></div>
                        </div>

                        <button class="btn btn-primary btn-edit-profile" data-bs-toggle="modal"
                            data-bs-target="#modalEditProfile">
                            <i class="bi bi-pencil-square"></i> Edit Profil
                        </button>
                    </div>

                    <hr class="profile-divider">

                    <div class="profile-body">
                        <div class="profile-col-bio">
                            <h6 class="section-label">Tentang Saya</h6>
                            <p class="profile-bio" id="profileBio">
                                <?= nl2br(htmlspecialchars($bio)) ?>
                            </p>


                            <div class="profile-col-detail">
                                <h6 class="section-label">Informasi</h6>
                                <ul class="detail-list">
                                    <li>
                                        <i class="bi bi-envelope"></i>
                                        <div>
                                            <span class="detail-label">Email</span>
                                            <span class="detail-value"><?= htmlspecialchars($email) ?></span>
                                        </div>
                                    </li>

                                    <li>
                                        <i class="bi bi-telephone"></i>
                                        <div>
                                            <span class="detail-label">Telepon</span>
                                            <span class="detail-value"><?= htmlspecialchars($telepon) ?></span>
                                        </div>
                                    </li>
                                    <li>
                                        <i class="bi bi-calendar3"></i>
                                        <div>
                                            <span class="detail-label">Bergabung Sejak</span>
                                            <span class="detail-value"><?= htmlspecialchars($joined) ?></span>
                                        </div>
                                    </li>
                                </ul>

                                <div class="stat-row">
                                    <div class="stat-box">
                                        <span class="stat-num"><?= (int) $totalMasuk ?></span>
                                        <span class="stat-label">Surat Masuk</span>
                                    </div>
                                    <div class="stat-box">
                                        <span class="stat-num"><?= (int) $totalKeluar ?></span>
                                        <span class="stat-label">Surat Keluar</span>
                                    </div>

                                </div>

                                <!-- ================= AKTIVITAS LOGIN (GRAFIK) ================= -->
                                <div class="mt-4">
                                    <h6 class="section-label">Aktivitas Login (7 Hari Terakhir)</h6>
                                    <canvas id="chartAktivitas" height="110"></canvas>
                                </div>

                                <!-- ================= HISTORI LOGIN TERBARU ================= -->
                                <?php if (!empty($historiLogin)): ?>
                                <div class="mt-4">
                                    <h6 class="section-label">Histori Login Terbaru</h6>
                                    <ul class="detail-list">
                                        <?php foreach ($historiLogin as $h): ?>
                                            <li>
                                                <i class="bi bi-clock-history"></i>
                                                <div>
                                                    <span class="detail-label">
                                                        <?= htmlspecialchars(date('d M Y H:i', strtotime($h['waktu_login']))) ?>
                                                        <?= $h['waktu_logout'] ? '' : '(masih aktif)' ?>
                                                    </span>
                                                    <span class="detail-value">
                                                        Durasi: <?= htmlspecialchars(formatDurasi($h['durasi_menit'])) ?>
                                                    </span>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <?php endif; ?>

                            </div>
                        </div>
                    </div>



                    <div class="modal fade" id="modalEditProfile" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Profil</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <form id="formEditProfile" action="update_profile.php" method="POST">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Lengkap</label>
                                            <input type="text" class="form-control" name="nama"
                                                value="<?= htmlspecialchars($nama) ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Username</label>
                                            <input type="text" class="form-control" name="username"
                                                value="<?= htmlspecialchars($username) ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Telepon</label>
                                            <input type="text" class="form-control" name="telepon"
                                                value="<?= htmlspecialchars($telepon) ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Bio</label>
                                            <textarea class="form-control" name="bio" rows="3"
                                                maxlength="180"><?= htmlspecialchars($bio) ?></textarea>
                                            <div class="form-text text-end"><span id="bioCount">0</span>/180</div>
                                        </div>
                                    </form>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                        data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" form="formEditProfile" class="btn btn-primary">Simpan
                                        Perubahan</button>
                                </div>
                            </div>

                        </div>

                    </div>

                    <script src='https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js'></script>
                    <script src='https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js'></script>
                    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
                    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
                    <script src="../table/js/script.js"></script>

                    <script>
                        // ==== Grafik Aktivitas Login ====
                        new Chart(document.getElementById('chartAktivitas'), {
                            type: 'bar',
                            data: {
                                labels: <?= json_encode($labelHari) ?>,
                                datasets: [{
                                    label: 'Menit Login',
                                    data: <?= json_encode($dataMenit) ?>,
                                    backgroundColor: '#0d6efd',
                                    borderRadius: 6
                                }]
                            },
                            options: {
                                responsive: true,
                                plugins: {
                                    legend: { display: false }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        title: { display: true, text: 'Menit' }
                                    }
                                }
                            }
                        });

                        // ==== Hitung karakter bio ====
                        const bioTextarea = document.querySelector('textarea[name="bio"]');
                        const bioCount = document.getElementById('bioCount');

                        function updateBioCount() {
                            if (bioTextarea && bioCount) {
                                bioCount.textContent = bioTextarea.value.length;
                            }
                        }
                        if (bioTextarea) {
                            updateBioCount();
                            bioTextarea.addEventListener('input', updateBioCount);
                        }

                        // ==== Ganti Foto Profil (avatar) ====
                        const btnEditAvatar = document.getElementById('btnEditAvatar');
                        const inputAvatar = document.getElementById('inputAvatar');

                        if (btnEditAvatar && inputAvatar) {
                            btnEditAvatar.addEventListener('click', () => inputAvatar.click());

                            inputAvatar.addEventListener('change', function() {
                                if (!this.files || !this.files[0]) return;

                                const formData = new FormData();
                                formData.append('avatar', this.files[0]);

                                fetch('upload_avatar.php', {
                                        method: 'POST',
                                        body: formData
                                    })
                                    .then(res => res.json())
                                    .then(data => {
                                        if (data.success) {
                                            // Update tampilan avatar tanpa reload
                                            const profileAvatar = document.getElementById('profileAvatar');
                                            const avatarInitial = document.getElementById('avatarInitial');
                                            profileAvatar.style.backgroundImage = `url('${data.file_url}?t=${Date.now()}')`;
                                            profileAvatar.style.backgroundSize = 'cover';
                                            profileAvatar.style.backgroundPosition = 'center';
                                            if (avatarInitial) avatarInitial.style.display = 'none';

                                            document.querySelectorAll('.avatar, .topbar-avatar').forEach(el => {
                                                el.style.backgroundImage = `url('${data.file_url}?t=${Date.now()}')`;
                                                el.style.backgroundSize = 'cover';
                                                el.style.backgroundPosition = 'center';
                                                el.textContent = '';
                                            });
                                        } else {
                                            alert(data.message || 'Gagal mengupload foto profil.');
                                        }
                                    })
                                    .catch(() => alert('Terjadi kesalahan saat mengupload foto profil.'));
                            });
                        }

                        // ==== Dropdown menu tombol Ganti Sampul ====
                        const btnEditBanner = document.getElementById('btnEditBanner');
                        const bannerDropdown = document.getElementById('bannerDropdown');
                        const btnGantiFoto = document.getElementById('btnGantiFoto');
                        const btnAturPosisi = document.getElementById('btnAturPosisi');
                        const inputBanner = document.getElementById('inputBanner');
                        const profileBanner = document.getElementById('profileBanner');

                        function tutupDropdownBanner() {
                            if (bannerDropdown) bannerDropdown.classList.add('d-none');
                        }

                        if (btnEditBanner && bannerDropdown) {
                            btnEditBanner.addEventListener('click', function(e) {
                                e.stopPropagation();
                                bannerDropdown.classList.toggle('d-none');
                            });
                            document.addEventListener('click', function(e) {
                                if (!bannerDropdown.contains(e.target) && e.target !== btnEditBanner) {
                                    tutupDropdownBanner();
                                }
                            });
                        }

                        if (btnGantiFoto && inputBanner) {
                            btnGantiFoto.addEventListener('click', function() {
                                tutupDropdownBanner();
                                inputBanner.click();
                            });
                        }

                        if (inputBanner) {
                            inputBanner.addEventListener('change', function() {
                                if (!this.files || !this.files[0]) return;

                                const formData = new FormData();
                                formData.append('banner', this.files[0]);

                                fetch('upload_banner.php', {
                                        method: 'POST',
                                        body: formData
                                    })
                                    .then(res => res.json())
                                    .then(data => {
                                        if (data.success) {
                                            profileBanner.style.backgroundImage = `url('${data.file_url}?t=${Date.now()}')`;
                                            profileBanner.style.backgroundSize = 'cover';
                                            profileBanner.style.backgroundPosition = 'center 50%';
                                            profileBanner.dataset.position = '50';
                                            if (btnAturPosisi) btnAturPosisi.style.display = '';
                                        } else {
                                            alert(data.message || 'Gagal mengupload foto sampul.');
                                        }
                                    })
                                    .catch(() => alert('Terjadi kesalahan saat mengupload foto sampul.'));
                            });
                        }

                        // ==== Atur Posisi Foto Sampul (drag vertikal) ====
                        const repositionBar = document.getElementById('repositionBar');
                        const btnBatalPosisi = document.getElementById('btnBatalPosisi');
                        const btnSimpanPosisi = document.getElementById('btnSimpanPosisi');

                        let modePosisi = false;
                        let sedangDiseret = false;
                        let posisiAwal = 50;
                        let posisiSekarang = 50;
                        let mulaiY = 0;

                        function mulaiModePosisi() {
                            if (!profileBanner) return;
                            modePosisi = true;
                            posisiAwal = parseInt(profileBanner.dataset.position || '50', 10);
                            posisiSekarang = posisiAwal;
                            profileBanner.classList.add('reposition-mode');
                            if (repositionBar) repositionBar.classList.remove('d-none');
                        }

                        function batalModePosisi() {
                            modePosisi = false;
                            profileBanner.style.backgroundPosition = `center ${posisiAwal}%`;
                            profileBanner.dataset.position = posisiAwal;
                            profileBanner.classList.remove('reposition-mode');
                            if (repositionBar) repositionBar.classList.add('d-none');
                        }

                        function simpanPosisi() {
                            fetch('save_banner_position.php', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/x-www-form-urlencoded'
                                    },
                                    body: 'position=' + encodeURIComponent(Math.round(posisiSekarang))
                                })
                                .then(res => res.json())
                                .then(data => {
                                    if (data.success) {
                                        profileBanner.dataset.position = Math.round(posisiSekarang);
                                        modePosisi = false;
                                        profileBanner.classList.remove('reposition-mode');
                                        if (repositionBar) repositionBar.classList.add('d-none');
                                    } else {
                                        alert(data.message || 'Gagal menyimpan posisi sampul.');
                                    }
                                })
                                .catch(() => alert('Terjadi kesalahan saat menyimpan posisi sampul.'));
                        }

                        if (btnBatalPosisi) btnBatalPosisi.addEventListener('click', batalModePosisi);
                        if (btnSimpanPosisi) btnSimpanPosisi.addEventListener('click', simpanPosisi);
                        if (btnAturPosisi) {
                            btnAturPosisi.addEventListener('click', function() {
                                tutupDropdownBanner();
                                mulaiModePosisi();
                            });
                        }

                        function ambilY(e) {
                            return e.touches && e.touches.length ? e.touches[0].clientY : e.clientY;
                        }

                        if (profileBanner) {
                            profileBanner.addEventListener('mousedown', function(e) {
                                if (!modePosisi) return;
                                sedangDiseret = true;
                                mulaiY = ambilY(e);
                                profileBanner.style.cursor = 'grabbing';
                            });
                            profileBanner.addEventListener('touchstart', function(e) {
                                if (!modePosisi) return;
                                sedangDiseret = true;
                                mulaiY = ambilY(e);
                            }, {
                                passive: true
                            });

                            window.addEventListener('mousemove', function(e) {
                                if (!modePosisi || !sedangDiseret) return;
                                const deltaY = ambilY(e) - mulaiY;
                                const tinggiBanner = profileBanner.offsetHeight || 220;
                                let posisiBaru = posisiAwal - (deltaY / tinggiBanner) * 100;
                                posisiBaru = Math.max(0, Math.min(100, posisiBaru));
                                posisiSekarang = posisiBaru;
                                profileBanner.style.backgroundPosition = `center ${posisiBaru}%`;
                            });
                            window.addEventListener('touchmove', function(e) {
                                if (!modePosisi || !sedangDiseret) return;
                                const deltaY = ambilY(e) - mulaiY;
                                const tinggiBanner = profileBanner.offsetHeight || 220;
                                let posisiBaru = posisiAwal - (deltaY / tinggiBanner) * 100;
                                posisiBaru = Math.max(0, Math.min(100, posisiBaru));
                                posisiSekarang = posisiBaru;
                                profileBanner.style.backgroundPosition = `center ${posisiBaru}%`;
                            }, {
                                passive: true
                            });

                            window.addEventListener('mouseup', function() {
                                if (sedangDiseret) {
                                    sedangDiseret = false;
                                    profileBanner.style.cursor = modePosisi ? 'grab' : '';
                                }
                            });
                            window.addEventListener('touchend', function() {
                                sedangDiseret = false;
                            });
                        }
                    </script>
</body>

</html>
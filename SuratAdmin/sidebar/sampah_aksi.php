<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST'
    || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')
) {
    http_response_code(403);
    die("Permintaan tidak valid.");
}

$db = new mysqli("localhost", "root", "", "daftar_surat");
if ($db->connect_error) {
    die("Koneksi database gagal: " . $db->connect_error);
}

$userLogin = (int) $_SESSION['id'];
$aksi      = $_POST['aksi'] ?? '';
$idSurat   = (int) ($_POST['id'] ?? 0);
$folderFile = __DIR__ . '/../image/uploads/file_surat/';

// Hapus file upload dari folder (dipakai saat hapus permanen)
function hapusFileUpload($folderFile, $namaFile)
{
    if (!empty($namaFile)) {
        $path = $folderFile . basename($namaFile);
        if (is_file($path)) {
            unlink($path);
        }
    }
}

$pesan = 'gagal';

switch ($aksi) {

    case 'pulihkan':
        $stmt = $db->prepare("UPDATE tampung SET deleted_at = NULL
                              WHERE id = ? AND user_id = ? AND deleted_at IS NOT NULL");
        $stmt->bind_param("ii", $idSurat, $userLogin);
        $stmt->execute();
        $pesan = $stmt->affected_rows > 0 ? 'dipulihkan' : 'gagal';
        $stmt->close();
        break;

    case 'hapus_permanen':
        // Ambil nama file dulu, hanya untuk surat yang memang sudah di sampah
        $stmt = $db->prepare("SELECT upload FROM tampung
                              WHERE id = ? AND user_id = ? AND deleted_at IS NOT NULL");
        $stmt->bind_param("ii", $idSurat, $userLogin);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            $stmt = $db->prepare("DELETE FROM tampung
                                  WHERE id = ? AND user_id = ? AND deleted_at IS NOT NULL");
            $stmt->bind_param("ii", $idSurat, $userLogin);
            $stmt->execute();
            if ($stmt->affected_rows > 0) {
                hapusFileUpload($folderFile, $row['upload']);
                $pesan = 'dihapus';
            }
            $stmt->close();
        }
        break;

    case 'kosongkan':
        // Kumpulkan nama file semua surat di sampah
        $stmt = $db->prepare("SELECT upload FROM tampung
                              WHERE user_id = ? AND deleted_at IS NOT NULL");
        $stmt->bind_param("i", $userLogin);
        $stmt->execute();
        $files = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $stmt = $db->prepare("DELETE FROM tampung
                              WHERE user_id = ? AND deleted_at IS NOT NULL");
        $stmt->bind_param("i", $userLogin);
        $stmt->execute();
        $stmt->close();

        foreach ($files as $f) {
            hapusFileUpload($folderFile, $f['upload']);
        }
        $pesan = 'dikosongkan';
        break;

    default:
        http_response_code(400);
        die("Aksi tidak dikenal.");
}

header("Location: sampah.php?pesan=" . $pesan);
exit;
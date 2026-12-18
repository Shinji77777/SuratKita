<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

require '../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$db = new mysqli("localhost", "root", "", "daftar_surat");

if ($db->connect_error) {
    die("Koneksi database gagal: " . $db->connect_error);
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $db->prepare(
    "SELECT `nomor surat1`, tanggal1, pengirim1, perihal1, isi_surat
     FROM tampung
     WHERE id = ? AND jenis_id = 2"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$surat = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$surat) {
    die("Surat tidak ditemukan.");
}

// ===== Format tanggal Indonesia =====
$bulan_indo = [
    1 => "Januari", 2 => "Februari", 3 => "Maret", 4 => "April",
    5 => "Mei", 6 => "Juni", 7 => "Juli", 8 => "Agustus",
    9 => "September", 10 => "Oktober", 11 => "November", 12 => "Desember"
];
$ts             = strtotime($surat['tanggal1']);
$tanggalFormat  = date("j", $ts) . " " . $bulan_indo[(int) date("n", $ts)] . " " . date("Y", $ts);

$nomorSurat = htmlspecialchars($surat['nomor surat1']);
$tujuan     = htmlspecialchars($surat['pengirim1']);
$perihal    = htmlspecialchars($surat['perihal1']);
$isiSurat   = nl2br(htmlspecialchars($surat['isi_surat'] ?? ''));

// ===== Susun HTML surat =====
$html = "
<html>
<head>
    <style>
        body { font-family: 'Times New Roman', serif; font-size: 13px; color: #000; }
        .kop {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 25px;
        }
        .kop h2 { margin: 0; font-size: 16px; }
        .kop p { margin: 0; font-size: 11px; }
        .info-surat td { padding: 2px 0; vertical-align: top; }
        .isi { margin-top: 25px; text-align: justify; line-height: 1.6; }
        .ttd { margin-top: 60px; width: 250px; float: right; text-align: center; }
        .ttd .nama { margin-top: 70px; font-weight: bold; text-decoration: underline; }
    </style>
</head>
<body>

    <div class='kop'>
        <h2>DINAS KOMUNIKASI DAN INFORMATIKA</h2>
        <p>Jl. Contoh Alamat No. 1, Kota Singkawang</p>
        <p>Email: diskominfo@singkawangkota.go.id</p>
    </div>

    <table class='info-surat'>
        <tr><td width='120'>Nomor</td><td>: {$nomorSurat}</td></tr>
        <tr><td>Tanggal</td><td>: {$tanggalFormat}</td></tr>
        <tr><td>Kepada Yth</td><td>: {$tujuan}</td></tr>
        <tr><td>Perihal</td><td>: {$perihal}</td></tr>
    </table>

    <div class='isi'>
        {$isiSurat}
    </div>

    <div class='ttd'>
        <div>Singkawang, {$tanggalFormat}</div>
        <div class='nama'>DISKOMINFO</div>
    </div>

</body>
</html>
";

// ===== Render PDF =====
$options = new Options();
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$namaFile = "Surat_" . preg_replace('/[^A-Za-z0-9]/', '_', $surat['nomor surat1']) . ".pdf";

// "I" = tampil langsung di browser, ganti "D" kalau mau langsung dipaksa download
$dompdf->stream($namaFile, ["Attachment" => false]);
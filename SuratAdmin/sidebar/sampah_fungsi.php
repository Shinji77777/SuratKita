<?php
// Helper: deteksi struktur tabel tampung secara otomatis (tidak menebak nama kolom)

function kolomTampung(mysqli $db): array
{
    $cols = [];
    $r = $db->query("SHOW COLUMNS FROM tampung");
    while ($c = $r->fetch_assoc()) {
        $cols[] = $c['Field'];
    }
    return $cols;
}

function pkTampung(mysqli $db): ?string
{
    $r = $db->query("SHOW KEYS FROM tampung WHERE Key_name = 'PRIMARY'");
    $row = $r->fetch_assoc();
    return $row['Column_name'] ?? null;
}

// Ambil nama kolom pertama yang benar-benar ada di tabel
function pilihKolom(array $cols, array $kandidat): ?string
{
    foreach ($kandidat as $k) {
        if (in_array($k, $cols, true)) return $k;
    }
    return null;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
# SuratKita

SuratKita adalah aplikasi web untuk mengelola surat menyurat antarinstansi, yaitu pengiriman surat keluar dan penerimaan surat masuk.

## Fitur
- Pengelolaan surat masuk dan surat keluar
- verifikasi 2 langkah
- Pengumuman
- Chat bot
- Ekspor data surat ke Excel
- Halaman admin dan halaman publik, DLL.

## Teknologi
- PHP 8.2.12
- MariaDB 10.4.32
- Apache 2.4.58 (XAMPP)
- HTML, CSS, JavaScript

## Struktur Folder
- `SuratAdmin/` : bagian admin
- `SuratPublik2/` : bagian publik
- `daftar_surat(1)/` : file database (.sql)

## Cara Menjalankan
1. Install XAMPP, lalu nyalakan Apache dan MySQL.
2. Salin folder proyek ke folder `htdocs` XAMPP.
3. Buka `localhost/phpmyadmin`, buat database baru bernama `[nama database]`.
4. Import file `[nama file].sql` ke database tersebut.
5. Sesuaikan pengaturan koneksi database di file `[nama file koneksi]` (username dan password database).
6. Cukup perlu ke halaman publik saja jika ingin login:
   - Halaman publik: `localhost/SuratPublik2/`
7.jika ingin mengakses bagian admin, anda perlu ubah role anda di bagian database, tepatnya di myphpadmin
## Akun Contoh
- pengguna wajib membuat akun sendiri, karena kami memakai sistem email untuk menerima Verifikasi 2 langkah.

## Pengembang
Tim magang SMK3 Negeri Singkawang di Diskominfo kota Singkawang

## catatan
jika ingin mengakses bagian admin, anda perlu mengedit role anda menjadi "admin" di bagian database, tepatnya di myphpadmin

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 18 Des 2026 pada 21.36
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `daftar_surat`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `aktivitas_login`
--

CREATE TABLE `aktivitas_login` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `waktu_login` datetime NOT NULL,
  `waktu_logout` datetime DEFAULT NULL,
  `durasi_menit` int(11) DEFAULT NULL,
  `sembunyi` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `aktivitas_login`
--

INSERT INTO `aktivitas_login` (`id`, `user_id`, `waktu_login`, `waktu_logout`, `durasi_menit`, `sembunyi`) VALUES
(1, 21, '2026-09-23 13:42:36', '2026-10-01 10:46:56', 11344, 1),
(2, 21, '2026-09-23 13:53:20', '2026-10-01 10:46:56', 11333, 1),
(3, 21, '2026-09-24 09:08:55', '2026-10-01 10:46:56', 10178, 1),
(4, 21, '2026-09-24 09:18:49', '2026-10-01 10:46:56', 10168, 1),
(5, 26, '2026-09-24 09:54:19', NULL, NULL, 0),
(6, 21, '2026-09-24 09:55:33', '2026-10-01 10:46:56', 10131, 1),
(7, 21, '2026-09-25 07:41:12', '2026-10-01 10:46:56', 8825, 1),
(8, 21, '2026-09-28 08:09:29', '2026-10-01 10:46:56', 4477, 1),
(9, 21, '2026-09-29 08:57:14', '2026-10-01 10:46:56', 2989, 1),
(10, 21, '2026-09-29 10:01:41', '2026-10-01 10:46:56', 2925, 1),
(11, 21, '2026-09-30 08:44:36', '2026-10-01 10:46:56', 1562, 1),
(12, 21, '2026-10-01 10:23:48', '2026-10-01 10:46:56', 23, 1),
(13, 21, '2026-10-01 10:27:18', '2026-10-01 10:46:56', 19, 1),
(14, 26, '2026-10-01 10:30:14', NULL, NULL, 0),
(15, 21, '2026-10-01 10:36:08', '2026-10-01 10:46:56', 10, 1),
(16, 21, '2026-10-01 10:46:44', '2026-10-01 10:46:56', 0, 1),
(17, 21, '2026-10-01 10:59:02', '2026-10-01 11:04:09', 5, 1),
(18, 21, '2026-10-01 11:08:02', '2026-10-01 11:08:17', 0, 1),
(19, 21, '2026-10-01 12:41:35', '2026-10-01 12:41:38', 0, 1),
(20, 21, '2026-10-13 07:39:35', '2026-12-17 08:36:00', 93656, 1),
(21, 27, '2026-10-14 10:39:56', '2026-10-14 10:42:19', 2, 1),
(22, 27, '2026-10-14 11:14:41', '2026-10-14 11:18:16', 3, 1),
(23, 21, '2026-10-14 11:19:51', '2026-12-17 08:36:00', 91996, 1),
(24, 26, '2026-10-14 14:13:34', NULL, NULL, 0),
(25, 21, '2026-11-11 14:56:27', '2026-12-17 08:36:00', 51459, 1),
(26, 21, '2026-11-20 07:34:38', '2026-12-17 08:36:00', 38941, 1),
(27, 21, '2026-12-09 10:24:32', '2026-12-17 08:36:00', 11411, 1),
(28, 21, '2026-12-17 07:31:07', '2026-12-17 08:36:00', 64, 1),
(29, 21, '2026-12-17 07:58:12', '2026-12-17 08:36:00', 37, 1),
(30, 21, '2026-12-17 08:09:13', '2026-12-17 08:36:00', 26, 1),
(31, 21, '2026-12-17 09:50:21', NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Struktur dari tabel `login`
--

CREATE TABLE `login` (
  `id` int(11) NOT NULL,
  `name1` varchar(150) NOT NULL,
  `password1` varchar(150) NOT NULL,
  `email1` varchar(150) DEFAULT NULL,
  `date1` date NOT NULL DEFAULT current_timestamp(),
  `profile` varchar(150) NOT NULL,
  `username` varchar(150) NOT NULL,
  `telepon` varchar(150) NOT NULL,
  `bio` text NOT NULL,
  `banner` varchar(255) NOT NULL,
  `banner_position` int(50) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'user',
  `otp_code` varchar(6) DEFAULT NULL,
  `otp_expired` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `login`
--

INSERT INTO `login` (`id`, `name1`, `password1`, `email1`, `date1`, `profile`, `username`, `telepon`, `bio`, `banner`, `banner_position`, `role`, `otp_code`, `otp_expired`) VALUES
(21, 'jiusiam', 'ee79976c9380d5e337fc1c095ece8c8f22f91f306ceeb161fa51fecede2c4ba1', 'jiusiam0@gmail.com', '2026-08-24', 'image/uploads/avatar/avatar_21_1797476757.jpg', 'user', 'ttufgjfgjfgjf', 'Belum ada bio.', 'image/uploads/banner/banner_21_1797476743.jpg', 0, 'admin', NULL, NULL),
(26, 'jiu', 'ee79976c9380d5e337fc1c095ece8c8f22f91f306ceeb161fa51fecede2c4ba1', 'jiusiamboy@gmail.com', '2026-08-31', '', '', '', '', '', 0, 'admin', NULL, NULL),
(27, 'shin', '33a7d3da476a32ac237b3f603a1be62fad00299e0d4b5a8db8d913104edec629', 'shinjir244@gmail.com', '2026-10-14', '', '', '', '', '', 0, 'user', NULL, NULL),
(28, 'quake', 'ee79976c9380d5e337fc1c095ece8c8f22f91f306ceeb161fa51fecede2c4ba1', 'quakeuuu@gmail.com', '2026-12-17', '', '', '', '', '', 0, 'user', NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `pesan` varchar(255) NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `status_baca` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `notifikasi`
--

INSERT INTO `notifikasi` (`id`, `user_id`, `judul`, `pesan`, `link`, `status_baca`, `created_at`) VALUES
(2, 26, 'Surat Masuk Baru', 'Surat dari asiam coi teu perihal \"kia coi boi pit\" telah ditambahkan.', 'sidebar/surat masuk.php', 1, '2026-09-18 10:48:49'),
(4, 26, 'Surat Masuk Baru', 'Surat dari asim  keu perihal \"jiusiam mirip keu\" telah ditambahkan.', 'sidebar/surat masuk.php', 1, '2026-09-18 10:53:35'),
(7, 21, 'Surat Masuk Baru', 'Surat dari wiliam perihal \"rrrrrrrrrrr\" telah ditambahkan.', 'sidebar/surat masuk.php', 0, '2026-12-17 09:54:11'),
(8, 21, 'Pengumuman Baru', 'Pengumuman \"56585685674564e\" telah dipublikasikan.', 'sidebar/pengumuman.php', 1, '2026-12-17 10:03:30');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengumuman`
--

CREATE TABLE `pengumuman` (
  `id` int(11) NOT NULL,
  `judul` text NOT NULL,
  `Pengumuman` text NOT NULL,
  `gambar` varchar(250) DEFAULT NULL,
  `Date` date NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengumuman`
--

INSERT INTO `pengumuman` (`id`, `judul`, `Pengumuman`, `gambar`, `Date`) VALUES
(5, 'surta', 'kkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkk', NULL, '2026-09-02'),
(6, 'Lorem ipsun', 'Lorem ipsum dolor sit amet, elit anim ut nulla. Dolor qui reprehenderit anim commodo ut exercitation eu quis adipiscing in incididunt. In occaecat pariatur ut ullamco ut labore culpa exercitation. Quis in officia do pariatur duis quis sed do qui id.\r\n\r\nUt eiusmod aute labore elit labore occaecat minim voluptate. Pariatur quis officia dolore do laborum ut laborum in aliquip occaecat sunt. Ea est laborum enim irure dolore veniam consectetur. In anim in tempor anim tempor in occaecat laboris laborum veniam. Ut cupidatat ut deserunt aliquip ad reprehenderit ut culpa cillum.\r\n\r\nUllamco excepteur reprehenderit irure laborum nulla velit incididunt aliqua in commodo. Veniam eu minim dolor tempor ad sunt commodo veniam anim. Proident qui dolore ut aliquip ut in eiusmod cillum ut quis culpa qui. Ad in ut nisi non velit consequat aliqua nulla veniam pariatur culpa deserunt.\r\n\r\nAute cillum minim laborum enim incididunt ex deserunt est reprehenderit magna. Dolore fugiat eu voluptate tempor aute laborum mollit incididunt officia in in. Occaecat anim enim laborum sunt ut fugiat et commodo excepteur consequat eiusmod. Velit do est commodo culpa eiusmod aliqua culpa. Nisi tempor ut labore fugiat culpa cillum pariatur.\r\n\r\nUllamco consectetur sint pariatur commodo do eiusmod in exercitation id aliqua sed. Mollit mollit cupidatat in ad irure enim id ullamco incididunt in. Pariatur ut proident in est id laborum nulla mollit labore. Duis occaecat occaecat qui pariatur ad dolore minim dolor reprehenderit in id. Sed cillum pariatur nisi enim proident tempor ut.\r\n\r\nReprehenderit mollit incididunt in mollit non esse id. Esse elit ut pariatur proident laborum ad nisi. Reprehenderit incididunt consequat ut aute ex consequat nostrud incididunt minim ad nisi. Consequat exercitation eiusmod sed in ut ut deserunt exercitation irure.\r\n\r\nIrure veniam et ut quis pariatur ad excepteur non. Minim aliquip qui et duis anim mollit excepteur velit eu. Ut aute in nisi veniam proident reprehenderit ut occaecat sed irure reprehenderit. Culpa ut commodo officia pariatur consequat quis qui labore. Laborum dolore ad labore laboris sunt est qui non nostrud.\r\n\r\nDolor laboris cupidatat nostrud cupidatat enim consectetur aliqua qui adipiscing in. Nisi dolor ad aliqua quis et dolor mollit duis. Mollit eiusmod ut aliquip dolore labore consequat dolore nulla dolore. Labore dolore aliquip labore incididunt fugiat ut sunt.\r\n\r\nSed excepteur qui ex ad nostrud adipiscing ut reprehenderit. Tempor pariatur culpa in aliqua sunt commodo excepteur consectetur esse. Ut adipiscing occaecat excepteur ut reprehenderit excepteur minim exercitation laborum magna. Mollit id culpa qui irure mollit do sint ex.\r\n\r\nUt do duis ullamco in fugiat sint veniam reprehenderit dolore reprehenderit nostrud irure. Occaecat ut aliqua voluptate aliquip occaecat enim deserunt. Nostrud ut pariatur quis ad sint esse incididunt proident excepteur sed. Aute deserunt in exercitation ex officia culpa dolore deserunt ex anim officia deserunt. Cillum in et qui do aute non non labore aliquip fugiat.\r\n\r\nAliqua sint reprehenderit in exercitation qui quis veniam nisi laboris voluptate proident minim. Laboris laborum mollit velit occaecat excepteur consectetur cupidatat elit eiusmod ad cillum. In anim cupidatat exercitation proident magna in mollit. Ea anim pariatur aliqua ad qui cillum voluptate consequat. Irure excepteur laboris aute laborum consectetur est esse irure irure. Exercitation deserunt nostrud aliqua aliqua ad cillum exercitation mollit voluptate.\r\n\r\nQui cupidatat eiusmod duis qui sint dolore est sed. Sed eiusmod sed cillum occaecat fugiat quis nostrud adipiscing dolore. Officia est non excepteur in ea dolore aute nostrud nostrud excepteur. Non anim commodo ullamco duis anim elit et sint et exercitation.\r\n\r\nVoluptate minim non enim nulla sint officia velit. Voluptate exercitation nostrud ut ut in fugiat ut velit dolore veniam pariatur. Duis occaecat mollit irure veniam occaecat duis id in fugiat ex ad. Cillum cupidatat ut deserunt commodo in consectetur fugiat dolor dolor. Aute non do fugiat irure ex aliqua consequat excepteur eiusmod dolore. Culpa in labore cillum laborum sint ut dolore nulla dolore in non.\r\n\r\nElit ut deserunt ut ex labore nisi non. Minim minim exercitation eu laborum fugiat anim laborum dolore ex. Cillum dolore aliquip aliquip proident ut irure voluptate deserunt velit non. Magna non aliquip id commodo ut ullamco in irure id nulla. In id ullamco incididunt elit duis ea dolor aliqua anim sint ut proident. Exercitation non irure in reprehenderit nisi ullamco officia dolore et consequat eiusmod sunt.\r\n\r\nSunt ut sed ut ut esse nisi voluptate esse. Anim sed nostrud non deserunt culpa commodo nisi enim tempor dolore. Mollit in reprehenderit reprehenderit eu in laboris ut. Reprehenderit voluptate dolor cupidatat proident quis cillum minim in aliqua aliqua.\r\n\r\nAdipiscing sed in ad elit ea enim incididunt in cupidatat dolore excepteur pariatur. Cupidatat eiusmod eu consectetur ex elit dolore cillum elit consectetur nostrud aliqua nostrud. Id cillum culpa fugiat ut mollit elit minim sed cillum. Qui aute quis magna nulla tempor sunt ex quis reprehenderit aute eiusmod. Veniam dolore in cillum quis adipiscing in nisi.\r\n\r\nElit cillum ut aute magna cupidatat voluptate eiusmod est enim ullamco ad. Esse pariatur velit ut consequat occaecat nulla commodo. Sed cillum ut eu proident eu deserunt enim in quis esse tempor laborum. Est adipiscing esse in sunt dolore ea nisi ad nulla. Duis anim et ullamco officia ea aute et et labore fugiat.\r\n\r\nNulla ea ex quis sunt non duis ex. Elit dolor ad ullamco incididunt mollit laboris proident deserunt. Eiusmod dolor aute elit in eu officia non id. Minim sunt enim pariatur consequat velit tempor dolore duis sint.\r\n\r\nIncididunt consequat officia ex ex nostrud consequat incididunt pariatur cillum ut pariatur. Laborum ex dolor ex id laborum adipiscing in elit ullamco ea dolore. Minim incididunt reprehenderit magna commodo laborum duis deserunt nisi cupidatat. Pariatur qui occaecat laborum laboris esse occaecat veniam nostrud qui ex tempor.\r\n\r\nCulpa dolore sunt cillum est veniam in magna exercitation consequat elit veniam nisi. Laborum ut dolor eu adipiscing officia do ullamco. Irure nulla qui commodo nulla aliqua anim do et laboris adipiscing aliqua. Nisi enim do est dolore proident cillum tempor aute. Reprehenderit commodo aute deserunt fugiat reprehenderit non ad non cillum enim commodo. Consequat est officia ut sed esse eiusmod minim consectetur eiusmod.\r\n\r\nIn deserunt velit in sint mollit deserunt laborum irure nostrud dolore velit nulla. Ut aliquip officia id anim elit excepteur exercitation id. Tempor do dolor est labore excepteur in consequat non culpa est dolore. Labore duis aliquip ullamco ex cillum dolor ea sed ut. Fugiat do sed id et sed exercitation elit non ad sint.\r\n\r\nExercitation qui fugiat laborum sint velit excepteur officia nisi in. Consectetur anim irure nostrud irure ut officia reprehenderit dolore. Mollit laboris aute ut non ad magna pariatur. Pariatur exercitation occaecat consectetur ut voluptate nulla enim ea consequat minim excepteur aliquip.\r\n\r\nDeserunt aliqua voluptate exercitation nostrud laborum id dolore sunt fugiat est. Mollit tempor cillum in incididunt do nulla velit laborum pariatur. Nostrud fugiat nisi deserunt sunt mollit cillum nulla. Ut laborum velit irure labore ut dolore in irure laborum.\r\n\r\nCulpa dolor anim aute ad dolor ut esse aliqua commodo anim consectetur dolore. Elit nulla cillum pariatur mollit ad aute ad laborum. Pariatur voluptate culpa occaecat proident proident sed eiusmod dolore. Reprehenderit eiusmod sed nulla esse quis mollit aliquip elit excepteur esse culpa sed. Aliqua eiusmod ut exercitation proident veniam veniam sint. Officia in magna irure in laboris enim nisi.\r\n\r\nReprehenderit voluptate adipiscing elit ut laboris incididunt consectetur laborum. Mollit nisi nostrud do culpa commodo commodo eiusmod irure enim. Officia veniam laborum esse sunt consequat ullamco proident et nulla mollit. Veniam mollit eiusmod fugiat exercitation ad fugiat ut veniam ea quis. Magna consectetur eu nulla magna ea pariatur magna ex exercitation reprehenderit occaecat officia. Occaecat occaecat dolor dolore quis in cillum do veniam.\r\n\r\nId in voluptate occaecat esse labore occaecat laborum officia occaecat velit. Sed minim irure officia enim mollit voluptate eiusmod occaecat sunt aliquip sint nisi. Nisi tempor deserunt dolore laboris excepteur dolor sunt ad ullamco dolore quis. Pariatur eiusmod dolore ullamco veniam dolore deserunt nisi nisi eiusmod ut deserunt veniam.\r\n\r\nCulpa in qui esse sint aute laboris aliquip anim nisi ea. Incididunt culpa adipiscing laboris magna veniam et ut ea irure qui in ad. Culpa anim excepteur minim veniam irure pariatur minim in elit id tempor. Consequat exercitation in anim veniam anim voluptate velit do nostrud in. Cillum sint sint id dolore do non dolore officia sed quis. Aliqua dolore in eu consectetur excepteur irure exercitation eiusmod in consequat culpa labore.\r\n\r\nNon officia exercitation ut ea in in voluptate qui. Non laborum deserunt mollit velit aute cillum dolor veniam deserunt est. Tempor do ex in consequat cillum tempor ullamco. Sed proident officia pariatur proident magna proident sint magna est. Eu ut occaecat ut dolore in tempor laborum irure consectetur sed ut. Sed fugiat esse ut minim commodo irure dolore in cillum elit in.\r\n\r\nOfficia occaecat eu cupidatat eu aliqua aute pariatur magna occaecat. Aliqua occaecat labore ut laboris eiusmod magna commodo incididunt. Dolore irure voluptate aliquip et ut sunt dolore laborum. Aute ullamco et ad sunt esse ut et. Deserunt id nostrud excepteur eu adipiscing dolor non. Eu non sed nostrud nisi adipiscing minim est dolore fugiat anim nulla incididunt.\r\n\r\nConsectetur esse occaecat aute dolore excepteur adipiscing tempor do. Nostrud nostrud id dolore ea velit consequat dolore. Non cupidatat minim aute qui pariatur cillum sint laborum duis dolore. Id non duis laboris ullamco cillum magna magna incididunt est cupidatat aute exercitation.\r\n\r\nNon ex ut ullamco dolor dolor irure officia est exercitation. Incididunt officia magna qui ea deserunt non eiusmod. Nulla mollit velit non proident sed ut veniam voluptate nulla. Laborum ullamco nostrud ad voluptate veniam in commodo labore quis mollit dolore commodo. Consectetur officia laborum reprehenderit in aute elit nulla officia mollit.\r\n\r\nAute duis pariatur deserunt irure fugiat ut aliqua non pariatur. Ut elit nisi ut fugiat officia nisi sed officia incididunt proident. Sunt enim do exercitation incididunt qui ut cupidatat. Occaecat enim excepteur quis voluptate ut ut minim sunt aliqua aute velit proident. Culpa elit nostrud sed laborum mollit dolor anim esse esse ea. Non irure ex magna eu cupidatat magna et incididunt in.\r\n\r\nAdipiscing occaecat dolore reprehenderit anim minim aliquip proident cillum incididunt elit occaecat mollit. In sunt fugiat reprehenderit quis ex adipiscing elit fugiat sunt ut adipiscing. Velit proident occaecat dolor minim irure commodo eiusmod cupidatat ea aute adipiscing nostrud. Laborum tempor eiusmod exercitation ad nostrud aliquip elit dolore sed dolor cupidatat. Eiusmod deserunt ut aliqua ut sunt consequat nisi.\r\n\r\nCupidatat voluptate voluptate occaecat consequat aute laboris consectetur qui. Minim velit ullamco laborum occaecat quis nulla voluptate et. Ex ad exercitation et magna nisi aliqua pariatur proident quis minim. Labore fugiat laborum quis non aute incididunt non eiusmod. Quis consequat in sed do cupidatat occaecat incididunt labore minim sint officia. Aute fugiat et irure ut aliqua nostrud est fugiat ullamco aute non.\r\n\r\nEx anim sint tempor ut do qui commodo cillum aute. Incididunt minim exercitation in eiusmod adipiscing eiusmod ut anim. Est aliquip occaecat sed fugiat excepteur aute et adipiscing. Fugiat pariatur sint est velit eiusmod velit laborum fugiat.\r\n\r\nExercitation laborum incididunt dolore ut laborum voluptate ea ad minim nulla aute. Laborum nostrud minim qui sunt ex ea consequat reprehenderit labore nisi ex voluptate. Ut esse non veniam in eu eiusmod ullamco culpa. Velit enim voluptate velit sunt sunt minim aute. Est culpa ea voluptate dolor mollit labore consectetur commodo culpa ad consectetur consequat. Adipiscing consequat in commodo ex pariatur cillum cillum non.\r\n\r\nId voluptate elit cillum in ad ullamco enim. Non commodo do occaecat culpa nostrud ut ut id proident consequat duis fugiat. Ex nostrud magna mollit aute reprehenderit laborum officia nisi do. Consectetur dolore ad culpa qui ad reprehenderit ut sed adipiscing do.\r\n\r\nMagna ullamco excepteur eiusmod reprehenderit excepteur nulla incididunt proident voluptate. Ex adipiscing ea est in aliqua aute deserunt ex. Do cupidatat occaecat sed nostrud in aute dolor irure culpa laboris nostrud deserunt. Fugiat irure sed nostrud dolore nulla cillum laborum commodo qui nulla dolor labore.\r\n\r\nNisi voluptate ad est anim sed est ea dolore ex duis culpa nostrud. Magna labore enim nulla quis culpa dolore eu ut sint non aliquip ea. Sed excepteur consequat consectetur deserunt fugiat et ut et do occaecat nulla nostrud. Voluptate ex ut do pariatur commodo consectetur aliquip anim esse incididunt proident laborum. Ullamco nostrud ut occaecat proident reprehenderit labore ut velit deserunt veniam.\r\n\r\nUt deserunt deserunt consectetur pariatur aute do incididunt ex occaecat enim nulla. Voluptate qui aute aliquip in quis in tempor duis. Deserunt consequat eu proident aute ullamco aliqua id in anim elit consequat aliqua. Ut veniam do mollit minim dolore qui nulla in culpa. Ut sunt consectetur in aliqua cupidatat nulla esse in in eu qui.\r\n\r\nNisi ex commodo do proident incididunt cillum incididunt incididunt veniam. Sunt sunt commodo nisi veniam officia excepteur in sed commodo. Adipiscing in in voluptate irure nostrud non et ut ut non qui duis. Aliquip laborum excepteur exercitation adipiscing minim dolore ad. Cillum quis magna ad sed deserunt aliqua nisi ut in.\r\n\r\nMollit proident enim enim reprehenderit ullamco irure elit nostrud in anim veniam. Ex consequat deserunt ea magna proident commodo in. Dolor in ut sed occaecat consectetur duis in in elit veniam id ut. In sunt enim cillum ex id quis eu minim eu consectetur.\r\n\r\nEst laborum anim dolor magna eiusmod ex cillum anim eiusmod proident. Laboris qui ea in irure ut mollit dolore ea. Irure irure enim exercitation culpa esse nostrud officia in voluptate. Commodo magna laboris et ut nulla enim nostrud excepteur. Cupidatat velit in qui occaecat consectetur velit cupidatat.\r\n\r\nOccaecat dolore exercitation voluptate nostrud magna labore velit. Dolore proident elit deserunt reprehenderit aliqua nostrud irure aliquip laborum. Eu deserunt aliquip cillum ea irure ut velit officia do. Enim irure anim eu officia consectetur sint exercitation pariatur nisi.\r\n\r\nNisi enim cillum dolore pariatur sint et quis in deserunt. Eiusmod aute dolore dolor dolor ullamco do proident culpa duis adipiscing incididunt. Dolore esse id officia est ut enim quis quis. Magna ullamco adipiscing duis elit adipiscing et do consequat ullamco.\r\n\r\nIn incididunt quis commodo magna pariatur adipiscing sint officia sed laboris ad id. Deserunt aliqua in consectetur esse excepteur dolor qui deserunt. Culpa in esse voluptate ullamco nostrud ut ut ea proident nostrud elit. Anim laborum voluptate ex dolore ad enim consectetur minim irure proident.\r\n\r\nId in ut fugiat do anim consectetur consequat cillum in ea. In magna incididunt duis ad eu excepteur ex ea proident. Id officia est aliquip dolore dolor proident occaecat aliqua. Pariatur ut ex consectetur nisi aliquip qui dolore enim aliqua incididunt veniam.\r\n\r\nEa et culpa ut exercitation incididunt do nostrud esse. Veniam ex ad commodo aliquip nostrud nostrud eu cillum quis. Culpa irure et nulla mollit exercitation aliquip elit aliquip ut adipiscing. Qui nulla esse anim enim ut exercitation in.\r\n\r\nEiusmod sint do ad esse nisi ullamco aliquip eiusmod reprehenderit duis quis occaecat. Fugiat non aute ut consequat ullamco veniam ex minim eu exercitation culpa. Ullamco et irure ut eiusmod ullamco occaecat culpa do eiusmod dolore. Ad nisi exercitation veniam dolore cupidatat non non nostrud cupidatat. Esse commodo in eiusmod consectetur deserunt in minim quis. Excepteur dolore commodo in veniam elit non reprehenderit non irure non magna.\r\n\r\nLaboris proident commodo consectetur sed anim eiusmod enim excepteur nisi ea. Ut et aliquip ut reprehenderit labore est id in mollit consectetur. Voluptate eiusmod eu laboris sed ut reprehenderit id magna quis reprehenderit. Laborum et esse sed commodo nisi irure anim duis veniam qui deserunt velit. Nostrud commodo ut minim minim laboris aute dolor irure nisi proident. Nulla sint exercitation ad quis cillum fugiat consequat ea qui aliquip laboris.\r\n\r\nVoluptate sunt dolor cillum culpa reprehenderit proident in aute deserunt magna. Id excepteur in magna enim pariatur voluptate dolore do exercitation. Laboris non labore consectetur ullamco adipiscing ex nostrud irure. Ex est incididunt mollit est ut ut aliqua deserunt ad sint culpa consequat. Laborum ullamco laboris pariatur fugiat pariatur in fugiat velit tempor in. Ad consectetur nisi nisi proident non magna ex est sint duis sunt aliqua.\r\n\r\nDeserunt exercitation dolore dolore dolor consequat fugiat ullamco ad. Excepteur elit ea commodo irure id non enim ut velit ut. Sunt consectetur tempor ullamco cupidatat elit velit reprehenderit cupidatat excepteur enim officia. Elit in ut proident quis id ut proident adipiscing enim quis cillum.\r\n\r\nAliquip dolor non cillum duis in laboris in fugiat. Magna proident enim do exercitation consequat duis laboris in. In veniam in et incididunt veniam ut ad. Proident ad sunt est occaecat exercitation deserunt exercitation et tempor do sed. Fugiat eu non sint minim quis deserunt in in nisi aliquip.\r\n\r\nCupidatat et commodo magna et adipiscing duis in est ut dolore. Do nisi veniam in dolor nulla sint cupidatat incididunt velit. Tempor officia est occaecat eiusmod eiusmod enim veniam tempor occaecat reprehenderit. Minim officia quis nulla laborum pariatur sed enim mollit eiusmod. Laboris aliqua commodo proident culpa eiusmod in sed in.\r\n\r\nEnim et id aliqua dolore pariatur non consequat dolor esse ex. Cupidatat reprehenderit cupidatat enim commodo id consequat voluptate nisi qui excepteur aute nisi. Ullamco excepteur ullamco enim labore ut proident in deserunt consectetur anim consectetur id. Ut commodo minim pariatur ullamco ex non culpa in sint labore occaecat officia. In mollit proident non dolor sunt consequat proident ea voluptate nisi. Elit incididunt pariatur non est nisi tempor ad veniam in nisi reprehenderit.\r\n\r\nAnim tempor aliquip ex laboris in et aliqua nulla. Cillum nostrud voluptate veniam officia elit magna anim officia ut pariatur dolore. Ullamco et reprehenderit deserunt qui cupidatat aliquip ullamco ex. Reprehenderit esse in ullamco in pariatur nisi eu eiusmod sint ut culpa dolor.\r\n\r\nIn ad veniam nostrud cillum cillum duis incididunt dolor ad. In enim do et pariatur elit laboris enim in. In quis fugiat consectetur velit cupidatat labore non esse. Esse nisi duis excepteur cillum laboris mollit quis laborum irure.\r\n\r\nFugiat exercitation consequat esse elit ullamco tempor est nisi deserunt cupidatat in dolore. Ullamco non in dolore sint ad qui qui. Deserunt magna sunt cupidatat id consectetur ex aliqua dolor. Quis nostrud qui esse cillum laborum proident irure duis tempor. Elit sint ad velit ut laborum et consectetur dolore laboris.\r\n\r\nAliquip commodo anim minim dolore fugiat dolore nulla. Sed pariatur aliquip mollit sed veniam consectetur proident qui. Quis culpa enim in dolore elit est nisi. Ut cupidatat officia ad fugiat quis ex pariatur nisi. Exercitation irure occaecat nostrud reprehenderit ut enim non. Enim dolore ex aute commodo labore irure labore duis ut proident aliqua consectetur.\r\n\r\nEx do culpa nisi tempor ut tempor deserunt consequat consectetur excepteur dolor in. Qui exercitation excepteur irure ut cillum excepteur voluptate esse aliquip in consequat velit. Pariatur magna culpa dolore officia non cupidatat eu labore do proident. Nostrud voluptate anim adipiscing reprehenderit do laborum mollit id in. Veniam duis nulla nulla dolore sed dolore eiusmod. Eu eiusmod quis consequat labore sint do aliquip ex ea.\r\n\r\nOccaecat sed eu enim ut mollit et dolor magna irure consectetur. Enim do voluptate do consequat esse exercitation consectetur eu. Tempor veniam labore ullamco nostrud velit ut officia proident. Ex ut eu ut eiusmod ut eiusmod ut in do. Cillum consequat veniam ullamco cillum consectetur duis ad in.\r\n\r\nAute mollit minim laboris dolore ut nulla aliquip velit dolore mollit et anim. Dolore duis qui consequat fugiat irure officia magna aute deserunt. Quis et dolore et laborum voluptate eu ex elit occaecat. Deserunt cupidatat ut velit dolore consectetur commodo aute aliqua ut. Cillum dolor eiusmod nulla ut esse ad do. Aliquip duis ex cupidatat culpa ex occaecat minim ex velit quis incididunt.\r\n\r\nExercitation excepteur sunt in nisi non quis in excepteur. Consequat dolore deserunt esse culpa dolore proident id aliquip fugiat. Fugiat deserunt qui in do excepteur aliquip do elit reprehenderit. Esse dolore in reprehenderit ex officia ad dolore commodo culpa.\r\n\r\nPariatur est cillum nostrud deserunt velit pariatur irure consequat reprehenderit. Proident in proident ut ut ut consectetur aliquip dolor pariatur proident id cillum. Ut sint ex adipiscing labore ut quis qui officia ut. Sed do pariatur est occaecat in in consectetur excepteur ut.\r\n\r\nProident proident mollit quis quis officia minim culpa irure fugiat veniam nulla nostrud. Dolore ex pariatur ut mollit occaecat ut irure. In id ullamco dolor occaecat deserunt elit ut. Voluptate occaecat quis est dolore velit enim aliqua exercitation. Velit id excepteur ullamco minim ullamco do aliqua in in duis.\r\n\r\nUt minim velit pariatur cupidatat dolor nulla ad aliqua. Exercitation et reprehenderit exercitation ut commodo ex laborum occaecat adipiscing aute. Labore in anim cillum id ut anim incididunt aute. Sunt eu occaecat laborum officia ad in magna.\r\n\r\nFugiat dolore cupidatat magna ullamco ullamco tempor dolore consequat. In reprehenderit dolore aliqua ut ad voluptate nisi duis laboris ut exercitation proident. Occaecat irure eiusmod ullamco veniam laborum excepteur reprehenderit. In laboris minim nisi fugiat nulla veniam velit. Sint ex exercitation commodo esse nisi labore commodo esse. In aliqua occaecat labore officia aute cillum ad dolore ullamco.\r\n\r\nEu mollit elit reprehenderit enim magna cupidatat laborum fugiat est. Anim culpa consequat ea eiusmod do ut ut in. Non consequat ex nostrud sed anim cupidatat tempor magna quis mollit. Esse ut dolore qui adipiscing reprehenderit ex minim cillum. Magna culpa mollit non aliqua reprehenderit deserunt labore ut consequat et laborum laboris. Velit non proident in qui elit exercitation pariatur exercitation officia mollit incididunt.\r\n\r\nElit cillum in ut do eu et in occaecat aute. Ullamco voluptate minim velit fugiat labore in mollit eu aliqua. Laboris reprehenderit dolor ut eiusmod exercitation voluptate ut mollit do in. Irure est ut dolor consequat non anim aliquip dolor occaecat aliquip. Ut eiusmod occaecat exercitation deserunt eiusmod laborum commodo et est magna in veniam.\r\n\r\nPariatur nisi ullamco nulla ullamco ut do tempor velit proident. Enim ad laborum anim ex ex qui eiusmod officia sint sunt occaecat. Non aute in cupidatat ut in nostrud et. Mollit non dolore cupidatat tempor ut sint do.\r\n\r\nId ad ullamco nostrud dolore non irure elit eu id mollit non incididunt. Ullamco consequat cillum non sed anim dolor veniam. Aliquip dolor exercitation in quis cupidatat irure duis laboris nisi. In dolor nostrud laboris mollit excepteur nostrud est ex fugiat anim. Cillum esse in pariatur minim voluptate pariatur consequat. Ad non eu esse aliqua do nisi ullamco nisi exercitation.\r\n\r\nAute dolore duis consequat et exercitation fugiat sed sed. Culpa cupidatat in in eu fugiat in sint. Sunt dolore sed enim voluptate id aliquip veniam quis fugiat. Eu id excepteur culpa est cillum sunt tempor. Consequat tempor duis cupidatat dolore nisi do ea aute officia elit minim et. Incididunt pariatur deserunt minim enim minim nostrud magna laborum quis.\r\n\r\nEa aliquip aliquip laboris qui enim elit in dolore do veniam. Fugiat sint mollit ea commodo eu eu in sed esse nostrud. Commodo ad et enim proident proident irure veniam nisi qui nulla sint. Sed minim aute elit ut excepteur sint qui. Consequat ut ut fugiat laborum elit ea nulla do dolor. Reprehenderit dolore occaecat esse ut sint tempor laborum.\r\n\r\nDo velit mollit dolore qui sint veniam est dolore ut. Ea aliqua occaecat qui ut fugiat reprehenderit ullamco aute aliquip labore. Elit qui in magna ut pariatur laboris dolore laboris tempor occaecat fugiat dolore. Qui dolor exercitation quis consectetur do consectetur dolore officia sunt ad eiusmod. Nostrud irure ea aliqua tempor aliquip laboris anim ut voluptate. Esse ad incididunt magna voluptate aute cillum fugiat ut.\r\n\r\nReprehenderit adipiscing consectetur ullamco do non nisi veniam officia ullamco sunt. Dolor pariatur aliquip irure anim mollit consectetur eu et. Nisi nulla eiusmod enim ut in dolore ea et. Proident officia non in ea in dolor occaecat qui aute ea tempor ut. Dolore esse mollit dolore eiusmod et ex et mollit sunt.\r\n\r\nConsequat consectetur nisi culpa consequat et nisi duis tempor occaecat. Excepteur ullamco nisi ut reprehenderit consequat sunt ut dolore laborum. Dolor in pariatur ad fugiat consectetur ad in deserunt ex. Officia et dolore duis dolor officia sunt ad incididunt anim anim. Cupidatat pariatur officia ut qui incididunt commodo est reprehenderit enim anim irure. Duis do tempor reprehenderit ut sunt fugiat et enim sint cupidatat.\r\n\r\nNisi occaecat qui cillum est sunt consequat qui commodo eu elit ut et. Dolore sint esse magna duis nostrud in culpa dolore ex culpa dolore. Nostrud esse reprehenderit deserunt qui aliquip et nulla labore. Consectetur adipiscing dolor in sed sunt officia sint in tempor eiusmod fugiat. In labore eiusmod magna voluptate deserunt non eiusmod dolore. Sint qui elit eu minim reprehenderit cillum nulla.\r\n\r\nIrure aliqua nisi eiusmod excepteur nisi voluptate exercitation incididunt ullamco. Officia nisi ad laborum veniam duis sint sunt ex cupidatat. Deserunt adipiscing dolore dolor in consequat sint eu enim. Esse occaecat sint ut voluptate excepteur cillum minim elit aute dolor reprehenderit.\r\n\r\nEst in veniam dolore eiusmod consequat dolore tempor. Qui ut velit pariatur sint do fugiat aute magna dolore ut. In ut nulla voluptate ea ut magna mollit esse exercitation. Laborum sint id aute sunt dolor id ex adipiscing voluptate commodo. Quis ea elit qui sed ad in tempor ut.\r\n\r\nNon veniam ullamco velit labore irure proident ad anim aute sunt aliquip dolor. Mollit ut eu sed qui proident sint irure anim in aliqua proident. Nulla ullamco in exercitation ad voluptate anim sed. In ad magna non nostrud nostrud aliqua ea cupidatat. Nostrud in ut eu proident eiusmod dolore sint aute ut deserunt qui veniam.\r\n\r\nEsse ea labore officia incididunt cillum adipiscing velit magna magna nisi quis ut. In aliqua in non velit laborum culpa aliqua velit cupidatat enim. Dolore voluptate voluptate culpa anim eu quis nulla anim. Ut veniam ea nulla eu id deserunt ut ut.\r\n\r\nSunt ut commodo do cupidatat duis enim duis proident in cillum ut. Cillum velit ad aliqua enim laboris mollit aliquip qui irure pariatur velit. Occaecat nulla consectetur labore eiusmod sed labore in eiusmod veniam culpa do. Fugiat est eu excepteur dolor sed incididunt sint. Aute tempor nulla culpa irure id minim anim esse.\r\n\r\nPariatur eiusmod aliquip velit est in duis sint exercitation. Elit magna ad ad nulla veniam in tempor aliqua aute aliqua sunt. Commodo dolor labore ex aute in voluptate consequat minim ut tempor. Consequat officia est deserunt mollit in nostrud deserunt veniam tempor. Cupidatat duis adipiscing in veniam velit qui veniam irure. Enim esse dolore laboris eiusmod anim adipiscing sint nulla ullamco sed.\r\n\r\nQuis dolore sunt sunt occaecat ad dolore proident adipiscing ut ullamco sed culpa. Do nulla in laborum esse veniam anim fugiat adipiscing ut velit cupidatat consequat. Nisi exercitation cupidatat pariatur pariatur ullamco nostrud culpa. Eu sed cillum nulla cupidatat laborum ad culpa.\r\n\r\nDolore excepteur officia quis dolor anim cillum laboris ullamco eu. Do officia laborum ea enim proident culpa velit aliquip quis anim ut aliqua. Ut quis reprehenderit eiusmod proident dolore nisi id mollit eu quis elit. Sint id magna exercitation irure consectetur fugiat eiusmod. Esse ut consequat exercitation dolore fugiat ullamco quis dolor ad sunt nulla ut. Aliquip elit dolore laboris veniam aute culpa et.\r\n\r\nPariatur ut nulla eiusmod minim magna laboris ad tempor irure ex ullamco. Cupidatat excepteur officia laboris est exercitation fugiat minim nulla ex in. In ea voluptate incididunt duis mollit voluptate voluptate mollit velit. Veniam tempor proident irure cillum in ea commodo eu.\r\n\r\nTempor consectetur sed quis anim ex deserunt ullamco officia consectetur. Ut quis duis exercitation tempor occaecat laborum nisi nisi consectetur nulla magna. Eu labore eu nisi in aute ut in. Occaecat occaecat nulla laboris exercitation laborum nisi ea in. Est sint quis laboris deserunt anim mollit irure. Id velit aliqua non ut consectetur in aliqua ex aute voluptate nostrud enim.\r\n\r\nPariatur do consequat quis velit cillum in eiusmod ut laboris. Consectetur laborum aute nisi cillum laboris nulla aliquip elit. Adipiscing non id reprehenderit tempor excepteur eu voluptate duis dolore aute minim. Irure pariatur minim eiusmod in reprehenderit anim cillum eu laborum. Reprehenderit dolore aliqua ullamco aliquip aliquip in esse dolore ullamco do. Veniam laborum ad dolor eu cupidatat qui id cillum magna elit excepteur.\r\n\r\nReprehenderit magna nostrud proident ut non ut consequat ut irure enim. Cillum est magna ut laboris do incididunt irure consectetur. Veniam in proident eu nulla consectetur eu qui incididunt mollit. Sunt nostrud tempor elit elit ut aliquip cupidatat pariatur veniam quis. Aliquip proident dolore nostrud nulla aute veniam laborum adipiscing. Aute elit minim cillum do voluptate anim elit magna ullamco et quis.\r\n\r\nSed aliqua culpa cupidatat aliqua ut nisi fugiat elit in minim eiusmod. Excepteur aute duis culpa do in consequat deserunt. Esse cillum labore eiusmod esse nisi excepteur consectetur excepteur. Ut proident deserunt in sint veniam duis ut voluptate dolore exercitation duis. Eiusmod et excepteur ullamco excepteur nulla enim magna voluptate excepteur.\r\n\r\nLaboris non id cillum sint dolore irure minim incididunt sint et. Esse ut esse do voluptate velit sunt ut sint adipiscing pariatur ad sint. Ut ex deserunt elit proident voluptate dolore cillum laborum sed mollit veniam. Deserunt anim ea consectetur laboris in ex in. Minim aute nisi id in ullamco sunt veniam proident cupidatat proident incididunt.\r\n\r\nVelit officia fugiat nostrud minim ut consectetur incididunt tempor incididunt irure sed in. Fugiat incididunt occaecat id velit deserunt et reprehenderit culpa. Labore aliquip minim dolore culpa nulla excepteur in laboris anim. Et aliquip enim est in do sunt commodo est eu reprehenderit voluptate. Dolore incididunt consequat aliquip voluptate esse sed in. Deserunt nulla incididunt pariatur ut sunt duis consectetur reprehenderit ut sed.\r\n\r\nIn ea magna eiusmod in voluptate occaecat duis nostrud quis deserunt do. Adipiscing minim ut ut veniam ut velit nostrud ut cillum minim elit elit. Dolore officia laboris officia excepteur minim elit do in laboris dolore. In aliqua labore non incididunt ullamco officia ut mollit labore esse. Occaecat ut labore fugiat fugiat esse aliquip ut occaecat culpa nisi.\r\n\r\nCommodo et occaecat ad cupidatat culpa occaecat elit ex elit reprehenderit. Occaecat in tempor magna laboris ut adipiscing nulla. Veniam laborum aliquip in dolore aliqua laboris commodo nulla cillum ex. Eu consectetur sunt ad dolor non sed officia irure. Voluptate enim ut cupidatat in fugiat est do magna.\r\n\r\nUt irure cupidatat aute irure fugiat dolore ea occaecat minim. Ex in eiusmod ut consequat reprehenderit labore pariatur voluptate anim consequat. Veniam tempor nulla duis commodo officia in occaecat laboris cupidatat est anim. Tempor minim consequat aliqua velit exercitation tempor in voluptate. Eiusmod laborum incididunt in officia anim quis ullamco nisi cillum in. Minim irure cillum in cupidatat consectetur irure ad sint ex minim fugiat proident.\r\n\r\nPariatur eiusmod elit excepteur commodo do occaecat aute fugiat nostrud consectetur. Irure voluptate fugiat dolore ad ea magna aute. In proident quis mollit excepteur ad nisi labore. Aliqua eiusmod eiusmod et nulla ex magna cupidatat. Adipiscing nostrud consectetur cillum mollit aute fugiat incididunt ullamco nostrud incididunt ut commodo.\r\n\r\nNon laboris elit est culpa dolore deserunt voluptate. Ut ex aliqua occaecat adipiscing quis nulla proident elit labore enim excepteur anim. Adipiscing quis in velit non voluptate est quis. Dolore esse dolore in veniam ex cupidatat qui nisi in.\r\n\r\nCulpa eiusmod do ut consequat commodo eiusmod dolore magna sed cupidatat. Ad non eu quis id aute proident culpa. Cillum aliquip irure incididunt sint nulla in duis dolore mollit dolore labore sunt. Labore in laboris labore nulla irure ullamco sunt tempor eiusmod commodo laborum qui.\r\n\r\nQuis sint mollit labore voluptate eu pariatur ut qui deserunt adipiscing duis. Et sed cillum irure velit eu esse non exercitation ad labore nulla. Non ut ullamco labore culpa ex eu nostrud nostrud. Ea ex elit et incididunt aute ut sed sunt ut aliquip. Quis ut incididunt ut dolor velit adipiscing eu fugiat irure commodo fugiat sint. Ut in est adipiscing deserunt excepteur sed minim.\r\n\r\nDo aute dolore aliquip aute cupidatat officia sed ullamco nostrud voluptate non tempor. Non enim sunt excepteur in dolore eu irure. Voluptate tempor est ut in occaecat nulla aute quis. Laborum in sunt voluptate laboris reprehenderit nulla qui ullamco. Culpa cupidatat eiusmod proident eiusmod dolore veniam consequat laboris consectetur. Nisi magna irure adipiscing et anim cillum minim cupidatat cupidatat consectetur.', NULL, '2026-09-02'),
(10, '\'', 'c', 'image/uploads/foto_pengumuman/pengumuman_a4f8d7b114d2f139.png', '2026-09-10'),
(13, '56585685674564e', 'aaaaaa', NULL, '2026-12-17');

-- --------------------------------------------------------

--
-- Struktur dari tabel `surat_jenis`
--

CREATE TABLE `surat_jenis` (
  `id_jenis1` int(11) NOT NULL,
  `jenis` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `surat_jenis`
--

INSERT INTO `surat_jenis` (`id_jenis1`, `jenis`) VALUES
(1, 'Masuk'),
(2, 'Keluar'),
(3, 'undangan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `surat_kategori`
--

CREATE TABLE `surat_kategori` (
  `id_kategori1` int(11) NOT NULL,
  `kategori` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `surat_kategori`
--

INSERT INTO `surat_kategori` (`id_kategori1`, `kategori`) VALUES
(1, 'Izin'),
(2, 'Laporan'),
(3, 'Undangan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `surat_status`
--

CREATE TABLE `surat_status` (
  `id_status1` int(11) NOT NULL,
  `status1` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `surat_status`
--

INSERT INTO `surat_status` (`id_status1`, `status1`) VALUES
(1, 'diproses'),
(2, 'ditolak'),
(3, 'disetujui'),
(4, 'selesai');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tampung`
--

CREATE TABLE `tampung` (
  `id` int(11) NOT NULL,
  `nomor surat1` varchar(250) NOT NULL,
  `tanggal1` date NOT NULL,
  `pengirim1` varchar(255) NOT NULL,
  `perihal1` varchar(255) NOT NULL,
  `isi_surat` text DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `jenis_id` int(11) NOT NULL,
  `status_id` int(11) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `upload` varchar(255) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tampung`
--

INSERT INTO `tampung` (`id`, `nomor surat1`, `tanggal1`, `pengirim1`, `perihal1`, `isi_surat`, `user_id`, `jenis_id`, `status_id`, `kategori_id`, `upload`, `deleted_at`) VALUES
(39, '004/SK/IX/2026', '2026-09-04', 'diskominfo', 'rahaisa', 'kskdafmcsdjv pSFvuhaerugh9quqjt40tu0975\r\nm mvk mkv\r\n v, l cxldlaskmfemobx coksdojfsiojvodjvioj ovosfjvmsoivmsdiov\r\nvfkgwfndvmkdfnbjdnbk\r\nsplvmkovmdfkovmdov\r\nspovsokm fdkmkdfmbfdmvfdkmkdfmenvdsv', 21, 2, 3, 2, '', NULL),
(41, '005/2026', '2026-09-18', 'wiliam', 'dcccccc', NULL, 21, 1, 2, 2, NULL, NULL),
(42, '006/2026', '0001-01-01', 'asiam coi teu', 'kia coi boi pit', NULL, 26, 1, 3, 2, NULL, NULL),
(43, '007/2026', '2026-09-18', 'wiliam', 'zz', NULL, 21, 2, 3, 2, NULL, NULL),
(44, '008/2026', '2026-09-18', 'asim  keu', 'jiusiam mirip keu', NULL, 26, 2, 3, 2, NULL, NULL),
(45, '009/2026', '2026-09-26', 'asdaac', 'daaxc', NULL, 21, 2, 3, 1, '20260918055059_6aacb5239f875.jpg', NULL),
(46, '010/2026', '2026-09-18', 'asdaac', 'zzvvvv', NULL, 21, 1, 1, 1, NULL, NULL),
(47, '011/2026', '2026-09-18', 'asim  keu', 'jiusiam mirip keu', NULL, 26, 1, 3, 2, NULL, NULL),
(48, '012/2026', '2026-09-21', 'asdaac', 'dcccccc', NULL, 21, 1, 1, 2, NULL, NULL),
(49, '013/2026', '2026-09-21', 'asdaac', 'zz', NULL, 21, 1, 3, 2, NULL, NULL),
(51, '014/2026', '2026-12-03', 'wiliam', 'rrrrrrrrrrr', NULL, 21, 1, 3, 2, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `aktivitas_login`
--
ALTER TABLE `aktivitas_login`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `login`
--
ALTER TABLE `login`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name1`),
  ADD UNIQUE KEY `email1` (`email1`);

--
-- Indeks untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `pengumuman`
--
ALTER TABLE `pengumuman`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `surat_jenis`
--
ALTER TABLE `surat_jenis`
  ADD PRIMARY KEY (`id_jenis1`);

--
-- Indeks untuk tabel `surat_kategori`
--
ALTER TABLE `surat_kategori`
  ADD PRIMARY KEY (`id_kategori1`);

--
-- Indeks untuk tabel `surat_status`
--
ALTER TABLE `surat_status`
  ADD PRIMARY KEY (`id_status1`);

--
-- Indeks untuk tabel `tampung`
--
ALTER TABLE `tampung`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`,`jenis_id`,`status_id`),
  ADD KEY `jenis_id` (`jenis_id`),
  ADD KEY `status_id` (`status_id`),
  ADD KEY `kategori_id` (`kategori_id`),
  ADD KEY `idx_tampung_deleted_at` (`deleted_at`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `aktivitas_login`
--
ALTER TABLE `aktivitas_login`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT untuk tabel `login`
--
ALTER TABLE `login`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `pengumuman`
--
ALTER TABLE `pengumuman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `surat_jenis`
--
ALTER TABLE `surat_jenis`
  MODIFY `id_jenis1` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `surat_kategori`
--
ALTER TABLE `surat_kategori`
  MODIFY `id_kategori1` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `surat_status`
--
ALTER TABLE `surat_status`
  MODIFY `id_status1` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `tampung`
--
ALTER TABLE `tampung`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `aktivitas_login`
--
ALTER TABLE `aktivitas_login`
  ADD CONSTRAINT `aktivitas_login_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `login` (`id`);

--
-- Ketidakleluasaan untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `login` (`id`);

--
-- Ketidakleluasaan untuk tabel `tampung`
--
ALTER TABLE `tampung`
  ADD CONSTRAINT `tampung_ibfk_1` FOREIGN KEY (`jenis_id`) REFERENCES `surat_jenis` (`id_jenis1`) ON UPDATE CASCADE,
  ADD CONSTRAINT `tampung_ibfk_2` FOREIGN KEY (`status_id`) REFERENCES `surat_status` (`id_status1`) ON UPDATE CASCADE,
  ADD CONSTRAINT `tampung_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `login` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `tampung_ibfk_4` FOREIGN KEY (`kategori_id`) REFERENCES `surat_kategori` (`id_kategori1`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

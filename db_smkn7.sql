-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 28 Okt 2025 pada 17.55
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_smkn7`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `password`) VALUES
(4, 'admin', '$2y$10$QjeDYN3DGGsp.66LgDqEROWJlG0HkVfu738UCHdAbI1vQkvNXh9Q2');

-- --------------------------------------------------------

--
-- Struktur dari tabel `edit_requests`
--

CREATE TABLE `edit_requests` (
  `id` int(11) NOT NULL,
  `siswa_id` int(11) NOT NULL,
  `nisn` varchar(15) NOT NULL,
  `tanggal_pengajuan` datetime NOT NULL,
  `data_koreksi` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data_koreksi`)),
  `berkas_koreksi` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`berkas_koreksi`)),
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `admin_id_verifikasi` int(11) DEFAULT NULL,
  `tanggal_verifikasi` datetime DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `catatan_admin` text DEFAULT NULL,
  `tanggal_proses` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `siswa`
--

CREATE TABLE `siswa` (
  `id` int(11) NOT NULL,
  `nama_lengkap` varchar(255) NOT NULL,
  `kelas` varchar(50) NOT NULL,
  `jenis_kelamin` varchar(15) NOT NULL,
  `nisn` varchar(10) NOT NULL,
  `nik` varchar(16) NOT NULL,
  `nomor_kk` varchar(16) NOT NULL,
  `tempat_lahir` varchar(100) NOT NULL,
  `tanggal_lahir` date NOT NULL,
  `agama` varchar(50) NOT NULL,
  `alamat_jalan` varchar(255) NOT NULL,
  `rt` varchar(5) NOT NULL,
  `rw` varchar(5) NOT NULL,
  `desa` varchar(100) NOT NULL,
  `kecamatan` varchar(100) NOT NULL,
  `alat_transportasi` varchar(100) NOT NULL,
  `penerima_kip` varchar(5) NOT NULL,
  `no_kip` varchar(50) DEFAULT NULL,
  `layak_pip` varchar(5) NOT NULL,
  `alasan_layak` text DEFAULT NULL,
  `asal_sekolah` varchar(255) NOT NULL,
  `nama_ayah` varchar(255) NOT NULL,
  `nik_ayah` varchar(16) NOT NULL,
  `tahun_lahir_ayah` varchar(4) NOT NULL,
  `pendidikan_ayah` varchar(100) NOT NULL,
  `pekerjaan_ayah` varchar(100) NOT NULL,
  `penghasilan_ayah` varchar(100) NOT NULL,
  `nama_ibu` varchar(255) NOT NULL,
  `nik_ibu` varchar(16) NOT NULL,
  `tahun_lahir_ibu` varchar(4) NOT NULL,
  `pendidikan_ibu` varchar(100) NOT NULL,
  `pekerjaan_ibu` varchar(100) NOT NULL,
  `penghasilan_ibu` varchar(100) NOT NULL,
  `data_terkonfirmasi` enum('Ya','Tidak') NOT NULL DEFAULT 'Tidak',
  `tanggal_konfirmasi` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `siswa`
--

INSERT INTO `siswa` (`id`, `nama_lengkap`, `kelas`, `jenis_kelamin`, `nisn`, `nik`, `nomor_kk`, `tempat_lahir`, `tanggal_lahir`, `agama`, `alamat_jalan`, `rt`, `rw`, `desa`, `kecamatan`, `alat_transportasi`, `penerima_kip`, `no_kip`, `layak_pip`, `alasan_layak`, `asal_sekolah`, `nama_ayah`, `nik_ayah`, `tahun_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `penghasilan_ayah`, `nama_ibu`, `nik_ibu`, `tahun_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `penghasilan_ibu`, `data_terkonfirmasi`, `tanggal_konfirmasi`) VALUES
(365, 'Alfa Rizki Ibnu Suyudi', 'XI DPIB 1', 'Laki-laki', '3090925888', '3276102903090004', '3204320206170006', 'Depok', '2009-03-29', 'Islam', 'KOMP. BUMI SARI INDAH BLOK V NO. 44', '2', '22', 'Manggahang', 'Baleendah', 'Sepeda motor', 'Tidak', '', 'Tidak', '', 'SMP BAITUL IZZAH BOARDING SCHOOL', 'IMAN SUYUDI', '3276021408790019', '1970', 'SMA / sederajat', 'Karyawan Swasta', 'Rp. 500,000 - Rp. 999,999', 'ANGGRAENI', '3204064203830014', '1983', 'SMA / sederajat', 'Karyawan Swasta', 'Rp. 500,000 - Rp. 999,999', '', NULL),
(366, 'Alibi Kurnia', 'XI DPIB 1', 'Laki-laki', '0074769141', '3204080111070001', '3204322812120022', 'Bandung', '2007-11-01', 'Islam', 'KOMP. BUMI SARI INDAH 2 BLOK S NO 12', '1', '22', 'Manggahang', 'Baleendah', 'Jalan kaki', 'Tidak', '', 'Ya', 'Siswa Miskin/Rentan Miskin', 'MTsN 1 Bandung', 'JAJA JAMALUDIN', '3204081508690004', '1969', 'SMA / sederajat', 'Wirausaha', 'Rp. 1,000,000 - Rp. 1,999,999', 'Nendarwati', '3204084311800002', '1980', 'SMA / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(367, 'ALIF AHMAD FATHUROHMAN', 'XI DPIB 1', 'Laki-laki', '3091345531', '3204321805090003', '3204321501110041', 'Bandung', '2009-05-18', 'Islam', 'Kp Cipicung', '6', '1', 'Manggahang', 'Baleendah', 'Jalan kaki', 'Tidak', '', 'Tidak', '', 'MTsN 1 Bandung', 'Yayan Sopian', '3204321008780011', '1987', 'S1', 'Wiraswasta', 'Rp. 2,000,000 - Rp. 4,999,999', 'Eva Mulyani', '3204327105810001', '1981', 'S1', 'Lainnya', 'Rp. 1,000,000 - Rp. 1,999,999', '', NULL),
(368, 'ALYA G PUTRI', 'XI DPIB 1', 'Perempuan', '0085663500', '3205125402080002', '3205120712070218', 'Garut', '2008-02-14', 'Islam', 'Jelekong', '2', '15', 'Jelekong', 'Baleendah', 'Angkutan umum/bus/pete-pete', 'Tidak', '', 'Ya', 'Siswa Miskin/Rentan Miskin', 'MTsN 2 Garut', 'Ade Rukmana', '3205120507820005', '1987', 'SMP / sederajat', 'Wiraswasta', 'Rp. 500,000 - Rp. 999,999', 'Sri Mulyati', '3205124504850003', '1985', 'SMP / sederajat', 'Lainnya', 'Rp. 1,000,000 - Rp. 1,999,999', '', NULL),
(369, 'Anggi Roesti', 'XI DPIB 1', 'Perempuan', '0085251181', '3204324408080008', '3204322805150019', 'Bandung', '2008-08-04', 'Islam', 'KP. SUKAJADI', '6', '12', 'Jelekong', 'Baleendah', 'Sepeda motor', 'Tidak', '', 'Ya', 'Siswa Miskin/Rentan Miskin', 'SMPN 2 BOJONGSOANG', 'DARTO ROSADI', '3204320308650005', '1965', 'SMP / sederajat', 'Buruh', 'Rp. 500,000 - Rp. 999,999', 'Titin Jamidi', '3204325609720003', '1972', 'SMP / sederajat', 'Pedagang Kecil', 'Kurang dari Rp. 500,000', '', NULL),
(370, 'Annisa Wulandari Rusdiana', 'XI DPIB 1', 'Perempuan', '0081686910', '3204126511080002', '3204322305220012', 'Bandung', '2008-11-25', 'Islam', 'KP. JELEKONG NO.25', '1', '3', 'Jelekong', 'Baleendah', 'Angkutan umum/bus/pete-pete', 'Tidak', '', 'Tidak', '', 'SMPN 1 BALEENDAH', 'Muchamad Rusdan', '3204321612840001', '1984', 'S2', 'Karyawan Swasta', 'Rp. 1,000,000 - Rp. 1,999,999', 'Tina Mardiana', '3204125704860002', '1986', 'SMA / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(371, 'Ardyta Mutia Rachman', 'XI DPIB 1', 'Perempuan', '0081493596', '3204095810080001', '3204120811150015', 'Bandung', '2008-10-13', 'Islam', 'KP. MANGGA DUA no 24', '3', '1', 'Sukapura', 'Dayeuhkolot', 'Angkutan umum/bus/pete-pete', 'Tidak', '', 'Ya', 'Siswa Miskin/Rentan Miskin', 'SMP TELKOM BANDUNG', 'Handi Rachman', '3204090601850003', '1985', 'SMA / sederajat', 'Wiraswasta', 'Kurang dari Rp. 500,000', 'Fitriyah Yulianti', '3204094107810002', '1981', 'SMA / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(372, 'AULIYANI RAYA TATIH SRI PANGARTI', 'XI DPIB 1', 'Perempuan', '0085801692', '3202106609080001', '3203100707150002', 'SUKABUMI', '2008-09-26', 'Islam', 'Komp. Bumi Sari Indah 1 blok i no 26', '4', '17', 'Manggahang', 'Baleendah', 'Angkutan umum/bus/pete-pete', 'Tidak', '', 'Tidak', '', 'MTsN 1 Bandung', 'ADE RAHMAT', '3203100707150002', '1974', 'SMA / sederajat', 'Sudah Meninggal', 'Rp. 2,000,000 - Rp. 4,999,999', 'PIPIT YULIA PITRI', '3202106708790002', '1979', 'SMA / sederajat', 'Pedagang Kecil', 'Rp. 1,000,000 - Rp. 1,999,999', '', NULL),
(373, 'AZKA ZHARFAN NASYIDAHUDDIN', 'XI DPIB 1', 'Perempuan', '3090207179', '3204296007090003', '3204321612140034', 'BANDUNG', '2009-07-20', 'Islam', 'Komplek Perum Bumi Sari Indah I Blok G-17', '5', '20', 'Manggahang', 'Baleendah', 'Sepeda motor', 'Tidak', '', 'Tidak', '', 'MTsN 1 Bandung', 'IRSAD', '3204291010800021', '1980', 'D3', 'Karyawan Swasta', 'Rp. 2,000,000 - Rp. 4,999,999', 'CUCU ARYANI NURSOFIA', '3204296007790012', '1979', 'S1', 'Tidak bekerja', 'Rp. 1,000,000 - Rp. 1,999,999', '', NULL),
(374, 'CLARISA RAFA AFIFAH', 'XI DPIB 1', 'Perempuan', '0093145702', '3204326506090005', '3204233103052044', 'BANDUNG', '2009-06-25', 'Islam', 'KP. GUGUNUNGAN', '5', '5', 'Jelekong', 'Baleendah', 'Angkutan umum/bus/pete-pete', 'Ya', '', 'Ya', '', 'SMP PLUS AL ISTIQOMAH', 'DADANG KUSNANDAR', '3204322208720001', '1972', 'SMA / sederajat', 'Buruh', 'Kurang dari Rp. 500,000', 'YANI ARPILIANI', '3204325404810002', '1981', 'SMP / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(375, 'DELVIA NUR YULIANINGSIH', 'XI DPIB 1', 'Perempuan', '0081185338', '3211205812080002', '3273141602210002', 'SUMEDANG', '2008-12-18', 'Islam', 'KAV BOJONGWARU PANUUSAN BLOK B', '3', '11', 'Malakasari', 'Baleendah', 'Angkutan umum/bus/pete-pete', 'Tidak', '', 'Ya', 'Yatim Piatu/Panti Asuhan/Panti Sosial', 'SMP BINA MULYA', 'DUDUN HANAPI', '', '1985', 'SMA / sederajat', 'Pedagang Kecil', 'Rp. 1,000,000 - Rp. 1,999,999', 'LIA NOVIALIS', '3211205511880001', '1988', 'SMP / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(376, 'FANNY NURMAYANTI', 'XI DPIB 1', 'Perempuan', '0097827064', '3204165805090004', '3204161504130022', 'BANDUNG', '2009-05-18', 'Islam', 'KP. CIPEUTEUY', '1', '12', 'Pinggirsari', 'Arjasari', 'Sepeda motor', 'Ya', '', 'Ya', '', 'SMPN 2 ARJASARI', 'DADAN JUHANA', '3204162801780001', '1978', 'SD / sederajat', 'Buruh', 'Rp. 1,000,000 - Rp. 1,999,999', 'IMAS JUANINGSIH', '3204164101800009', '1980', 'SMP / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(377, 'Fathir Muhammad Salam', 'XI DPIB 1', 'Laki-laki', '0089497594', '3204132608080005', '3204130807180001', 'Cimahi', '2008-08-26', 'Islam', 'JL. PANGRANGO TIMUR IV No.6 DAMARMAS', '2', '14', 'Tarajusari', 'Banjaran', 'Angkutan umum/bus/pete-pete', 'Tidak', '', 'Ya', 'Siswa Miskin/Rentan Miskin', 'SMPN 1 BANJARAN', 'RIKRIK ACHMAD PUJARIKSA', '3204132503720006', '1972', 'D3', 'Karyawan Swasta', 'Rp. 2,000,000 - Rp. 4,999,999', 'Kania Endah', '3204135310710002', '1971', 'SMA / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(378, 'Fitria Zafira Rahma', 'XI DPIB 1', 'Perempuan', '0082789310', '3204084208080005', '3204320505150033', 'Bandung', '2008-08-02', 'Islam', 'KP. SINDANGSARI No. Rumah 31', '5', '16', 'Manggahang', 'Baleendah', 'Ojek', 'Ya', '', 'Ya', '', 'SMP PLUS AL ISTIQOMAH', 'Setiawan', '3204080301750008', '1975', 'SMP / sederajat', 'Buruh', 'Rp. 500,000 - Rp. 999,999', 'Wiwin', '3204085503810007', '1981', 'SMP / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(379, 'Hafidh Nur Aziz', 'XI DPIB 1', 'Laki-laki', '0094144835', '3204321511090007', '3204320204050542', 'Bandung', '2009-11-15', 'Islam', 'KP. CIPICUNG', '6', '2', 'Baleendah', 'Baleendah', 'Angkutan umum/bus/pete-pete', 'Ya', 'PVJFNM', 'Ya', '', 'SMPN 2 BALEENDAH', 'AGUS KOSWARA', '3204320808810007', '1981', 'SMP / sederajat', 'Buruh', 'Rp. 500,000 - Rp. 999,999', 'Ai Rohaeni', '3204326104820005', '1982', 'SMP / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(380, 'Hamdan Rizqi', 'XI DPIB 1', 'Laki-laki', '0095483544', '3204320310090011', '3204320104058713', 'Bandung', '2009-03-07', 'Islam', 'KP. SINDANGSARI', '2', '16', 'Manggahang', 'Baleendah', 'Jalan kaki', 'Tidak', '', 'Tidak', '', 'SMP MUTIARA SANDI', 'ADE', '3204321512820001', '1982', 'SD / sederajat', 'Wiraswasta', 'Rp. 2,000,000 - Rp. 4,999,999', 'Mimin', '3204326512840003', '1984', 'SD / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(381, 'Hanifah Nurzajilah', 'XI DPIB 1', 'Perempuan', '0097314431', '3204325807090009', '3204323003110011', 'Bandung', '2009-07-18', 'Islam', 'KP. BABAKAN HALTEU', '6', '1', 'Wargamekar', 'Baleendah', 'Angkutan umum/bus/pete-pete', 'Ya', '', 'Ya', '', 'SMP BPPI BALEENDAH', 'Yoga Nugraha', '3204320904730028', '1973', 'D3', 'Buruh', 'Rp. 2,000,000 - Rp. 4,999,999', 'Ani Maryani', '3204324308770028', '1977', 'SMA / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(382, 'Indra Prakasa', 'XI DPIB 1', 'Laki-laki', '0089684769', '3204322108080007', '3204322111120130', 'Bandung', '2008-08-21', 'Islam', 'KP. GIRIHARJA', '1', '1', 'Jelekong', 'Baleendah', 'Sepeda motor', 'Tidak', '', 'Tidak', '', 'SMPN 2 BALEENDAH', 'ZAHEDI RADEN', '3204322209720001', '1972', 'S1', 'PNS/TNI/Polri', 'Rp. 2,000,000 - Rp. 4,999,999', 'Dede Sona', '3204325306730006', '1973', 'SMA / sederajat', 'Wiraswasta', 'Rp. 2,000,000 - Rp. 4,999,999', '', NULL),
(383, 'MEISYA ALIFATUNNISA', 'XI DPIB 1', 'Perempuan', '3096666607', '3204325905090001', '3204321408120017', 'Bandung', '2009-05-19', 'Islam', 'Bumi Sari Indah 2 Blok V no.51', '2', '22', 'Manggahang', 'Baleendah', 'Sepeda motor', 'Tidak', '', 'Tidak', '', 'MTsN 1 Bandung', 'Acep Nico Rodiana', '3204322908790002', '1979', 'SMP / sederajat', 'Karyawan Swasta', 'Rp. 1,000,000 - Rp. 1,999,999', 'Dian Siti Choiriyah', '3204324312850001', '1985', 'SMP / sederajat', 'Tidak bekerja', 'Rp. 1,000,000 - Rp. 1,999,999', '', NULL),
(384, 'MELATI PUTRI ASYIFA', 'XI DPIB 1', 'Perempuan', '0086460715', '3204326507080002', '3204321403060068', 'BANDUNG', '2008-07-25', 'Islam', 'KP. CIPICUNG', '4', '1', 'Manggahang', 'Baleendah', 'Angkutan umum/bus/pete-pete', 'Ya', '', 'Ya', '', 'SMPN 2 BALEENDAH', 'HANDI SAEPUDIN', '3204321108730022', '1973', 'SMA / sederajat', 'Buruh', 'Rp. 2,000,000 - Rp. 4,999,999', 'TITIN SUPRIATIN', '3204324606760031', '1976', 'SD / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(385, 'MILA YULIANA', 'XI DPIB 1', 'Perempuan', '0097108926', '3204326901090005', '3204321007080042', 'BANDUNG', '2009-01-29', 'Islam', 'Kp Sindangsari', '5', '16', 'Manggahang', 'Baleendah', 'Sepeda motor', 'Tidak', '', 'Tidak', '', 'MTs An-Nur', 'Iya Sukmara', '3204320909720025', '1972', 'SD / sederajat', 'Buruh', 'Kurang dari Rp. 500,000', 'YUSNIA WATTI', '3204324606760031', '1981', 'SD / sederajat', 'Buruh', 'Kurang dari Rp. 500,000', '', NULL),
(386, 'MOCHAMAD RAMDHAN ARROHMAN', 'XI DPIB 1', 'Laki-laki', '0084711576', '3204321809080011', '3204320803060036', 'BANDUNG', '2008-09-18', 'Islam', 'Kp. Neglasari', '3', '10', 'Manggahang', 'Baleendah', 'Sepeda', 'Tidak', '', 'Tidak', '', 'MTsN 1 Bandung', 'MOCHAMAD SETIAWAN', '3204320903700014', '1970', 'SMA / sederajat', 'Buruh', 'Rp. 1,000,000 - Rp. 1,999,999', 'CICIH KURNIASIH', '3204326309760001', '1976', 'SMP / sederajat', 'Tidak bekerja', 'Rp. 1,000,000 - Rp. 1,999,999', '', NULL),
(387, 'Moh Aldo Yusuf Pratama', 'XI DPIB 1', 'Laki-laki', '0095926925', '3204320302090008', '3204140106150009', 'Bandung', '2009-02-03', 'Islam', 'KOMP. TIRTA REGENCY BLOK U 34', '2', '16', 'Langonsari', 'Pameungpeuk', 'Angkutan umum/bus/pete-pete', 'Tidak', '', 'Tidak', '', 'SMPN 1 PAMEUNGPEUK', 'TANTAN SAHRUL HAYAT', '3204321508770002', '1977', 'D3', 'Karyawan Swasta', 'Rp. 2,000,000 - Rp. 4,999,999', 'Lilis Rahmawati', '3204326803810004', '1981', 'D3', 'Tidak bekerja', 'Rp. 1,000,000 - Rp. 1,999,999', '', NULL),
(388, 'MUHAMAD ZIKRI IRWANSYAH', 'XI DPIB 1', 'Laki-laki', '0086663991', '3204321812080001', '3204321009070035', 'BANDUNG', '2008-12-18', 'Islam', 'Kp. Kawungsari', '7', '15', 'Wargamekar', 'Baleendah', 'Angkutan umum/bus/pete-pete', 'Ya', '', 'Ya', '', 'MTsN 1 Bandung', 'Cecep Eri', '3204321209780020', '1978', 'SMA / sederajat', 'Buruh', 'Rp. 500,000 - Rp. 999,999', 'DIAN PERMATASARI', '3204325409800010', '1980', 'SMA / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(389, 'Muhammad Rifqi Abdul Rosyid', 'XI DPIB 1', 'Laki-laki', '0085007653', '3204321111080007', '3204323103055154', 'Bandung', '2008-11-11', 'Islam', 'KP. MEKARSARI', '2', '23', 'Baleendah', 'Baleendah', 'Sepeda motor', 'Tidak', '', 'Tidak', '', 'SMPN 2 BALEENDAH', 'Turma', '3204322304640001', '1964', 'SMP / sederajat', 'PNS/TNI/Polri', 'Rp. 2,000,000 - Rp. 4,999,999', 'Ismiatun', '3204325304690001', '1969', 'SMA / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(390, 'MUHAMMAD ZYAN AZARYA', 'XI DPIB 1', 'Laki-laki', '0091274880', '3204322601090007', '3204323003053207', 'BANDUNG', '2009-01-26', 'Islam', 'KP. NEGLASARI', '3', '11', 'Manggahang', 'Baleendah', 'Sepeda motor', 'Tidak', '', 'Ya', 'Siswa Miskin/Rentan Miskin', 'SMPN 2 BALEENDAH', 'Nendi Rustandi', '3204322201810010', '1981', 'SMA / sederajat', 'Pedagang Kecil', 'Rp. 500,000 - Rp. 999,999', 'MIRA NURMIATI', '3204325708850009', '1985', 'SMA / sederajat', 'Tidak bekerja', 'Rp. 1,000,000 - Rp. 1,999,999', '', NULL),
(391, 'NANI DESI PRATIWI', 'XI DPIB 1', 'Perempuan', '0099592750', '3204324404090013', '3204323103055013', 'Bandung', '2009-04-04', 'Islam', 'JL. PATROL VI NO.27', '11', '8', 'Baleendah', 'Baleendah', 'Angkutan umum/bus/pete-pete', 'Tidak', '', 'Tidak', '', 'SMPN 2 BALEENDAH', 'NGASIPAN', '3204321506630007', '1963', 'SMP / sederajat', 'PNS/TNI/Polri', 'Rp. 2,000,000 - Rp. 4,999,999', 'SUNARSIH', '3204325806680003', '1968', 'SMP / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(392, 'PITRI ANJANI', 'XI DPIB 1', 'Perempuan', '0083187600', '3204086510080001', '3204082802070003', 'Bandung', '2008-10-25', 'Islam', 'KP. CIJERUK', '3', '9', 'Bojongsari', 'Bojongsoang', 'Sepeda motor', 'Ya', '', 'Ya', '', 'SMP DAYA WARGA BAKTI BOJONGSOANG', 'APRI', '3204080101690055', '1969', 'SD / sederajat', 'Buruh', 'Rp. 500,000 - Rp. 999,999', 'Ai Hasanah', '3204084101710053', '1971', 'SD / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(393, 'PUTRI SUCIPTA FITRIYANI', 'XI DPIB 1', 'Perempuan', '0097025560', '3204295909090002', '3204293003057782', 'BANDUNG', '2009-09-19', 'Islam', 'KP. KARASAK', '1', '15', 'Bumiwangi', 'Ciparay', 'Angkutan umum/bus/pete-pete', 'Tidak', '', 'Tidak', '', 'SMP KP 1 BALEENDAH', 'Tono Sutono', '3204291907720001', '1972', 'SMA / sederajat', 'Buruh', 'Kurang dari Rp. 500,000', 'NINA KANIA', '3204294101750013', '1975', 'SMA / sederajat', 'Sudah Meninggal', 'Tidak Berpenghasilan', '', NULL),
(394, 'RIUGA D\'AYUNDA', 'XI DPIB 1', 'Laki-laki', '0083147462', '3204321412080004', '3204322809120115', 'BANDUNG', '2008-12-14', 'Islam', 'KOMPLEK BALEENDAH PERMAI BLOK E NO. 8', '10', '25', 'Baleendah', 'Baleendah', 'Sepeda motor', 'Tidak', '', 'Tidak', '', 'SMPN 2 BALEENDAH', 'Galih Gustamijaya', '3204320101800018', '1980', 'SMA / sederajat', 'Wiraswasta', 'Rp. 5,000,000 - Rp. 20,000,000', 'IMA MULYANI', '3204326410820001', '1982', 'SMA / sederajat', 'Lainnya', 'Tidak Berpenghasilan', '', NULL),
(395, 'SHEYZA MAULANI', 'XI DPIB 1', 'Perempuan', '0087833952', '3204087112080007', '3204080308170010', 'BANDUNG', '2008-12-31', 'Islam', 'KP. CIGEBAR', '3', '20', 'Bojongsari', 'Bojongsoang', 'Jalan kaki', 'Tidak', '', 'Ya', 'Siswa Miskin/Rentan Miskin', 'SMP DAYA WARGA BAKTI BOJONGSOANG', 'Yeyen Taufik', '3204080904860001', '7986', 'SMP / sederajat', 'Wiraswasta', 'Rp. 500,000 - Rp. 999,999', 'AAN ANISA', '3204084308830012', '1983', 'SMP / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(396, 'SYAKIRA TINDRA YUSRINA', 'XI DPIB 1', 'Perempuan', '0091965699', '3204296806090004', '3204292911120054', 'Bandung', '2009-06-28', 'Islam', 'JL. DARTA NO. 4 KP. GUNUNG LEUTIK', '1', '3', 'Gunungleutik', 'Ciparay', 'Angkutan umum/bus/pete-pete', 'Tidak', '', 'Tidak', '', 'SMPN 1 CIPARAY', 'Hendra Saepudin', '3204290909790004', '1979', 'SMA / sederajat', 'Karyawan Swasta', 'Rp. 1,000,000 - Rp. 1,999,999', 'TITIN KURNAETI', '3204295612840001', '1984', 'SMA / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL),
(397, 'ZHILAN NAILAN NI\'AM', 'XI DPIB 1', 'Perempuan', '0084091576', '3204291712080004', '3204292012120215', 'BANDUNG', '2008-12-17', 'Islam', 'KP. JONGOR', '1', '14', 'Serangmekar', 'Ciparay', 'Lainnya', 'Ya', '', 'Ya', '', 'SMP MUHAMMADIYAH 2 CIPARAY', 'DENI', '3204292405810003', '1981', 'SMA / sederajat', 'Buruh', 'Rp. 1,000,000 - Rp. 1,999,999', 'LELI SUSWATI', '3204294207850004', '1985', 'SMP / sederajat', 'Tidak bekerja', 'Tidak Berpenghasilan', '', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `siswa_staging`
--

CREATE TABLE `siswa_staging` (
  `id` int(11) NOT NULL,
  `siswa_id_original` int(11) NOT NULL,
  `nama_lengkap` varchar(255) NOT NULL,
  `kelas` varchar(100) NOT NULL,
  `jenis_kelamin` varchar(50) NOT NULL,
  `nisn` varchar(50) NOT NULL,
  `nik` varchar(50) NOT NULL,
  `nomor_kk` varchar(50) NOT NULL,
  `tempat_lahir` varchar(100) NOT NULL,
  `tanggal_lahir` date NOT NULL,
  `agama` varchar(50) NOT NULL,
  `alamat_jalan` text NOT NULL,
  `rt` varchar(10) NOT NULL,
  `rw` varchar(10) NOT NULL,
  `desa` varchar(100) NOT NULL,
  `kecamatan` varchar(100) NOT NULL,
  `alat_transportasi` varchar(100) NOT NULL,
  `penerima_kip` varchar(10) NOT NULL,
  `no_kip` varchar(50) DEFAULT NULL,
  `layak_pip` varchar(10) NOT NULL,
  `alasan_layak` text DEFAULT NULL,
  `asal_sekolah` varchar(255) NOT NULL,
  `nama_ayah` varchar(255) NOT NULL,
  `nik_ayah` varchar(50) NOT NULL,
  `tahun_lahir_ayah` year(4) NOT NULL,
  `pendidikan_ayah` varchar(100) NOT NULL,
  `pekerjaan_ayah` varchar(100) NOT NULL,
  `penghasilan_ayah` varchar(100) NOT NULL,
  `nama_ibu` varchar(255) NOT NULL,
  `nik_ibu` varchar(50) NOT NULL,
  `tahun_lahir_ibu` year(4) NOT NULL,
  `pendidikan_ibu` varchar(100) NOT NULL,
  `pekerjaan_ibu` varchar(100) NOT NULL,
  `penghasilan_ibu` varchar(100) NOT NULL,
  `berkas_akta_lahir` varchar(255) DEFAULT NULL,
  `berkas_kartu_keluarga` varchar(255) DEFAULT NULL,
  `berkas_ijazah_smp` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `edit_requests`
--
ALTER TABLE `edit_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_siswa_id` (`siswa_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indeks untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nisn` (`nisn`);

--
-- Indeks untuk tabel `siswa_staging`
--
ALTER TABLE `siswa_staging`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `edit_requests`
--
ALTER TABLE `edit_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT untuk tabel `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=398;

--
-- AUTO_INCREMENT untuk tabel `siswa_staging`
--
ALTER TABLE `siswa_staging`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

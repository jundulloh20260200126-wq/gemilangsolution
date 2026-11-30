-- phpMyAdmin SQL Dump
-- version 5.1.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:8889
-- Waktu pembuatan: 26 Nov 2026 pada 00.01
-- Versi server: 5.7.24
-- Versi PHP: 8.3.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `isp_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `karyawan`
--

CREATE TABLE `karyawan` (
  `id_karyawan` int(11) NOT NULL,
  `nama_karyawan` varchar(30) NOT NULL,
  `jobdesk` varchar(15) NOT NULL,
  `jk` varchar(20) NOT NULL,
  `kontak` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data untuk tabel `karyawan`
--

INSERT INTO `karyawan` (`id_karyawan`, `nama_karyawan`, `jobdesk`, `jk`, `kontak`) VALUES
(140001, 'Adrian', 'teknisi', 'L', '081100000002'),
(140002, 'saiful', 'teknisi', 'L', '0832010122232'),
(140003, 'jun', 'multi', 'L', '089516149308'),
(140004, 'eko', 'operator', 'L', '084102042723'),
(140005, 'rita', 'admin', 'P', '083131422228'),
(140006, 'ningrum', 'cs', 'P', '082390416070'),
(140007, 'akena', 'marketing', 'P', '084320237747'),
(140009, 'maeta', 'marketing', 'P', '85277144417');

-- --------------------------------------------------------

--
-- Struktur dari tabel `network`
--

CREATE TABLE `network` (
  `id_line` int(11) NOT NULL,
  `id_paket` int(6) NOT NULL,
  `nama_line` varchar(30) NOT NULL,
  `jml_node` int(11) NOT NULL,
  `jml_connection` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data untuk tabel `network`
--

INSERT INTO `network` (`id_line`, `id_paket`, `nama_line`, `jml_node`, `jml_connection`) VALUES
(120001, 100001, 'line 1 fo', 12, 2),
(120002, 100002, 'line 2 fo', 12, 3),
(120003, 100003, 'line 3 fo', 12, 4),
(120004, 100004, 'line 4 enterprise', 5, 3),
(120005, 100005, 'line 1 wfn', 32, 1),
(120006, 100006, 'line 2 wfn', 32, 3),
(120007, 100007, 'line 3 wfn', 24, 3),
(120008, 100008, 'line 4 wfn', 12, 4),
(120009, 100009, 'line 5 G fo', 4, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `paket`
--

CREATE TABLE `paket` (
  `id_paket` int(11) NOT NULL,
  `nama_paket` varchar(40) CHARACTER SET utf8 NOT NULL,
  `speed` int(5) NOT NULL,
  `tipe` varchar(30) CHARACTER SET utf8 NOT NULL,
  `harga` int(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `paket`
--

INSERT INTO `paket` (`id_paket`, `nama_paket`, `speed`, `tipe`, `harga`) VALUES
(100001, 'fo lite', 100, 'fiber optik', 200000),
(100002, 'fo plus', 250, 'fiber optik', 450000),
(100003, 'fo pro', 500, 'fiber optik', 875000),
(100004, 'fo enterprise', 1000, 'fiber optik', 1200000),
(100005, 'wfn lite', 30, 'wireless fix network', 150000),
(100006, 'wfn lite 2', 50, 'wireless fix network', 250000),
(100007, 'wfn plus', 150, 'wireless fix network', 400000),
(100008, 'wfn pro', 250, 'wireless fix network', 650000),
(100009, 'fo 5 Gb', 5000, 'fiber optik 4 core', 3500000);

-- --------------------------------------------------------

--
-- Struktur dari tabel `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id_pelanggan` int(11) NOT NULL,
  `nama_pelanggan` varchar(30) NOT NULL,
  `kontak` varchar(15) NOT NULL,
  `alamat` varchar(80) NOT NULL,
  `email` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf32;

--
-- Dumping data untuk tabel `pelanggan`
--

INSERT INTO `pelanggan` (`id_pelanggan`, `nama_pelanggan`, `kontak`, `alamat`, `email`) VALUES
(110001, 'kiki', '081169149144', 'Tarakan RT 01 RW05', 'k0231@hamail.com'),
(110002, 'fita', '081122639754', 'perum ordal no 102', 'arfita003@hamail.com'),
(110003, 'karto', '081146787281', 'Tirta permai no 12', 'karto0210@hamail.com'),
(110004, 'giri', '081104755099', 'Kiringan RT 08 RW 12', 'giyu99@hamail.com'),
(110005, 'tirta', '081168277651', 'Tirta permai office 01', 'tirtamail@hamail.com'),
(110006, 'aria', '081186532977', 'Pojok kanan RT 03 RW 11', 'ariari0909@hamail.com'),
(110007, 'zulaiha', '081152298284', 'perum ordal no 12a', 'zula0203@hamail.com'),
(110008, 'dira', '081133450653', 'Crystal palace no 2', 'indira0001@hamail.com'),
(110009, 'tomo', '081167400453', 'Batu muria RT 04 RW 20', 'tutomo77@hamail.com'),
(110010, 'cv. Intan permata', '081185298032', 'jl.mutar no 10', 'admin@intanpermata.co.id'),
(110011, 'cv. Global sinergi', '081110228527', 'jl.lurus no 2', 'admin_pcsh@globalsine.co.id'),
(110012, 'pt. tumpang tindih', '081162916020', 'jl.pantangan no 9', 'operator_admin@tumpangtindih.com'),
(110013, 'tukiman', '081179912062', 'perkebunan teh no 2', 'tukimansaliman@hamail.com'),
(110014, 'lilis', '081104287409', 'perkebunan teh no 4', 'lilisto8092@hamail.com'),
(110015, 'putra', '081157517269', 'perkebunan teh no 7', 'putrainja89@hamail.com'),
(110016, 'hardian', '081187390310', 'perkebunan teh no 10', 'haduar909@hamail.com'),
(110017, 'sabrina', '081100985271', 'kandang ayam desa simangu', 'brinna321@hamail.com'),
(110018, 'viviana', '081184409804', 'mitra bakrey dsn meriah', 'vvnana421@hamail.com'),
(110019, 'mahmud', '081188919862', 'pemancingan muda jaya dsn higa', 'mamahmuda@hamail.com'),
(110020, 'bagas', '081112145986', 'dsn Luput RT 02 RW 11', 'gasgus004@hamail.com'),
(110021, 'warni', '081180491344', 'dsn Luput RT 03 RW 11', 'warni90816@hamail.com'),
(110022, 'opet', '081111023999', 'dsn Empang no 4', 'petopet00@hamail.com'),
(110023, 'cici', '081192312673', 'Studio Amanah ', 'cicilalang11@hamail.com'),
(110024, 'pt. megatek almindo', '080069000001', 'kawasan industri no 101', 'administrator@megatek.co.id');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int(11) NOT NULL,
  `tgl` date NOT NULL,
  `id_pelanggan` int(6) NOT NULL,
  `id_paket` int(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data untuk tabel `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `tgl`, `id_pelanggan`, `id_paket`) VALUES
(130001, '2024-01-08', 110001, 100001),
(130002, '2024-01-25', 110002, 100001),
(130003, '2024-01-29', 110003, 100002),
(130004, '2024-02-01', 110004, 100002),
(130005, '2024-02-19', 110005, 100002),
(130006, '2024-03-29', 110006, 100003),
(130007, '2024-04-03', 110007, 100003),
(130008, '2024-04-23', 110008, 100003),
(130009, '2024-05-20', 110009, 100003),
(130010, '2024-05-24', 110010, 100004),
(130011, '2024-05-28', 110011, 100004),
(130012, '2024-06-03', 110012, 100004),
(130013, '2024-06-07', 110013, 100005),
(130014, '2024-06-18', 110014, 100006),
(130015, '2024-06-21', 110015, 100006),
(130016, '2024-06-27', 110016, 100006),
(130017, '2024-07-08', 110017, 100007),
(130018, '2024-07-10', 110018, 100007),
(130019, '2024-08-05', 110019, 100007),
(130020, '2024-08-20', 110020, 100008),
(130021, '2024-10-31', 110021, 100008),
(130022, '2024-11-14', 110022, 100008),
(130023, '2024-12-23', 110023, 100008);

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `karyawan`
--
ALTER TABLE `karyawan`
  ADD PRIMARY KEY (`id_karyawan`);

--
-- Indeks untuk tabel `network`
--
ALTER TABLE `network`
  ADD PRIMARY KEY (`id_line`),
  ADD KEY `id_paket` (`id_paket`);

--
-- Indeks untuk tabel `paket`
--
ALTER TABLE `paket`
  ADD PRIMARY KEY (`id_paket`);

--
-- Indeks untuk tabel `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`);

--
-- Indeks untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `id_paket` (`id_paket`),
  ADD KEY `id_pelanggan` (`id_pelanggan`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `karyawan`
--
ALTER TABLE `karyawan`
  MODIFY `id_karyawan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=140010;

--
-- AUTO_INCREMENT untuk tabel `network`
--
ALTER TABLE `network`
  MODIFY `id_line` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=120010;

--
-- AUTO_INCREMENT untuk tabel `paket`
--
ALTER TABLE `paket`
  MODIFY `id_paket` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=100010;

--
-- AUTO_INCREMENT untuk tabel `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id_pelanggan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=110026;

--
-- AUTO_INCREMENT untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=130026;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `network`
--
ALTER TABLE `network`
  ADD CONSTRAINT `network_ibfk_1` FOREIGN KEY (`id_paket`) REFERENCES `paket` (`id_paket`);

--
-- Ketidakleluasaan untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`id_paket`) REFERENCES `paket` (`id_paket`),
  ADD CONSTRAINT `transaksi_ibfk_2` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

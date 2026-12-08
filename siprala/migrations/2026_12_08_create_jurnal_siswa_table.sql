-- Migration: Membuat tabel jurnal_siswa untuk menyimpan jurnal kegiatan harian siswa PKL
-- Dijalankan pada: 2026-12-08

CREATE TABLE IF NOT EXISTS `jurnal_siswa` (
  `id_jurnal` int(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `uraian_pekerjaan` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_jurnal`),
  KEY `idx_jurnal_siswa_tanggal` (`id_siswa`, `tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

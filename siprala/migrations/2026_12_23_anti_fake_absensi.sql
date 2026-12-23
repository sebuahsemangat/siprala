-- Migrasi anti fake GPS + validasi tanggal foto absensi siswa SIPRALA
-- Jalankan SEKALI di phpMyAdmin (database siprala) sebelum/sesudah upload
-- file PHP baru. Server tetap jalan kalau migrasi belum dijalankan,
-- tetapi tanda terdeteksi & deteksi foto duplikat baru aktif setelah ini.

ALTER TABLE absensi
    ADD COLUMN foto_hash VARCHAR(64) NULL DEFAULT NULL AFTER foto_bukti,
    ADD COLUMN keterangan_terdeteksi TEXT NULL DEFAULT NULL AFTER keterangan,
    ADD INDEX idx_absensi_foto_hash (foto_hash);

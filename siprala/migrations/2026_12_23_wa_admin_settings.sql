-- Pengaturan nomor WhatsApp admin untuk permintaan reset password siswa.
-- Jalankan SEKALI di phpMyAdmin. Nilai awal = nomor yang selama ini
-- tertulis langsung di index.php, jadi perilaku tidak berubah sampai
-- admin mengubahnya lewat halaman Pengaturan.
ALTER TABLE settings
    ADD COLUMN wa_admin VARCHAR(20) NOT NULL DEFAULT '6282214820486' AFTER nama_kepsek;

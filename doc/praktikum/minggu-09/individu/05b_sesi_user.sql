-- 5.2-5.3 SESI BARU sebagai user biasa:  mysql -ufahad_user -p -h 127.0.0.1
USE kb_p5;
-- Gambar 22
SELECT USER(), CURRENT_USER(), CURRENT_ROLE();
SELECT id, nama_item, kategori, jumlah FROM tbl_latihan_4342501012;
-- Gambar 23 (dua ERROR 1142 = evidence)
DELETE FROM tbl_latihan_4342501012 WHERE id = 2;
SELECT COUNT(*) AS jumlah_baris FROM tbl_latihan_4342501012 WHERE id = 2;
INSERT INTO audit_logs (event_type, result) VALUES ('FAKE_EVENT', 'SUCCESS');

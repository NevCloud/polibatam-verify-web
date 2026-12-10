-- 6. SESI fahad_user. Gambar 26
USE kb_p5;
SELECT USER(), CURRENT_USER();
UPDATE tbl_latihan_4342501012 SET jumlah = 10 WHERE id = 2;
SELECT id, nama_item, jumlah FROM tbl_latihan_4342501012;

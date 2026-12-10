-- 00. RESET (jalankan sebagai root) -- hapus sisa latihan sebelumnya supaya audit_id mulai dari 1
-- Login: mysql -uroot -p --protocol=MEMORY
DROP TABLE IF EXISTS polibatam_verify.tbl_latihan_4342501012;   -- versi lama (trigger ikut terhapus)
USE kb_p5;
DROP TRIGGER IF EXISTS trg_latihan_4342501012_after_update;
DROP TABLE IF EXISTS tbl_latihan_4342501012, audit_logs, p9_users;
DROP USER IF EXISTS 'p9_app'@'127.0.0.1', 'fahad_user'@'127.0.0.1';
DROP ROLE IF EXISTS 'fahad_role_viewer', 'fahad_role_editor';

-- M10 evidence tim (polibatam_verify). Jalankan sebagai pv_dba atau root. Hanya SELECT/SHOW, tanpa perubahan data.
USE polibatam_verify;
-- T1 akun DB runtime teridentifikasi & audit login
SELECT user, host, plugin, authentication_string = '' AS tanpa_password, account_locked, User_attributes
FROM mysql.user WHERE user LIKE 'pv\_%' OR user = 'root' ORDER BY user;
SELECT kanal, hasil, alasan, COUNT(*) AS jumlah FROM audit_logs WHERE aksi = 'login' GROUP BY kanal, hasil, alasan ORDER BY kanal, hasil;
-- T2 authorization: data tidak berubah + audit akses_ditolak
SELECT kode_referensi, status, updated_at FROM tagihans WHERE kode_referensi = 'TG-UJI-0003';
SELECT id, user_id, role, kanal, aksi, hasil, alasan, ip_address, created_at FROM audit_logs WHERE aksi = 'akses_ditolak' ORDER BY id DESC LIMIT 3;
-- T3 privilege akun aplikasi
SHOW GRANTS FOR 'pv_app'@'127.0.0.1';
SELECT privilege_type, COUNT(*) AS jumlah_tabel FROM information_schema.table_privileges WHERE grantee = '''pv_app''@''127.0.0.1''' GROUP BY privilege_type;
SELECT table_name, GROUP_CONCAT(privilege_type) AS hak FROM information_schema.table_privileges
WHERE grantee = '''pv_app''@''127.0.0.1''' AND privilege_type = 'DELETE' GROUP BY table_name;
SHOW GRANTS FOR 'pv_report'@'127.0.0.1';
SHOW GRANTS FOR 'pv_test'@'127.0.0.1';
-- T5 data sensitif di catatan debug Telescope (hanya hitung, tanpa isi)
SELECT type, COUNT(*) AS entri FROM telescope_entries GROUP BY type ORDER BY entri DESC;
SELECT COUNT(*) AS entri_dengan_nik_utuh, MIN(created_at) AS pertama, MAX(created_at) AS terakhir,
       SUM(CAST(JSON_EXTRACT(content, '$.response') AS CHAR) REGEXP '"nik": ?"[0-9]{16}') AS di_response,
       SUM(CAST(JSON_EXTRACT(content, '$.session') AS CHAR) REGEXP '[0-9]{16}') AS di_session,
       SUM(JSON_UNQUOTE(JSON_EXTRACT(content, '$.payload.nik')) REGEXP '^[0-9]{16}$') AS di_payload
FROM telescope_entries WHERE type = 'request' AND content REGEXP '"nik":"[0-9]{16}"';
SELECT id, LEFT(nik_terenkripsi, 20) AS cipher_awal, LEFT(nik_hash, 12) AS hash_awal FROM pendaftarans WHERE nik_terenkripsi IS NOT NULL LIMIT 2;
-- T6 audit trail: 5W + integritas
SELECT id, user_id, role, kanal, aksi, entitas_type, entitas_id, hasil, alasan, ip_address, created_at, LEFT(hash, 12) AS hash
FROM audit_logs WHERE aksi IN ('akses_ditolak', 'verifikasi_pembayaran', 'login') ORDER BY id DESC LIMIT 5;
SELECT TRIGGER_NAME, EVENT_MANIPULATION FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = 'polibatam_verify' AND EVENT_OBJECT_TABLE = 'audit_logs';
SELECT COUNT(*) AS kolom_request_id FROM information_schema.columns WHERE table_schema = 'polibatam_verify' AND table_name = 'audit_logs' AND column_name = 'request_id';
-- T7 exposure
SELECT user, host FROM mysql.user ORDER BY user, host;
SELECT @@bind_address, @@port, @@skip_networking, @@skip_name_resolve, @@require_secure_transport, @@local_infile;
-- T8 backup
SHOW GRANTS FOR 'pv_backup'@'127.0.0.1';
SELECT MIN(create_time) AS restore_dibuat, COUNT(*) AS objek FROM information_schema.tables WHERE table_schema = 'polibatam_verify_restore';
SELECT (SELECT COUNT(*) FROM polibatam_verify_restore.audit_logs) AS audit_di_restore, (SELECT COUNT(*) FROM polibatam_verify.audit_logs) AS audit_sekarang;

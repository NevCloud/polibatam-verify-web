-- M10 evidence basis data (sesi root:  mysql -uroot -p --protocol=MEMORY)
USE kb_p5;
-- A1-1 akun yang dipakai aplikasi latihan: teridentifikasi, berpassword, bukan anonymous
SELECT user, host, plugin, authentication_string = '' AS tanpa_password, account_locked
FROM mysql.user WHERE user IN ('p9_app', 'fahad_user', 'p5_viewer', '') ORDER BY user;
-- A1-2 audit login dari aplikasi latihan
SELECT audit_id, actor_id, actor_type, event_type, result, status_code, details->>'$.identifier' AS identifier, created_at
FROM audit_logs WHERE event_type IN ('LOGIN_SUCCESS', 'LOGIN_FAILED') AND route = '/login' ORDER BY audit_id;
-- A2 role user sebelum/sesudah percobaan forbidden + audit DENIED
SELECT id, username, role FROM p9_users ORDER BY id;
SELECT audit_id, actor_id, event_type, action, object_id, result, status_code, route, created_at
FROM audit_logs WHERE result = 'DENIED' AND route IS NOT NULL AND route LIKE '/%' ORDER BY audit_id;
-- A3 privilege akun latihan
SHOW GRANTS FOR 'p9_app'@'127.0.0.1';
SHOW GRANTS FOR 'fahad_user'@'127.0.0.1' USING 'fahad_role_editor';
SHOW GRANTS FOR 'p5_viewer'@'localhost';
-- A5 field sensitif (metadata, TANPA isi)
SELECT column_name, data_type, character_maximum_length
FROM information_schema.columns WHERE table_schema = 'kb_p5' AND table_name = 'customers' ORDER BY ordinal_position;
SELECT COUNT(*) AS baris, SUM(password_demo IS NOT NULL) AS password_plaintext_terisi,
       SUM(identity_no IS NOT NULL) AS identity_plaintext_terisi, SUM(identity_cipher IS NOT NULL) AS identity_cipher_terisi
FROM customers;
SELECT grantee, table_name, privilege_type FROM information_schema.table_privileges
WHERE table_schema = 'kb_p5' AND table_name IN ('customers', 'audit_logs') ORDER BY table_name;
-- A6 tiga event audit latihan (M9)
SELECT audit_id, actor_id AS who, event_type AS what, created_at AS `when`,
       CONCAT_WS('#', object_type, object_id) AS `where`, result, status_code, request_id
FROM audit_logs WHERE audit_id IN (9, 12, 14, 22);
SELECT TRIGGER_SCHEMA, TRIGGER_NAME FROM information_schema.TRIGGERS WHERE EVENT_OBJECT_TABLE = 'audit_logs' ORDER BY TRIGGER_SCHEMA;
SELECT details FROM audit_logs WHERE audit_id = 22;
-- A7 account-host mapping + jalur jaringan
SELECT user, host, account_locked FROM mysql.user WHERE user IN ('p9_app', 'fahad_user', 'p5_viewer', 'fahad_role_editor', 'fahad_role_viewer') ORDER BY user;
SELECT @@bind_address, @@port, @@skip_networking, @@skip_name_resolve, @@require_secure_transport;
-- A10 checklist baseline: kebijakan akun & password
SELECT user, host, password_lifetime, User_attributes FROM mysql.user WHERE user IN ('p9_app', 'fahad_user', 'p5_viewer') ORDER BY user;
SHOW VARIABLES WHERE Variable_name IN ('validate_password.policy', 'validate_password.length', 'default_password_lifetime');
SELECT customer_id, password_salt_demo, LEFT(password_hash_demo, 12) AS hash_tanpa_salt_awal FROM customers;
-- A10 item kedua: mode enkripsi kolom *_cipher
SELECT @@block_encryption_mode;
SELECT customer_id, LENGTH(identity_cipher) AS panjang_cipher, LENGTH(credit_card_cipher) AS panjang_cc FROM customers;
-- A4 akun yang dipakai sesi praktikum ini
SELECT CURRENT_USER(), USER();

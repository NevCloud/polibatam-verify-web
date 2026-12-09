-- 2. LOGIN BERHASIL & GAGAL (sesi root, simulasi application layer)
USE kb_p5;
-- Gambar 6: ganti <password demo Ayu> dengan password demo Ayu dari modul P5 (SAMARKAN di screenshot)
SELECT customer_id, name, email FROM customers
WHERE email = 'ayu@example.test'
  AND password_salted_hash_demo = SHA2(CONCAT(password_salt_demo, '<password demo Ayu>'), 256);
-- Gambar 7
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address)
VALUES ('1', 'customer', 'LOGIN_SUCCESS', 'LOGIN', 'customers', '1', 'simulasi/login', 'POST',
  'SUCCESS', 200, 'req-mfa-0002', '127.0.0.1');
SELECT audit_id, actor_id, actor_type, event_type, result, status_code, request_id, details
FROM audit_logs WHERE event_type = 'LOGIN_SUCCESS';
-- Gambar 8: password dummy yang sengaja salah
SELECT customer_id, name, email FROM customers
WHERE email = 'bima@example.test'
  AND password_salted_hash_demo = SHA2(CONCAT(password_salt_demo, 'salahDummy123'), 256);
-- Gambar 9
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, route, method,
  result, status_code, request_id, ip_address, details)
VALUES (NULL, 'unknown_or_unverified', 'LOGIN_FAILED', 'LOGIN', 'simulasi/login', 'POST',
  'FAILURE', 401, 'req-mfa-0003', '127.0.0.1',
  JSON_OBJECT('identifier_samaran', 'bi***@example.test', 'alasan', 'kredensial_tidak_valid'));
SELECT audit_id, actor_id, actor_type, event_type, result, status_code, details
FROM audit_logs WHERE event_type = 'LOGIN_FAILED';
-- Gambar 10
SELECT audit_id, actor_id, actor_type, event_type, result, status_code, created_at
FROM audit_logs WHERE event_type IN ('LOGIN_SUCCESS', 'LOGIN_FAILED') ORDER BY audit_id;
-- Gambar 11
SELECT audit_id, event_type,
       LOWER(CONCAT_WS('|', actor_id, route, request_id, CAST(details AS CHAR)))
         REGEXP 'password|pass|token|secret|salah' AS ada_secret
FROM audit_logs WHERE event_type IN ('LOGIN_SUCCESS', 'LOGIN_FAILED');

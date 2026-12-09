-- 1. TABEL AUDIT TERSTRUKTUR (sesi root)
USE kb_p5;
-- Gambar 1
CREATE TABLE audit_logs (
  audit_id    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id    VARCHAR(100) NULL,
  actor_type  VARCHAR(50)  NULL,
  event_type  VARCHAR(60)  NOT NULL,
  action      VARCHAR(60)  NULL,
  object_type VARCHAR(100) NULL,
  object_id   VARCHAR(100) NULL,
  route       VARCHAR(255) NULL,
  method      VARCHAR(10)  NULL,
  result      VARCHAR(30)  NOT NULL,
  status_code INT NULL,
  request_id  VARCHAR(100) NULL,
  ip_address  VARCHAR(45)  NULL,
  details     JSON NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- Gambar 2
DESCRIBE audit_logs;
-- Gambar 3
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address, details)
VALUES ('fahad_admin', 'admin', 'TEST_AUDIT', 'TEST_INSERT_MANUAL', 'audit_logs', 'TEST-4342501012',
  'mysql-cli/kb_p5', 'INSERT', 'SUCCESS', 200, 'req-mfa-0001', '127.0.0.1',
  JSON_OBJECT('catatan', 'uji pencatatan audit manual', 'sumber', 'mysql_cli'));
-- Gambar 4
SELECT audit_id, actor_id AS who, event_type AS what, created_at AS `when`,
       CONCAT(object_type, '#', object_id) AS `where`, result, status_code
FROM audit_logs WHERE event_type = 'TEST_AUDIT';
-- Gambar 5
SELECT audit_id, JSON_KEYS(details) AS kunci_details, details,
       LOWER(CAST(details AS CHAR)) REGEXP 'pass|token|secret|key' AS ada_secret
FROM audit_logs WHERE event_type = 'TEST_AUDIT';

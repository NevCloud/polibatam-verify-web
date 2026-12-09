-- Praktikum Minggu 09 · Individu 1 — Tabel audit terstruktur (jalankan sebagai root).
USE kb_p5;

-- 1. Tabel audit (struktur dari slide 5)
CREATE TABLE IF NOT EXISTS audit_logs (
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
  status_code INT          NULL,
  request_id  VARCHAR(100) NULL,
  ip_address  VARCHAR(45)  NULL,
  details     JSON         NULL,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- Pengguna aplikasi latihan (dipakai langkah 2, 4, 5). Password disimpan sebagai hash bcrypt.
CREATE TABLE IF NOT EXISTS p9_users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          VARCHAR(50)  NOT NULL
);

-- Hak akun aplikasi: audit hanya baca + tambah (tanpa UPDATE/DELETE).
GRANT SELECT, INSERT ON kb_p5.audit_logs TO 'p9_app'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE (role) ON kb_p5.p9_users TO 'p9_app'@'127.0.0.1';

-- 2. Satu record manual untuk event TEST_AUDIT
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
                        route, method, result, status_code, request_id, ip_address, details)
VALUES (CURRENT_USER(), 'database_account', 'TEST_AUDIT', 'MANUAL_INSERT', 'audit_logs', NULL,
        'mysql-cli', 'SQL', 'SUCCESS', NULL, CONCAT('manual-', UUID_SHORT()), '127.0.0.1',
        JSON_OBJECT('keterangan', 'uji record audit manual', 'praktikum', 'minggu-09'));

-- 3. Who-What-When-Where-Result
SELECT audit_id,
       CONCAT(actor_type, ':', actor_id)           AS who,
       CONCAT(event_type, ' / ', action)           AS what,
       created_at                                  AS `when`,
       CONCAT(ip_address, ' ', method, ' ', route) AS `where`,
       result
FROM audit_logs
WHERE event_type = 'TEST_AUDIT';

-- 4. Pastikan tidak ada secret di kolom details (hasil yang benar: 0 baris)
SELECT audit_id, details
FROM audit_logs
WHERE LOWER(CAST(details AS CHAR)) REGEXP 'password|passwd|token|secret|api_key|apikey|authorization|bearer';

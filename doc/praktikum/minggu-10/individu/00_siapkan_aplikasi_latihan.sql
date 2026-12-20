-- M10 persiapan (root): akun & tabel aplikasi latihan Minggu 09 (aplikasi-latihan/index.php)
-- Ganti <PASSWORD_P9_APP>; JANGAN tampilkan di screenshot.
USE kb_p5;
CREATE USER IF NOT EXISTS 'p9_app'@'127.0.0.1' IDENTIFIED BY '<PASSWORD_P9_APP>';
CREATE TABLE IF NOT EXISTS p9_users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          VARCHAR(50)  NOT NULL
);
GRANT SELECT, INSERT ON kb_p5.audit_logs TO 'p9_app'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE (role) ON kb_p5.p9_users TO 'p9_app'@'127.0.0.1';

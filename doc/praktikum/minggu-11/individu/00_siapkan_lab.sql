-- M11 persiapan (sesi root: mysql -uroot -p --protocol=MEMORY). Ganti <PASSWORD_P11_LAB>; JANGAN tampilkan di screenshot.
-- Database sama dengan praktikum sebelumnya (kb_p5). Tabel dummy sesuai modul.
USE kb_p5;
CREATE TABLE IF NOT EXISTS lab_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL
);
-- Kosongkan dulu agar skrip aman dijalankan ulang (data tetap 3 baris, id 1-3).
TRUNCATE TABLE lab_users;
INSERT INTO lab_users(name,email) VALUES
('Andi Demo','andi@example.test'),
('Budi Demo','budi@example.test'),
('Citra Demo','citra@example.test');

-- Akun aplikasi lab: hanya SELECT pada satu tabel (Langkah 10, least privilege)
CREATE USER IF NOT EXISTS 'p11_lab'@'127.0.0.1' IDENTIFIED BY 'cLNbdYdDj2RDBLVbA8zG-P9';
GRANT SELECT ON kb_p5.lab_users TO 'p11_lab'@'127.0.0.1';
SELECT * FROM lab_users;

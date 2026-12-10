-- Praktikum Minggu 09 · Langkah persiapan (jalankan sebagai root).
-- Akun MySQL khusus aplikasi latihan: hanya SELECT + INSERT pada audit_logs,
-- sehingga user aplikasi tidak dapat mengubah/menghapus jejak audit (prinsip slide 5).
-- Ganti <PASSWORD_P9_APP> dengan password Anda sendiri; JANGAN tampilkan di screenshot.

CREATE DATABASE IF NOT EXISTS kb_p5 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Host 127.0.0.1 (bukan localhost): server memakai skip_name_resolve=ON (temuan minggu 08).
CREATE USER IF NOT EXISTS 'p9_app'@'127.0.0.1' IDENTIFIED BY '<PASSWORD_P9_APP>';

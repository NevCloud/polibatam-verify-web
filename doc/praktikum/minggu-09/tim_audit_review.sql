-- Praktikum Minggu 09 · Tim — query evidence pada audit_logs proyek Polibatam Verify.
-- Jalankan sebagai pv_app (hanya SELECT). Waktu tersimpan UTC; kolom *_wib untuk dibaca.
USE polibatam_verify;

-- 2.1 Desain tabel audit & katalog event yang dipakai tim
SHOW CREATE TABLE audit_logs;
SELECT aksi, hasil, COUNT(*) AS jumlah FROM audit_logs GROUP BY aksi, hasil ORDER BY aksi, hasil;
SHOW GRANTS;   -- pv_app: hanya SELECT, INSERT pada audit_logs

-- 2.2 Login berhasil & gagal (aktor disajikan sebagai role#id, bukan email)
SELECT id, CONCAT(role, '#', user_id) AS aktor, aksi, hasil, alasan, ip_address, kanal,
       CONVERT_TZ(created_at, '+00:00', '+07:00') AS waktu_wib
FROM audit_logs WHERE aksi = 'login' ORDER BY id DESC LIMIT 2;

-- 2.3 CREATE/UPDATE/DELETE pada satu objek data master (ganti <ID_TRACK>)
SELECT id, CONCAT(role, '#', user_id) AS aktor, aksi, nilai_sebelum, nilai_sesudah,
       CONVERT_TZ(created_at, '+00:00', '+07:00') AS waktu_wib
FROM audit_logs WHERE entitas_type = 'track' AND entitas_id = <ID_TRACK> ORDER BY id;

-- 2.4 Perubahan role (aktor ≠ target)
SELECT id, CONCAT(role, '#', user_id) AS aktor, aksi, hasil, CONCAT(entitas_type, '#', entitas_id) AS target,
       nilai_sebelum, nilai_sesudah, CONVERT_TZ(created_at, '+00:00', '+07:00') AS waktu_wib
FROM audit_logs WHERE aksi = 'ubah_role' ORDER BY id DESC LIMIT 1;

-- 2.5 Unauthorized action (403)
SELECT id, CONCAT(role, '#', user_id) AS aktor, aksi, hasil, nilai_sesudah AS permintaan, alasan, ip_address,
       CONVERT_TZ(created_at, '+00:00', '+07:00') AS waktu_wib
FROM audit_logs WHERE hasil = 'ditolak' AND aksi = 'akses_ditolak' ORDER BY id DESC LIMIT 2;

-- 2.6 Rekonstruksi satu skenario bisnis: perjalanan satu pendaftaran (ganti <ID_PENDAFTARAN>)
SELECT a.id,
       CONVERT_TZ(a.created_at, '+00:00', '+07:00')                   AS `when`,
       CONCAT(COALESCE(a.role, 'sistem'), '#', COALESCE(a.user_id, '-')) AS who,
       a.aksi                                                          AS what,
       CONCAT(a.entitas_type, '#', a.entitas_id)                       AS objek,
       CONCAT(a.kanal, ' ', COALESCE(a.ip_address, '-'))               AS `where`,
       a.hasil                                                         AS result,
       a.nilai_sesudah, a.alasan
FROM audit_logs a
WHERE (a.entitas_type = 'pendaftaran' AND a.entitas_id = <ID_PENDAFTARAN>)
   OR (a.entitas_type = 'dokumen' AND a.entitas_id IN (SELECT id FROM dokumens WHERE pendaftaran_id = <ID_PENDAFTARAN>))
   OR (a.entitas_type = 'tagihan' AND a.entitas_id IN (SELECT id FROM tagihans WHERE pendaftaran_id = <ID_PENDAFTARAN>))
ORDER BY a.id;

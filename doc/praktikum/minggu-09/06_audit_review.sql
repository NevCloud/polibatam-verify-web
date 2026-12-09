-- Praktikum Minggu 09 · Individu 6 — Audit review (jalankan sebagai root atau akun baca audit).
-- Ganti ID_ACTOR dengan audit actor_id milik user Anda (lihat hasil langkah 2), dan ID_OBJEK
-- dengan object_id yang ingin direkonstruksi (mis. id user_NIM pada langkah 4–5).
USE kb_p5;

-- 1. Seluruh event milik satu actor
SELECT audit_id, actor_id, event_type, action, object_type, object_id, result, status_code, created_at
FROM audit_logs
WHERE actor_id = 'ID_ACTOR'
ORDER BY created_at DESC, audit_id DESC;

-- 2. Semua LOGIN_FAILED
SELECT audit_id, actor_id, ip_address, result, status_code, details, created_at
FROM audit_logs
WHERE event_type = 'LOGIN_FAILED'
ORDER BY created_at DESC, audit_id DESC;

-- 3. Seluruh event DENIED / UNAUTHORIZED_ACTION
SELECT audit_id, actor_id, action, object_type, object_id, status_code, route, created_at
FROM audit_logs
WHERE result = 'DENIED' OR event_type = 'UNAUTHORIZED_ACTION'
ORDER BY created_at DESC, audit_id DESC;

-- 4. Rekonstruksi urutan aktivitas satu object
SELECT audit_id, event_type, action, actor_id, result, status_code, details, created_at
FROM audit_logs
WHERE object_id = 'ID_OBJEK' AND object_type IN ('user', 'users')
ORDER BY created_at ASC, audit_id ASC;

-- Ringkasan untuk kesimpulan: jumlah event per jenis dan hasil
SELECT event_type, result, COUNT(*) AS jumlah
FROM audit_logs
GROUP BY event_type, result
ORDER BY event_type, result;

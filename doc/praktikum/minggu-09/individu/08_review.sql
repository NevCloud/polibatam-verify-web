-- 8. AUDIT REVIEW (sesi root)
USE kb_p5;
-- Gambar 29
SELECT audit_id, actor_id, event_type, action, object_type, object_id, result, created_at
FROM audit_logs WHERE actor_id = 'fahad_admin' ORDER BY created_at DESC, audit_id DESC;
-- Gambar 30
SELECT audit_id, actor_id, ip_address, result, status_code, details->>'$.identifier_samaran' AS identifier, created_at
FROM audit_logs WHERE event_type = 'LOGIN_FAILED' ORDER BY created_at DESC;
-- Gambar 31
SELECT audit_id, actor_id, action, object_type, object_id, status_code, created_at
FROM audit_logs WHERE result = 'DENIED' OR event_type = 'UNAUTHORIZED_ACTION' ORDER BY created_at DESC;
-- Gambar 32
SELECT audit_id, event_type, action, actor_id, actor_type, result, status_code, created_at
FROM audit_logs WHERE object_type = 'tbl_latihan_4342501012' AND object_id = '2' ORDER BY created_at, audit_id;
-- Gambar 33: rentang = 30 menit terakhir (ganti dengan jam praktikum bila perlu)
SELECT audit_id, actor_id, event_type, result, status_code, created_at
FROM audit_logs WHERE created_at BETWEEN NOW() - INTERVAL 30 MINUTE AND NOW() ORDER BY created_at, audit_id;

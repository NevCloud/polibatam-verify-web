-- 5.4 (kembali ke sesi root) Gambar 24
USE kb_p5;
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address, details)
VALUES ('fahad_user', 'user', 'UNAUTHORIZED_ACTION', 'DELETE_LATIHAN', 'tbl_latihan_4342501012', '2',
  'kb_p5/tbl_latihan_4342501012', 'DELETE', 'DENIED', 403, 'req-mfa-0009', '127.0.0.1',
  JSON_OBJECT('mysql_error', 1142, 'alasan', 'fahad_role_editor tidak punya privilege DELETE'));
SELECT audit_id, actor_id, event_type, action, object_id, result, status_code, details
FROM audit_logs WHERE event_type = 'UNAUTHORIZED_ACTION';

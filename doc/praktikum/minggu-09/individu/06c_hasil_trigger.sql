-- 6. (sesi root) Gambar 27
USE kb_p5;
SELECT audit_id, actor_id, actor_type, event_type, object_id,
       details->>'$.session_user' AS session_user, request_id, created_at
FROM audit_logs WHERE actor_type = 'database_account';

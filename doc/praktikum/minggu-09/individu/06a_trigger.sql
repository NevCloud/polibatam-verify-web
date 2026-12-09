-- 6. TRIGGER (pengayaan, sesi root). Gambar 25
-- Dicatat dua identitas: CURRENT_USER() (actor_id) dan USER() (details.session_user) untuk dibandingkan.
USE kb_p5;
CREATE TRIGGER trg_latihan_4342501012_after_update
AFTER UPDATE ON tbl_latihan_4342501012
FOR EACH ROW
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id, result, details)
VALUES (CURRENT_USER(), 'database_account', 'DATA_UPDATE', 'UPDATE_LATIHAN',
        'tbl_latihan_4342501012', NEW.id, 'SUCCESS',
        JSON_OBJECT('session_user', USER(), 'jumlah_lama', OLD.jumlah, 'jumlah_baru', NEW.jumlah));
SELECT TRIGGER_NAME, EVENT_MANIPULATION, ACTION_TIMING, DEFINER
FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = 'kb_p5';

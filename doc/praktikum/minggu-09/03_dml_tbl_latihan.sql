-- Praktikum Minggu 09 · Individu 3 — Audit DML pada tabel latihan di DB-PBL (jalankan sebagai root).
-- Ganti SEMUA "NIM_ANDA" dengan NIM Anda sebelum dijalankan (Find & Replace).
-- Tabel latihan BUKAN data penting nyata. Jejak audit ditulis ke kb_p5.audit_logs lewat trigger,
-- sehingga audit_logs milik aplikasi PBL (append-only + hash chain) tidak tersentuh.
USE polibatam_verify;

CREATE TABLE IF NOT EXISTS Tbl_Latihan_NIM_ANDA (
  id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama  VARCHAR(100) NOT NULL,
  nilai INT          NOT NULL
);

DROP TRIGGER IF EXISTS trg_latihan_NIM_ANDA_ai;
DROP TRIGGER IF EXISTS trg_latihan_NIM_ANDA_au;
DROP TRIGGER IF EXISTS trg_latihan_NIM_ANDA_ad;

CREATE TRIGGER trg_latihan_NIM_ANDA_ai AFTER INSERT ON Tbl_Latihan_NIM_ANDA FOR EACH ROW
  INSERT INTO kb_p5.audit_logs (actor_id, actor_type, event_type, action, object_type, object_id, result, details)
  VALUES (CURRENT_USER(), 'database_account', 'DATA_INSERT', 'CREATE_LATIHAN', 'Tbl_Latihan_NIM_ANDA', NEW.id, 'SUCCESS',
          JSON_OBJECT('session_user', USER()));

CREATE TRIGGER trg_latihan_NIM_ANDA_au AFTER UPDATE ON Tbl_Latihan_NIM_ANDA FOR EACH ROW
  INSERT INTO kb_p5.audit_logs (actor_id, actor_type, event_type, action, object_type, object_id, result, details)
  VALUES (CURRENT_USER(), 'database_account', 'DATA_UPDATE', 'UPDATE_LATIHAN', 'Tbl_Latihan_NIM_ANDA', NEW.id, 'SUCCESS',
          JSON_OBJECT('session_user', USER(), 'changed_fields', CONCAT_WS(',',
            IF(NOT (OLD.nama <=> NEW.nama), 'nama', NULL),
            IF(NOT (OLD.nilai <=> NEW.nilai), 'nilai', NULL))));

-- DELETE: identifier dicatat dari OLD sebelum baris hilang (slide 12).
CREATE TRIGGER trg_latihan_NIM_ANDA_ad AFTER DELETE ON Tbl_Latihan_NIM_ANDA FOR EACH ROW
  INSERT INTO kb_p5.audit_logs (actor_id, actor_type, event_type, action, object_type, object_id, result, details)
  VALUES (CURRENT_USER(), 'database_account', 'DATA_DELETE', 'DELETE_LATIHAN', 'Tbl_Latihan_NIM_ANDA', OLD.id, 'SUCCESS',
          JSON_OBJECT('session_user', USER()));

-- Satu INSERT, satu UPDATE, satu DELETE pada baris yang sama
INSERT INTO Tbl_Latihan_NIM_ANDA (nama, nilai) VALUES ('data latihan', 70);
SET @id = LAST_INSERT_ID();
UPDATE Tbl_Latihan_NIM_ANDA SET nilai = 85 WHERE id = @id;
DELETE FROM Tbl_Latihan_NIM_ANDA WHERE id = @id;

-- Audit trail berdasarkan object_id yang sama (urut waktu)
SELECT audit_id, event_type, action, actor_id, object_type, object_id, result, details, created_at
FROM kb_p5.audit_logs
WHERE object_type = 'Tbl_Latihan_NIM_ANDA' AND object_id = @id
ORDER BY audit_id;

-- Bukti nama tabel di server (lower_case_table_names)
SELECT TABLE_NAME FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'polibatam_verify' AND TABLE_NAME LIKE 'tbl_latihan%';

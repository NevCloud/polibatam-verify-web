-- 3. DML DATA PENTING (sesi root)
USE kb_p5;
-- Gambar 12
CREATE TABLE Tbl_Latihan_4342501012 (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama_item  VARCHAR(100) NOT NULL,
  kategori   VARCHAR(50)  NULL,
  jumlah     INT          NOT NULL DEFAULT 0,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
SHOW TABLES LIKE 'tbl_latihan%';
-- Gambar 13
INSERT INTO Tbl_Latihan_4342501012 (nama_item, kategori, jumlah) VALUES ('Map Plastik Dummy', 'ATK', 15);
SET @obj_id = LAST_INSERT_ID();
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address)
VALUES ('fahad_admin', 'admin', 'DATA_INSERT', 'CREATE_LATIHAN', 'tbl_latihan_4342501012', @obj_id,
  'kb_p5/tbl_latihan_4342501012', 'INSERT', 'SUCCESS', 201, 'req-mfa-0004', '127.0.0.1');
SELECT * FROM Tbl_Latihan_4342501012;
-- Gambar 14
UPDATE Tbl_Latihan_4342501012 SET jumlah = 30 WHERE id = 1;
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address, details)
VALUES ('fahad_admin', 'admin', 'DATA_UPDATE', 'UPDATE_LATIHAN', 'tbl_latihan_4342501012', '1',
  'kb_p5/tbl_latihan_4342501012', 'UPDATE', 'SUCCESS', 200, 'req-mfa-0005', '127.0.0.1',
  JSON_OBJECT('changed_fields', JSON_ARRAY('jumlah')));
SELECT * FROM Tbl_Latihan_4342501012;
-- Gambar 15
DELETE FROM Tbl_Latihan_4342501012 WHERE id = 1;
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address)
VALUES ('fahad_admin', 'admin', 'DATA_DELETE', 'DELETE_LATIHAN', 'tbl_latihan_4342501012', '1',
  'kb_p5/tbl_latihan_4342501012', 'DELETE', 'SUCCESS', 200, 'req-mfa-0006', '127.0.0.1');
SELECT * FROM Tbl_Latihan_4342501012;
-- Gambar 16
SELECT audit_id, event_type, action, actor_id, result, status_code, details, created_at
FROM audit_logs WHERE object_type = 'tbl_latihan_4342501012' AND object_id = '1'
ORDER BY created_at, audit_id;

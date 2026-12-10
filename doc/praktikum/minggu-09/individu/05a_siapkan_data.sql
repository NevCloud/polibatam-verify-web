-- 5.1 (sesi root) Gambar 21
USE kb_p5;
INSERT INTO Tbl_Latihan_4342501012 (nama_item, kategori, jumlah) VALUES ('Pulpen Dummy', 'ATK', 8);
SET @obj_id = LAST_INSERT_ID();
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address)
VALUES ('fahad_admin', 'admin', 'DATA_INSERT', 'CREATE_LATIHAN', 'tbl_latihan_4342501012', @obj_id,
  'kb_p5/tbl_latihan_4342501012', 'INSERT', 'SUCCESS', 201, 'req-mfa-0008', '127.0.0.1');
SELECT * FROM Tbl_Latihan_4342501012;

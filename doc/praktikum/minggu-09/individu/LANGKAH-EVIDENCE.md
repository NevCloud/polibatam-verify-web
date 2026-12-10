# Langkah Pengambilan Evidence — Praktikum Individu Minggu 09

Muhammad Fahad Arifin · 4342501012 · database `kb_p5`

Setiap `-- Gambar N` di berkas `.sql` folder ini sesuai dengan **Gambar N** di laporan. Untuk setiap gambar, salin blok SQL di bawah komentar tersebut ke terminal MySQL, tekan Enter, lalu ambil screenshot yang memuat **query dan hasilnya**. Gunakan Win+Shift+S, terminal dalam mode layar penuh, dan font yang cukup besar.

Hasil yang benar ada di folder [`hasil/`](hasil/). Bandingkan screenshot Anda dengan berkas di sana: `audit_id`, isi data, dan pesan error harus sama, hanya jam yang berbeda.

## 0. Persiapan (tanpa screenshot)

1. Jalankan Laragon, lalu pastikan MySQL berjalan.
2. Buka **Terminal A (root)**:
   ```
   mysql -uroot -p --protocol=MEMORY
   ```
   Ketik password root saat diminta (tidak terlihat di layar). Root tidak dapat login lewat TCP di server ini, jadi `--protocol=MEMORY` wajib dipakai.
3. Jalankan reset agar `audit_id` dimulai dari 1. Paste isi `00_reset.sql`, atau jalankan:
   ```
   source C:/laragon/www/polibatam-verify/doc/praktikum/minggu-09/individu/00_reset.sql
   ```
4. Siapkan password baru untuk `fahad_user`. Password harus lolos password policy: minimal 8 karakter dengan huruf besar, huruf kecil, angka, dan simbol. Jika tidak lolos, MySQL menjawab `ERROR 1819`. Error itu boleh dijadikan temuan tambahan, tetapi tidak wajib.
5. Siapkan password demo Ayu dari praktikum Minggu 5. Jangan pernah tampilkan password ini di screenshot tanpa disamarkan.

## Langkah 1 — `01_tabel_audit.sql` (Terminal A)

| Gambar | Yang di-paste | Yang harus terlihat |
|---|---|---|
| 1 | `CREATE TABLE audit_logs (...)` | `Query OK, 0 rows affected` |
| 2 | `DESCRIBE audit_logs;` | 15 kolom; `created_at` → `DEFAULT_GENERATED` |
| 3 | `INSERT ... TEST_AUDIT ...` | `Query OK, 1 row affected` |
| 4 | `SELECT ... AS who, ... AS what ...` | 1 baris: fahad_admin / TEST_AUDIT / jam / audit_logs#TEST-4342501012 / SUCCESS |
| 5 | `SELECT ... JSON_KEYS ...` | `["sumber", "catatan"]`, `ada_secret = 0` |

## Langkah 2 — `02_login.sql` (Terminal A)

| Gambar | Yang di-paste | Yang harus terlihat | Samarkan |
|---|---|---|---|
| 6 | `SELECT ... ayu@example.test ...` (ganti `<password demo Ayu>`) | 1 baris Ayu | **password Ayu di query** |
| 7 | `INSERT ... LOGIN_SUCCESS` + `SELECT` sesudahnya | audit_id 2, SUCCESS, 200 | – |
| 8 | `SELECT ... bima@example.test ... 'salahDummy123'` | `Empty set` | tidak perlu (password dummy palsu) |
| 9 | `INSERT ... LOGIN_FAILED` + `SELECT` | audit_id 3, actor NULL, `bi***@example.test` | – |
| 10 | `SELECT ... IN ('LOGIN_SUCCESS','LOGIN_FAILED')` | 2 baris, 200 dan 401 | – |
| 11 | `SELECT ... REGEXP 'password|...'` | `ada_secret = 0` dua baris | – |

## Langkah 3 — `03_dml.sql` (Terminal A)

| Gambar | Yang di-paste | Yang harus terlihat |
|---|---|---|
| 12 | `CREATE TABLE Tbl_Latihan_4342501012` + `SHOW TABLES LIKE 'tbl_latihan%'` | nama tampil huruf kecil (temuan) |
| 13 | `INSERT ... Map Plastik Dummy`, `SET @obj_id`, `INSERT audit`, `SELECT *` | id 1, jumlah 15 |
| 14 | `UPDATE ... jumlah = 30`, `INSERT audit`, `SELECT *` | `Rows matched: 1  Changed: 1`, jumlah 30 |
| 15 | `DELETE ... id = 1`, `INSERT audit`, `SELECT *` | `Empty set` |
| 16 | `SELECT ... object_id = '1'` | audit_id 4, 5, 6: INSERT → UPDATE → DELETE |

## Langkah 4 — `04_role.sql` (Terminal A)

| Gambar | Yang di-paste | Yang harus terlihat | Samarkan |
|---|---|---|---|
| 17 | `CREATE ROLE`, 2× `GRANT`, `CREATE USER`, `GRANT role`, `SET DEFAULT ROLE` | semua `Query OK` | **password di `CREATE USER`** |
| 18 | `SHOW GRANTS FOR 'fahad_user'@'127.0.0.1';` | `fahad_role_viewer` | – |
| 19 | `REVOKE`, `GRANT`, `SET DEFAULT ROLE`, `SHOW GRANTS`, `SELECT ... role_edges` | `fahad_role_editor` saja | – |
| 20 | `INSERT ... ROLE_CHANGED` + `SELECT` | audit_id 7, old/new role | – |

## Langkah 5 — dua terminal

| Gambar | Terminal | Berkas | Yang harus terlihat |
|---|---|---|---|
| 21 | A (root) | `05a_siapkan_data.sql` | Pulpen Dummy id 2, audit_id 8 |
| 22 | **B (baru)**: `mysql -ufahad_user -p -h127.0.0.1` | `05b_sesi_user.sql` bagian Gambar 22 | `CURRENT_ROLE()` = `fahad_role_editor` |
| 23 | B | `05b_sesi_user.sql` bagian Gambar 23 | **dua `ERROR 1142`** dan `jumlah_baris = 1` |
| 24 | A | `05c_catat_denied.sql` | audit_id 9, DENIED, 403 |

Gambar 22: pastikan perintah login `mysql -ufahad_user -p -h127.0.0.1` ikut terlihat. Password di prompt tidak tampil, jadi tidak perlu disamarkan.

Gambar 23: jangan perbaiki error ini, karena error inilah evidence-nya. Biarkan Terminal B tetap terbuka.

## Langkah 6 — trigger (dua terminal)

| Gambar | Terminal | Berkas | Yang harus terlihat |
|---|---|---|---|
| 25 | A | `06a_trigger.sql` | `DEFINER = root@localhost` |
| 26 | B | `06b_sesi_user_update.sql` | USER() = CURRENT_USER() = fahad_user@127.0.0.1; jumlah 12 |
| 27 | A | `06c_hasil_trigger.sql` | audit_id 10: actor_id `root@localhost`, session_user `fahad_user@127.0.0.1`, request_id NULL |

## Langkah 7 — `07_logging.sql` (Terminal A)

| Gambar | Yang harus terlihat |
|---|---|
| 28 | general_log OFF, log_bin ON, log_error, log_output, time_zone +00:00 |

## Langkah 8 — `08_review.sql` (Terminal A)

| Gambar | Query | Yang harus terlihat |
|---|---|---|
| 29 | event milik `fahad_admin` | 6 baris |
| 30 | `LOGIN_FAILED` | 1 baris |
| 31 | `DENIED` | 1 baris |
| 32 | objek id 2 | 3 baris: 8, 9, 10 |
| 33 | rentang waktu | 10 baris |

Gambar 33 memakai rentang "30 menit terakhir", jadi jalankan tidak lebih dari 30 menit setelah langkah 1. Jika lewat, ganti `NOW() - INTERVAL 30 MINUTE AND NOW()` dengan jam praktikum Anda dalam UTC, misalnya `'2026-12-03 16:00:00' AND '2026-12-03 17:00:00'`.

## Setelah semua screenshot

1. Tempel gambar ke laporan di tempat penanda **[Gambar N. ...]**.
2. **Jam di keterangan** laporan berasal dari percobaan 03-12-2026 pukul 16:30 UTC. Jika Anda mengulang langkah-langkahnya, ganti jam di keterangan dengan jam di screenshot Anda. `audit_id` dan data lainnya akan tetap sama bila Anda memulai dari `00_reset.sql`.
3. Periksa sekali lagi: password Ayu dan password `fahad_user` tidak boleh terlihat di gambar mana pun.
4. Ketik `exit` di kedua terminal.

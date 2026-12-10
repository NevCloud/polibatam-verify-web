# Laporan Praktikum Minggu 09 — Database Auditing dan Analisis Audit Trail

RPL318 Keamanan Basis Data · Ganjil 2026/2027 · TP3.1

| | |
|---|---|
| Nama / NIM | Muhammad Fahad Arifin / 4342501012 |
| Kelas | TRPL 3A Pagi |
| Kode PBL | PBL TRPL-305 — Polibatam Verify |
| Cakupan | **Bab 1 Individu**, **Bab 2 Latihan Tim**, **Bab 3 Kesimpulan**, Lampiran |

## BAB 1: INDIVIDU

**Dikerjakan oleh:** Muhammad Fahad Arifin – 4342501012

**Lingkungan praktikum:** MySQL Community Server 9.7 (Laragon, Windows, localhost), database latihan `kb_p5`. Root masuk lewat `mysql -uroot -p --protocol=MEMORY` karena login root lewat TCP dimatikan di server ini. `kb_p5` tidak punya aplikasi, jadi event yang biasanya dicatat application layer (login, DML, perubahan role, aksi tanpa izin) disimulasikan di MySQL CLI. Operasinya dijalankan dulu, lalu audit record ditulis secara eksplisit, seperti yang dilakukan `DB::table('audit_logs')->insert()` di Laravel.

**Identitas actor** (unik untuk anggota ini):
- `fahad_admin` (admin aplikasi)
- `fahad_user` (user biasa / akun MySQL `fahad_user@127.0.0.1`)
- role dummy `fahad_role_viewer` dan `fahad_role_editor`
- tabel latihan `Tbl_Latihan_4342501012`

Akun dibuat dengan host `127.0.0.1` karena server memakai `skip_name_resolve=ON`, sehingga host `localhost` tidak dapat dipakai untuk login TCP.

**Waktu:** server memakai `time_zone=+00:00`, jadi semua `created_at` di bawah dalam UTC. Pukul 16:30 UTC sama dengan 23:30 WIB, 3 Desember 2026.

**Sanitasi screenshot:** password demo pada query login dan password `fahad_user` pada `CREATE USER` ditutup kotak abu-abu. Tidak ada token, API key, atau secret lain yang tampil.

### 1. Membuat Tabel Audit Terstruktur

#### 1.1 Membuat tabel audit_logs pada database kb_p5

**[Gambar 1. Pembuatan tabel audit_logs pada database kb_p5]**

Keterangan: Struktur tabel `audit_logs` mengikuti modul.
- `actor_id` boleh NULL karena login gagal belum memiliki identitas yang terverifikasi.
- `event_type` dan `result` wajib diisi (NOT NULL), karena record audit tanpa jenis event atau tanpa hasil tidak berguna untuk investigasi.

**[Gambar 2. Struktur tabel audit_logs (DESCRIBE)]**

Keterangan: `DESCRIBE` menampilkan 15 kolom:
- `audit_id`: `bigint unsigned` dengan `auto_increment` sebagai primary key.
- `details`: bertipe `json`.
- `created_at`: memiliki default `CURRENT_TIMESTAMP` (Extra: `DEFAULT_GENERATED`), sehingga waktu event diisi server, bukan oleh pihak yang menulis log.

#### 1.2 Menambahkan satu record manual untuk event TEST_AUDIT

**[Gambar 3. Insert record manual event TEST_AUDIT]**

Keterangan: Satu record dimasukkan atas nama `fahad_admin` dengan objek `TEST-4342501012` dan request_id `req-mfa-0001`. Isi `details` dibentuk dengan `JSON_OBJECT()` dan hanya memuat catatan uji serta sumber (`mysql_cli`).

#### 1.3 Query record dan menunjukkan Who-What-When-Where-Result

**[Gambar 4. Record TEST_AUDIT dipetakan ke Who-What-When-Where-Result]**

Keterangan: Dengan alias kolom, satu baris langsung terbaca sebagai 5W:

| Pertanyaan | Nilai |
|---|---|
| Who | `fahad_admin` |
| What | `TEST_AUDIT` |
| When | `2026-12-03 16:30:38` |
| Where | `audit_logs#TEST-4342501012` |
| Result | `SUCCESS` / 200 |

#### 1.4 Memastikan tidak ada secret dalam kolom details

**[Gambar 5. Pemeriksaan isi kolom details terhadap kata kunci secret]**

Keterangan: `JSON_KEYS(details)` hanya mengembalikan `["sumber", "catatan"]`. Pencocokan pola `pass|token|secret|key` bernilai `0`, jadi record audit tidak menyimpan password, token, atau key.

### 2. Mencatat Login Berhasil dan Login Gagal

Autentikasi disimulasikan dengan membandingkan `SHA2(CONCAT(password_salt_demo, <password>), 256)` dengan kolom `password_salted_hash_demo` pada tabel `customers` (hasil praktikum Minggu 5). Hasil pencocokan lalu dicatat ke `audit_logs`, seperti yang dilakukan listener event login di Laravel.

#### 2.1 Login sukses

**[Gambar 6. Simulasi login sukses (credential benar) untuk customer Ayu]**

Keterangan: Query mengembalikan satu baris (`customer_id` 1, Ayu, `ayu@example.test`). Artinya, hash dari salt ditambah password yang dimasukkan cocok dengan hash tersimpan. Password pada query disamarkan.

**[Gambar 7. Pencatatan event LOGIN_SUCCESS]**

Keterangan: Record `audit_id` 2 mencatat:
- actor `1` dengan tipe `customer`
- route `simulasi/login`, method `POST`
- result `SUCCESS`, status `200`
- request_id `req-mfa-0002`

Kolom `details` NULL, sehingga tidak ada password yang ikut tersimpan.

#### 2.2 Login gagal dengan credential dummy

**[Gambar 8. Simulasi login gagal (password dummy salah) untuk email Bima]**

Keterangan: Hasilnya `Empty set` karena password dummy `salahDummy123` tidak menghasilkan hash yang sama. Kondisi ini mewakili kegagalan authentication.

**[Gambar 9. Pencatatan event LOGIN_FAILED dengan identifier tersamar]**

Keterangan: Record `audit_id` 3 berisi `actor_id = NULL` dan `actor_type = unknown_or_unverified`, karena identitas belum terbukti. Email yang dicoba hanya disimpan dalam bentuk samaran (`bi***@example.test`). Alasan kegagalan ditulis umum (`kredensial_tidak_valid`), tanpa menyebut apakah yang salah email atau password.

#### 2.3 Memastikan dua event muncul dengan result berbeda

**[Gambar 10. Event LOGIN_SUCCESS dan LOGIN_FAILED pada audit_logs]**

Keterangan: Dua event tercatat pada detik yang sama (`16:30:43`) dengan hasil berbeda:

| Event | Result | Status |
|---|---|---|
| LOGIN_SUCCESS | SUCCESS | 200 |
| LOGIN_FAILED | FAILURE | 401 |

Kode 401 dipakai karena kegagalan terjadi saat membuktikan identitas (authentication), bukan saat memeriksa hak akses.

#### 2.4 Memastikan password/token tidak tersimpan

**[Gambar 11. Pemeriksaan password/token pada record login]**

Keterangan: Gabungan `actor_id`, `route`, `request_id`, dan `details` dicocokkan dengan pola `password|pass|token|secret|salah`. Hasilnya `0` untuk kedua record, termasuk password dummy `salahDummy123` yang juga tidak ikut tercatat.

**Temuan:** pada simulasi ini password ditulis langsung di dalam statement SQL. `general_log` sedang OFF (langkah 7), tetapi bila diaktifkan, statement beserta password-nya akan tercatat di file general log. Di aplikasi nyata, password diverifikasi di application layer (`password_verify`/`Hash::check`) dan tidak pernah dikirim sebagai literal SQL.

### 3. Mencatat DML Data Penting

#### 3.1 Membuat tabel latihan Tbl_Latihan_NIM

**[Gambar 12. Pembuatan tabel Tbl_Latihan_4342501012]**

Keterangan: Tabel dibuat dengan nama `Tbl_Latihan_4342501012` dan hanya berisi data dummy.

**Temuan:** `SHOW TABLES` menampilkannya sebagai `tbl_latihan_4342501012` (huruf kecil). Ini bukan error. Server MySQL di Windows memakai `lower_case_table_names=1`, sehingga nama tabel disimpan dalam huruf kecil. Karena itu `object_type` pada audit log ditulis huruf kecil agar sama dengan nama tabel sebenarnya.

#### 3.2 INSERT data dan event DATA_INSERT

**[Gambar 13. INSERT data latihan dan pencatatan DATA_INSERT]**

Keterangan: Baris `Map Plastik Dummy` (ATK, jumlah 15) ditambahkan. `SET @obj_id = LAST_INSERT_ID()` memastikan `object_id` di audit sama dengan ID baris yang baru dibuat (id 1). Event `DATA_INSERT` dicatat dengan status `201` (Created).

#### 3.3 UPDATE data dan event DATA_UPDATE

**[Gambar 14. UPDATE data latihan dan pencatatan DATA_UPDATE]**

Keterangan: Kolom `jumlah` diubah dari 15 menjadi 30 (`Rows matched: 1  Changed: 1`). Audit record hanya menyimpan nama kolom yang berubah (`{"changed_fields": ["jumlah"]}`), bukan salinan seluruh baris.

#### 3.4 DELETE data dan event DATA_DELETE

**[Gambar 15. DELETE data latihan dan pencatatan DATA_DELETE]**

Keterangan: Baris id 1 dihapus, dan `SELECT` berikutnya menghasilkan `Empty set`. Setelah data hilang, record `DATA_DELETE` dengan `object_id = 1` menjadi satu-satunya bukti bahwa baris itu pernah ada dan siapa yang menghapusnya.

#### 3.5 Query audit trail berdasarkan object_id yang sama

**[Gambar 16. Audit trail untuk object_id = 1 pada tabel latihan]**

Keterangan: Record `audit_id` 4, 5, dan 6 menunjukkan siklus lengkap objek `tbl_latihan_4342501012#1`: `DATA_INSERT` (201) → `DATA_UPDATE` (200, `changed_fields`) → `DATA_DELETE` (200). Ketiganya dilakukan oleh `fahad_admin`.

Ketiga event memiliki `created_at` yang sama (`16:30:47`) karena dijalankan dalam satu skrip dan presisi `TIMESTAMP` hanya sampai detik. Urutan kejadian tetap dapat dipastikan dari `audit_id` yang naik.

### 4. Mencatat Perubahan Role

`kb_p5` tidak memiliki tabel role aplikasi, sehingga perubahan role dilakukan di level MySQL dengan fitur ROLE (GRANT/REVOKE role). Semua nama memakai prefix `fahad_` agar tidak bentrok dengan anggota tim lain.

#### 4.1 Membuat dua role dummy dan user target

**[Gambar 17. Pembuatan role dummy fahad_role_viewer dan fahad_role_editor serta user fahad_user]**

Keterangan:
- Role A `fahad_role_viewer` hanya mendapat `SELECT` pada tabel latihan.
- Role B `fahad_role_editor` mendapat `SELECT, INSERT, UPDATE`.
- Kedua role sengaja tidak diberi `DELETE`.
- `fahad_user@127.0.0.1` dibuat dengan role A, lalu `SET DEFAULT ROLE ALL` dijalankan agar role langsung aktif saat login.
- Password akun disamarkan.

**[Gambar 18. Grant user fahad_user sebelum perubahan role (role A)]**

Keterangan: Selain `USAGE`, `SHOW GRANTS` hanya menampilkan ``GRANT `fahad_role_viewer`@`%` TO `fahad_user`@`127.0.0.1` ``.

#### 4.2 Mengubah user dari role A ke role B

**[Gambar 19. Perubahan role fahad_user dari viewer ke editor]**

Keterangan: Role A dicabut dengan `REVOKE`, lalu role B diberikan dengan `GRANT`. Hasilnya dicek dari dua sumber, dan keduanya menunjukkan user kini hanya memiliki `fahad_role_editor`:
- `SHOW GRANTS`
- tabel `mysql.role_edges` (satu baris `fahad_role_editor → fahad_user@127.0.0.1`)

#### 4.3 Mencatat event ROLE_CHANGED (actor admin dan target user dibedakan)

**[Gambar 20. Pencatatan dan verifikasi event ROLE_CHANGED]**

Keterangan: Record `audit_id` 7 memisahkan pelaku dan sasaran:
- `actor_id = fahad_admin` (pelaku)
- `object_id = fahad_user@127.0.0.1` (sasaran)
- `old_role = fahad_role_viewer` dan `new_role = fahad_role_editor`, dibaca dari `details` dengan operator `->>`

### 5. Mencatat Unauthorized Action

#### 5.1 Menyiapkan data dummy yang akan diuji

**[Gambar 21. Penambahan data dummy id 2 beserta audit DATA_INSERT]**

Keterangan: Sebagai admin, baris `Pulpen Dummy` (id 2, jumlah 8) ditambahkan dan dicatat sebagai `DATA_INSERT` (`audit_id` 8). Baris ini menjadi sasaran uji penghapusan oleh user biasa.

#### 5.2 Login sebagai user biasa

**[Gambar 22. Login sebagai fahad_user dan pemeriksaan role aktif]**

Keterangan: Sesi baru dibuka dengan `mysql -ufahad_user -p -h127.0.0.1` (password diketik di prompt tersembunyi). `USER()` dan `CURRENT_USER()` bernilai `fahad_user@127.0.0.1`, dan `CURRENT_ROLE()` menunjukkan `` `fahad_role_editor`@`%` ``. User dapat membaca baris id 2.

#### 5.3 Mencoba fungsi yang hanya boleh dilakukan admin

**[Gambar 23. Percobaan DELETE oleh user biasa ditolak]**

Keterangan (evidence/temuan error):
- `ERROR 1142 (42000): DELETE command denied to user 'fahad_user'@'127.0.0.1' for table 'tbl_latihan_4342501012'`. MySQL menolak perintah karena role editor tidak memiliki privilege `DELETE`. Padanannya di aplikasi adalah **403 Forbidden**: identitas sudah diketahui, tetapi tidak berhak.
- `jumlah_baris = 1`: baris id 2 masih ada, jadi penolakan terjadi tanpa mengubah data.
- Percobaan menulis langsung ke `audit_logs` juga ditolak (`ERROR 1142 ... INSERT command denied ... for table 'audit_logs'`). User biasa tidak dapat memalsukan atau menambah record audit.

#### 5.4 Memastikan audit trail mencatat DENIED/403

**[Gambar 24. Pencatatan event UNAUTHORIZED_ACTION dengan result DENIED/403]**

Keterangan: Record `audit_id` 9 mencatat percobaan yang ditolak:
- actor `fahad_user`, event `UNAUTHORIZED_ACTION`
- action `DELETE_LATIHAN` terhadap objek id 2
- result `DENIED`, status `403`

Kode error MySQL (`1142`) dan alasannya disimpan di `details` sebagai konteks.

**Temuan:** MySQL tidak menulis percobaan yang ditolak ini ke tabel mana pun. Error 1142 hanya dikirim ke client, dan karena `general_log` OFF tidak ada jejaknya di server. Karena itu, record DENIED harus dibuat oleh application layer, di titik tempat keputusan access control diambil.

### 6. Trigger sebagai Database-Side Evidence (Pengayaan)

**[Gambar 25. Pembuatan trigger AFTER UPDATE pada tabel latihan]**

Keterangan: Trigger `trg_latihan_4342501012_after_update` membuat audit record otomatis setiap ada UPDATE, walaupun aplikasi lupa mencatatnya. Trigger menyimpan dua identitas sekaligus untuk dibandingkan:
- `CURRENT_USER()` di kolom `actor_id`
- `USER()` di `details.session_user`

Trigger juga menyimpan `jumlah_lama` dan `jumlah_baru`. `information_schema.TRIGGERS` menunjukkan `DEFINER = root@localhost`.

**[Gambar 26. UPDATE dijalankan oleh fahad_user (sesi user biasa)]**

Keterangan: Di sesi `fahad_user`, `USER()` dan `CURRENT_USER()` sama-sama `fahad_user@127.0.0.1`. UPDATE `jumlah` id 2 dari 8 menjadi 12 berhasil (`Rows matched: 1  Changed: 1`) karena role editor punya privilege UPDATE.

**[Gambar 27. Record audit yang dihasilkan trigger]**

Keterangan: Record `audit_id` 10 memperlihatkan perbedaan kedua fungsi:

| Kolom | Nilai | Sumber |
|---|---|---|
| `actor_id` | `root@localhost` | `CURRENT_USER()` = definer trigger |
| `session_user` | `fahad_user@127.0.0.1` | `USER()` = akun sesi yang benar-benar menjalankan UPDATE |

**Temuan:**
- Di dalam trigger, `CURRENT_USER()` mengembalikan definer karena trigger berjalan dalam konteks keamanan definer. Kolom `actor_id` dengan cara ini menunjuk orang yang salah.
- `request_id` bernilai NULL dan `status_code` kosong, karena DBMS tidak mengetahui konteks request aplikasi.
- `USER()` lebih tepat untuk menangkap akun sesi. Namun di aplikasi nyata semua pengguna masuk lewat satu akun koneksi (misalnya `pv_app`), sehingga `USER()` pun tidak dapat menunjukkan user aplikasi.
- Kesimpulannya, trigger berguna sebagai bukti bahwa data berubah, tetapi jawaban "Who" tetap harus berasal dari audit di application layer.

### 7. Pemeriksaan Logging DBMS yang Tersedia

**[Gambar 28. Status variabel logging MySQL]**

Keterangan:

| Variabel | Nilai | Artinya |
|---|---|---|
| `general_log` | OFF | Statement, termasuk percobaan DELETE yang ditolak, tidak direkam. |
| `log_bin` | ON | Binary log menyimpan perubahan data (INSERT/UPDATE/DELETE) untuk replikasi dan pemulihan, tetapi tidak menyimpan SELECT, percobaan yang ditolak, maupun identitas user aplikasi. |
| `log_error` | `mysqld.log` | Hanya berisi error dan peristiwa server. |
| `time_zone` | +00:00 | Seluruh `created_at` disimpan dalam UTC. |

Log bawaan DBMS ini bukan audit trail keamanan yang lengkap, sehingga tabel `audit_logs` tetap dibutuhkan. General log tidak diaktifkan karena berat dan berisiko merekam password (lihat temuan 2.4).

### 8. Audit Review

#### 8.1 Mencari seluruh event milik satu actor (fahad_admin)

**[Gambar 29. Seluruh event milik actor fahad_admin]**

Keterangan: `fahad_admin` memiliki 6 event, semuanya `SUCCESS`:
- `TEST_AUDIT`
- tiga DML pada objek id 1
- `ROLE_CHANGED` terhadap `fahad_user@127.0.0.1`
- `DATA_INSERT` objek id 2

#### 8.2 Mencari semua LOGIN_FAILED

**[Gambar 30. Daftar event LOGIN_FAILED]**

Keterangan: Ada 1 login gagal pukul 16:30:43 dari `127.0.0.1`. Actor-nya NULL dan identifier-nya tersamar (`bi***@example.test`). Satu kegagalan masih wajar. Bila muncul berulang kali dari IP atau identifier yang sama dalam waktu singkat, itu indikasi brute force.

#### 8.3 Mencari seluruh event DENIED

**[Gambar 31. Daftar event DENIED / UNAUTHORIZED_ACTION]**

Keterangan: Ada 1 event yang ditolak: `fahad_user` mencoba `DELETE_LATIHAN` terhadap objek id 2 pada 16:31:05 dan ditolak dengan status 403.

#### 8.4 Rekonstruksi urutan aktivitas satu object_id (id 2)

**[Gambar 32. Rekonstruksi aktivitas objek tbl_latihan_4342501012 id 2]**

Keterangan: Urutan aktivitas objek id 2:

1. 16:30:56: dibuat oleh `fahad_admin` (201).
2. 16:31:05: `fahad_user` mencoba menghapus dan ditolak (403).
3. 16:31:14: data diubah, tetapi tercatat oleh trigger sebagai `root@localhost` (`database_account`, tanpa status).

Dari langkah 6 diketahui pelaku sebenarnya adalah `fahad_user` (terlihat di `details.session_user`). Baris ketiga ini menjadi contoh nyata keterbatasan trigger dalam menjawab "Who".

#### 8.5 Mencari event pada rentang waktu

**[Gambar 33. Seluruh event pada rentang 30 menit terakhir (16:30–16:32 UTC)]**

Keterangan: Kesepuluh event praktikum (`audit_id` 1–10) berada di rentang waktu tersebut. Diurutkan menurut `created_at` lalu `audit_id`, hasilnya terbaca sebagai timeline utuh dari TEST_AUDIT sampai UPDATE oleh trigger.

#### 8.6 Kesimpulan audit trail

| Pertanyaan | Dapat dijawab? | Sumber kolom / catatan |
|---|---|---|
| Who | Ya, sebagian | `actor_id`, `actor_type`. Record dari aplikasi tepat. Record trigger (id 10) menunjuk `root@localhost`; pelaku asli hanya terlihat di `details.session_user`. |
| What | Ya | `event_type`, `action`, `details.changed_fields`, `old_role`/`new_role` |
| When | Ya | `created_at` (otomatis, UTC) |
| Where | Ya | `object_type`, `object_id`, `route`, `ip_address` |
| Result | Ya | `result` dan `status_code` (SUCCESS/FAILURE/DENIED; 200/201/401/403) |

Selama 16:30–16:31 UTC tercatat:
- satu login sukses dan satu login gagal;
- satu siklus create–update–delete pada data latihan id 1;
- satu perubahan hak akses `fahad_user` dari viewer ke editor;
- satu percobaan penghapusan oleh `fahad_user` yang ditolak tanpa mengubah data;
- satu perubahan data yang hanya tertangkap trigger.

Tidak ada password, token, atau secret di audit log. Kelemahannya, record dari trigger tidak menunjuk pelaku yang benar dan tidak memiliki `request_id`, sehingga audit di application layer tetap menjadi sumber utama accountability.

### 9. Rekapitulasi Praktikum Individu

| No. | Aktivitas | Event | Temuan |
|---|---|---|---|
| 1 | Tabel audit terstruktur | TEST_AUDIT | Tabel berhasil dibuat; record menjawab 5W; `details` bebas secret. |
| 2 | Login berhasil & gagal | LOGIN_SUCCESS, LOGIN_FAILED | SUCCESS/200 vs FAILURE/401; password tidak tersimpan; identifier gagal disamarkan; password literal di SQL berisiko bila general log aktif. |
| 3 | DML data penting | DATA_INSERT, DATA_UPDATE, DATA_DELETE | Tiga event berbeda pada object_id yang sama; nama tabel lowercase (`lower_case_table_names=1`); `created_at` per detik sehingga urutan dipastikan dengan `audit_id`. |
| 4 | Perubahan role | ROLE_CHANGED | Actor admin dan target user terpisah; old_role/new_role tercatat; user dibuat di host 127.0.0.1 karena `skip_name_resolve`. |
| 5 | Unauthorized action | UNAUTHORIZED_ACTION | ERROR 1142 tanpa perubahan data; dicatat DENIED/403; user biasa tidak dapat menulis ke `audit_logs`. |
| 6 | Trigger | DATA_UPDATE (trigger) | `CURRENT_USER()` = definer (root), `USER()` = pelaku sesi; `request_id` NULL. |
| 7 | Logging DBMS | - | general_log OFF; binlog ON tetapi bukan audit trail; waktu dalam UTC. |
| 8 | Audit review | - | Aktivitas dapat direkonstruksi berdasarkan actor, event, objek, dan waktu. |

## BAB 2: LATIHAN TIM — Polibatam Verify

Bab ini memakai audit trail yang **sudah ada** di proyek PBL (Laravel 13, MySQL 9.7, database `polibatam_verify`), bukan tabel latihan. Semua event ditulis oleh satu kelas, `App\Services\AuditLogger`, yang dipanggil dari Action layer. Evidence diambil pada 03-12-2026 di lingkungan lokal dengan akun dan data uji (`@contoh.test`).

Cara menjalankan:
- Langkah 2.2 dan 2.5: HTTP sungguhan ke `php artisan serve`. Formulir `/login` dengan token CSRF, lalu akses halaman admin sebagai peserta.
- Langkah 2.3 dan 2.4: memanggil Action yang sama dengan yang dipakai controller (`KelolaTrack`, `KelolaAkunAdmin`), dengan pelaku Super Admin.
- Query evidence: `tim_audit_review.sql`, dijalankan sebagai `pv_app`.

**Penyajian aktor.** Laporan ini dibagikan, jadi aktor ditulis sebagai `role#user_id`, bukan email atau nama (slide 9, butir 3).

Pembagian kerja ditulis di bawah judul setiap langkah. Ganti `<nama anggota>` sesuai pengerjaan tim.

### Persiapan Bab 2 (sekali, sebelum mengambil screenshot)

1. Di Laragon, klik **Start All** supaya MySQL menyala.
2. Buka terminal di folder proyek `C:\laragon\www\polibatam-verify`, lalu jalankan:
   ```powershell
   php artisan serve
   ```
   Biarkan terminal terbuka. Aplikasi bisa dibuka di `http://127.0.0.1:8000`.
3. Buka klien SQL. Di Laragon: tombol **Database** → HeidiSQL.
   - Buat sesi **pv_app**: host `127.0.0.1`, user `pv_app`, password diambil dari `DB_PASSWORD` di `.env`, database `polibatam_verify`.
   - Buat sesi kedua **pv_report** dengan password dari `DB_REPORT_PASSWORD`.
   - **Jangan** sertakan password atau isi `.env` di screenshot.
4. Buka `doc/praktikum/minggu-09/tim_audit_review.sql` di HeidiSQL. Jalankan query per blok: sorot blok, lalu tekan **Ctrl+F9** (*Run selection*). Screenshot query beserta hasilnya.
5. Akun yang dipakai:

| Peran | Email | Catatan |
|---|---|---|
| Super Admin | `superadmin@polibatam-verify.test` | password + kode 2FA dari aplikasi authenticator anggota yang memegangnya |
| Admin Track | `track@polibatam-verify.test` | password + kode 2FA |
| Peserta uji | `refund.c@contoh.test` | password `UjiRefund#2026`, tanpa 2FA |

> Setiap kali langkah diulang, aplikasi menulis baris audit **baru** dengan id yang lebih besar. Id di tabel "Hasil" di bawah adalah contoh dari uji pertama, sedangkan screenshot memakai id hasil percobaan sendiri. Query di `tim_audit_review.sql` sudah memakai `ORDER BY id DESC LIMIT …`, jadi baris terbaru selalu muncul paling atas.

---

### 2.1 Desain tabel audit proyek

Dikerjakan oleh: `<nama anggota>`

**Penyesuaian nama tabel/field.** Tabel tetap bernama `audit_logs`, dan field slide dipetakan ke field proyek:

| Field slide | Field proyek | Keterangan |
|---|---|---|
| `audit_id` | `id` | BIGINT UNSIGNED AUTO_INCREMENT |
| `actor_id`, `actor_type` | `user_id`, `role` | `user_id` NULL = aksi sistem (scheduler/queue) atau login gagal tanpa akun |
| `event_type` + `action` | `aksi` | satu kolom snake_case, mis. `login`, `ubah_role`, `akses_ditolak` |
| `object_type`, `object_id` | `entitas_type`, `entitas_id` | mis. `pendaftaran#47`, `track#5`, `http` |
| `route`, `method` | `nilai_sesudah` → `path`, `metode` | hanya untuk event `akses_ditolak` |
| `result`, `status_code` | `hasil` | `berhasil` / `gagal` / `ditolak` (CHECK constraint, K-36). 401 → `gagal`, 403 → `ditolak` |
| `details` | `nilai_sebelum`, `nilai_sesudah` (JSON), `alasan` | nilai sensitif disamarkan `App\Support\Log\Samarkan` |
| `ip_address` | `ip_address` + `user_agent`, `kanal` | `kanal` = web / mobile / sistem |
| `created_at` | `created_at` | UTC |
| — | `prev_hash`, `hash` | hash chain SHA-256 (tambahan proyek, untuk deteksi perubahan) |

**Event yang dipakai tim** (dari `SELECT aksi, hasil, COUNT(*) … GROUP BY`; ada 49 kombinasi aksi–hasil di DB lokal):

| Kelompok | `aksi` |
|---|---|
| Autentikasi | `login` (berhasil/gagal/ditolak), `logout`, `aktivasi_akun`, `ubah_password`, `reset_password`, `buat_ulang_kode_pemulihan`, `akhiri_sesi_lain` |
| Akun & role | `buat_akun_admin`, `ubah_role`, `aktifkan_akun`, `nonaktifkan_akun`, `kirim_ulang_undangan` |
| Akses ditolak | `akses_ditolak` (semua respons 403), `konflik_verifikasi` (409) |
| Pendaftaran | `buat_draf_pendaftaran`, `ajukan_formulir`, `verifikasi_dokumen`, `selesaikan_verifikasi`, `unggah_ulang_dokumen`, `ajukan_ulang_berkas` |
| Tagihan & refund | `terbitkan_tagihan`, `unggah_bukti`, `verifikasi_pembayaran`, `koreksi_lunas`, `terbitkan_npd`, `batal_peminatan`, `isi_rekening_refund`, `cocokkan_refund`, `selesaikan_refund` |
| Data master & konfigurasi | `tambah_/ubah_/hapus_track`, `tambah_/ubah_/hapus_peminatan`, `simpan_tarif`, `atur_kuota`, `tambah_/aktifkan_/nonaktifkan_rekening`, `simpan_/terbitkan_konten_cms`, `tutup_periode`, `rollover`, `ekspor_rekap_keuangan` |

**Siapa yang boleh membaca audit log**

| Pihak | Hak | Bukti |
|---|---|---|
| Super Admin (aplikasi) | baca saja, lewat halaman `/admin/audit-log` (HW-45) | rute di grup `role:super_admin` |
| Admin SILAU / Keuangan / Track, peserta | tidak boleh | 403 (tercatat `akses_ditolak`) |
| `pv_app` (akun DB aplikasi) | `SELECT, INSERT` saja | `SHOW GRANTS` |
| `pv_report` (dasbor/ekspor) | tidak ada akses ke `audit_logs`, hanya 4 VIEW laporan | `SHOW GRANTS` |
| Semua akun | tidak dapat UPDATE/DELETE | trigger `trg_audit_logs_tolak_update` / `_delete` |

**Cara melakukan (untuk screenshot)**
1. Di HeidiSQL sesi **pv_app**, jalankan blok 2.1 dari `tim_audit_review.sql`:
   - `SHOW CREATE TABLE audit_logs;`. Klik kanan sel hasil → *Copy*, atau perbesar sel supaya seluruh definisi terlihat. **Screenshot 1.**
   - `SELECT aksi, hasil, COUNT(*) … GROUP BY aksi, hasil`. **Screenshot 2:** katalog event.
   - `SHOW GRANTS;`. **Screenshot 3:** baris `GRANT SELECT, INSERT ON polibatam_verify.audit_logs` harus terlihat.
2. Pindah ke sesi **pv_report**, jalankan `SHOW GRANTS;`. **Screenshot 4:** hanya ada 4 VIEW `v_…`, tanpa `audit_logs`.
3. Masih di sesi **pv_report**, jalankan `SELECT * FROM polibatam_verify.audit_logs LIMIT 1;`. **Screenshot 5:** hasilnya error `SELECT command denied`. Ini bukti bahwa akun laporan tidak boleh membaca audit.
4. Di sesi **pv_app**, jalankan `SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE EVENT_OBJECT_TABLE='audit_logs';` → *Empty set*. **Screenshot 6** (Temuan 2.1).
5. Di browser, login sebagai Super Admin, lalu buka `http://127.0.0.1:8000/admin/audit-log`. **Screenshot 7:** halaman audit log yang hanya bisa dibaca Super Admin.

**Temuan 2.1 — `pv_app` tidak dapat melihat trigger audit.** `SELECT … FROM information_schema.TRIGGERS WHERE EVENT_OBJECT_TABLE='audit_logs'` sebagai `pv_app` menghasilkan **Empty set**. Artinya: MySQL hanya menampilkan trigger kepada akun yang punya hak `TRIGGER` pada tabel itu. Ini memang disengaja (hak minimum), jadi bukti trigger diambil dengan akun DBA.

---

### 2.2 Integrasi LOGIN_SUCCESS dan LOGIN_FAILED

Dikerjakan oleh: `<nama anggota>`

Integrasi sudah ada di proyek. `App\Actions\Akun\PeriksaKredensial` (web) dan `MasukMobile` (API) memanggil `AuditLogger::catat('login', …)` di satu titik alur login. Hasilnya `berhasil`, `gagal` (`kredensial_salah`, `kode_2fa_salah`), atau `ditolak` (`akun_terkunci`, `akun_nonaktif`, `role_tidak_diizinkan_mobile`).

**Cara melakukan (untuk screenshot)**
1. Buka jendela **Incognito/InPrivate** supaya tidak ada sesi login lain, lalu buka `http://127.0.0.1:8000/login`.
2. Isi email `refund.c@contoh.test` dengan password **salah** (misalnya `salah123`), lalu klik **Masuk**. **Screenshot 1:** pesan galat login muncul di halaman.
3. Isi lagi dengan password yang **benar** (`UjiRefund#2026`). **Screenshot 2:** dasbor peserta tampil. Biarkan tetap login, karena sesi ini dipakai di langkah 2.5.
4. Di HeidiSQL sesi **pv_app**, jalankan blok 2.2. **Screenshot 3:** dua baris teratas adalah `login`/`berhasil` dan `login`/`gagal` dengan `alasan` = `kredensial_salah`.
5. Untuk bukti tidak ada password di audit, jalankan:
   `SELECT COUNT(*) FROM audit_logs WHERE CAST(nilai_sesudah AS CHAR) LIKE '%UjiRefund%' OR alasan LIKE '%UjiRefund%' OR CAST(nilai_sesudah AS CHAR) LIKE '%salah123%';` → `0`. **Screenshot 4.**

**Hasil**

| id | aktor | aksi | hasil | alasan | ip_address | kanal | waktu (UTC) |
|---|---|---|---|---|---|---|---|
| 338 | peserta#23 | login | gagal | kredensial_salah | 127.0.0.1 | web | 2026-12-03 14:57:31 |
| 339 | peserta#23 | login | berhasil | — | 127.0.0.1 | web | 2026-12-03 14:57:32 |

Password tidak muncul di kolom mana pun. `nilai_sebelum` dan `nilai_sesudah` untuk login bernilai NULL. Login gagal pada email yang tidak terdaftar tercatat dengan `user_id` NULL, jadi email yang diketik tidak disimpan.

---

### 2.3 Audit DML data penting (CREATE/UPDATE/DELETE)

Dikerjakan oleh: `<nama anggota>`

Data penting yang dipilih: **data master track** (tabel `tracks`). Track menentukan peminatan dan tarif, dan termasuk sedikit tabel domain yang boleh di-DELETE oleh `pv_app` selama belum dipakai (A-93). Audit dilakukan di Action `KelolaTrack` (`tambah_track`, `ubah_track`, `hapus_track`), di dalam transaksi yang sama dengan perubahannya.

**Cara melakukan (untuk screenshot)**
1. Login sebagai **Admin Track** atau **Super Admin**, lalu buka `http://127.0.0.1:8000/admin/track`.
2. **CREATE:** klik tombol **Tambah Track**, isi kode unik (misalnya `UJ9`) dan nama `Track Uji Audit P9`, lalu klik **Simpan**. **Screenshot 1:** track baru muncul di daftar.
3. **UPDATE:** klik ikon **pensil (Ubah)** di baris track itu. Di dialog "Edit track", ganti nama menjadi `Track Uji Audit P9 (diubah)`, lalu klik **Simpan**. **Screenshot 2.**
4. **DELETE:** klik ikon **tempat sampah (Hapus)** di baris track itu, lalu konfirmasi. **Screenshot 3:** track hilang dari daftar.
   - Ikon hapus hanya aktif untuk track yang belum punya peminatan. Karena itu, pakai track baru ini, jangan track asli.
5. Di HeidiSQL sesi **pv_app**, cari id objeknya:
   `SELECT entitas_id FROM audit_logs WHERE aksi = 'tambah_track' ORDER BY id DESC LIMIT 1;`
6. Ganti `<ID_TRACK>` pada blok 2.3 dengan id tersebut, lalu jalankan. **Screenshot 4:** tiga baris `tambah_track` → `ubah_track` → `hapus_track` dengan `entitas_id` yang sama.
7. Jalankan `SELECT * FROM tracks WHERE id = <ID_TRACK>;` → 0 baris. **Screenshot 5:** baris data sudah hilang, tetapi jejaknya tetap ada di audit.

**Hasil**

| id | aktor | aksi | nilai_sebelum | nilai_sesudah |
|---|---|---|---|---|
| 335 | super_admin#1 | tambah_track | NULL | `{"kode":"UJ9","nama":"Track Uji Audit P9"}` |
| 336 | super_admin#1 | ubah_track | `{"kode":"UJ9","nama":"Track Uji Audit P9"}` | `{"kode":"UJ9","nama":"Track Uji Audit P9 (diubah)"}` |
| 337 | super_admin#1 | hapus_track | `{"kode":"UJ9","nama":"Track Uji Audit P9 (diubah)"}` | NULL |

Ketiga event punya `entitas_type`/`entitas_id` yang sama. Karena itu riwayat objek tetap bisa ditelusuri walaupun barisnya sudah terhapus (`SELECT … FROM tracks WHERE id=5` → 0 baris): `hapus_track` menyimpan nilai terakhir sebelum dihapus.

Yang disimpan hanya field yang berubah atau field identitas (`kode`, `nama`), bukan seluruh baris mentah. Ini sesuai slide 11.

---

### 2.4 Audit perubahan role yang aman

Dikerjakan oleh: `<nama anggota>`

Role di proyek **dapat diubah**, tetapi hanya oleh Super Admin lewat halaman Kelola Akun (HW-46, `KelolaAkunAdmin::ubahRole`). Mekanisme pengamannya:
- Role tujuan harus salah satu role admin.
- Super Admin terakhir tidak bisa diturunkan. Percobaannya tercatat `ubah_role`/`ditolak`.
- Token mobile milik user dicabut saat role berubah (BR-60).
- Role sebelum dan sesudah dicatat.

Peserta tidak dapat mengubah role sendiri.

**Cara melakukan (untuk screenshot)**
1. Login sebagai **Super Admin**, lalu buka `http://127.0.0.1:8000/admin/akun`.
2. Cari akun **Admin Uji Role P9** (`uji.role9@contoh.test`). Saat ini role-nya Admin Keuangan. **Screenshot 1:** baris akun beserta role awalnya.
3. Di menu aksi baris akun itu, pilih **Ubah peran**. Di dialog, pilih **Peran** = Admin SILAU (atau sebaliknya), lalu simpan. **Screenshot 2:** dialog sebelum disimpan. **Screenshot 3:** pesan berhasil dan peran baru di daftar.
   - Ubah role **akun uji ini saja**. Jangan ubah akun admin asli.
4. Di HeidiSQL sesi **pv_app**, jalankan blok 2.4. **Screenshot 4:** `ubah_role` dengan aktor `super_admin#1`, target `user#24`, serta `nilai_sebelum`/`nilai_sesudah` role.
5. *(Opsional, bukti pengaman)* Coba ubah role akun Super Admin satu-satunya menjadi role lain. Aplikasi menolak, dan audit mencatat `ubah_role`/`ditolak`. **Screenshot 5.**

**Hasil**

| id | aktor | aksi | hasil | target | nilai_sebelum | nilai_sesudah |
|---|---|---|---|---|---|---|
| 333 | super_admin#1 | buat_akun_admin | berhasil | user#24 | NULL | `{"name":…,"email":…,"role":"admin_silau"}` |
| 334 | super_admin#1 | ubah_role | berhasil | user#24 | `{"role":"admin_silau"}` | `{"role":"admin_keuangan"}` |

Aktor (`user_id` 1) dan target (`entitas_id` 24) jelas berbeda.

**Temuan 2.4 — email akun baru tersimpan polos di audit.** `nilai_sesudah` pada `buat_akun_admin` memuat email lengkap. Email bukan secret, tetapi termasuk data pribadi. Laporan yang dibagikan harus menyamarkannya (screenshot kolom ini perlu di-blur).

**Temuan 2.4b — kanal `sistem` dan IP kosong.** Event 333–337 dijalankan dari skrip CLI, bukan dari browser, sehingga `kanal`=`sistem` dan `ip_address`=NULL. Lewat halaman web, kolom ini berisi `web` dan IP (lihat 2.2 dan 2.6).

---

### 2.5 Unauthorized action pada endpoint restricted

Dikerjakan oleh: `<nama anggota>`

Endpoint yang dipilih: **`/admin/refund`** (hanya Admin Keuangan) dan **`/admin/evaluasi-kuota`** (hanya Super Admin). Penolakan dilakukan middleware `role:` (spatie/laravel-permission). Semua respons 403 dicatat terpusat di `App\Support\Http\PenanganGalat` sebagai `akses_ditolak`/`ditolak`, di transaksi terpisah setelah rollback.

**Cara melakukan (untuk screenshot)**
1. Di HeidiSQL sesi **pv_app**, jalankan `SELECT COUNT(*) FROM refunds;` dan catat angkanya. **Screenshot 1:** kondisi sebelum.
2. Di jendela Incognito, tetap login sebagai peserta `refund.c@contoh.test` (dari langkah 2.2).
3. Ketik langsung di address bar: `http://127.0.0.1:8000/admin/refund`. **Screenshot 2:** halaman **403 Akses Ditolak**.
   - Buka juga DevTools (F12) → tab **Network**, lalu muat ulang. Status `403` terlihat di sana.
4. Ketik `http://127.0.0.1:8000/admin/evaluasi-kuota`. **Screenshot 3:** 403 lagi.
5. *(Opsional, versi JSON/API)* Di DevTools tab **Console**, jalankan:
   `fetch('/admin/evaluasi-kuota',{headers:{Accept:'application/json'}}).then(r=>r.json()).then(console.log)`
   Hasilnya `{success:false, message:"Anda tidak berhak melakukan tindakan ini.", code:"FORBIDDEN"}`. **Screenshot 4.**
6. Di HeidiSQL, jalankan blok 2.5. **Screenshot 5:** dua baris `akses_ditolak`/`ditolak` dengan `path` dan IP.
7. Jalankan lagi `SELECT COUNT(*) FROM refunds;`. **Screenshot 6:** angkanya sama dengan langkah 1, jadi tidak ada data yang berubah.

**Hasil**

| id | aktor | aksi | hasil | permintaan | alasan | ip_address |
|---|---|---|---|---|---|---|
| 340 | peserta#23 | akses_ditolak | ditolak | `{"path":"/admin/refund","metode":"GET"}` | User does not have the right roles. | 127.0.0.1 |
| 341 | peserta#23 | akses_ditolak | ditolak | `{"path":"/admin/evaluasi-kuota","metode":"GET"}` | User does not have the right roles. | 127.0.0.1 |

Pemisahan 401 dan 403 terlihat. Login gagal (identitas belum terbukti) tercatat `login`/`gagal`. User yang sudah login tetapi ditolak tercatat `akses_ditolak`/`ditolak`.

**Temuan 2.5 — pesan teknis bahasa Inggris di kolom `alasan`.** `alasan` berisi pesan pengecualian bawaan paket, "User does not have the right roles." (artinya: pengguna tidak memiliki role yang dibutuhkan). Pesan ini tidak tampil ke pengguna, karena respons tetap memakai pesan baku Bahasa Indonesia. Namun audit log menjadi tidak seragam bahasanya, dan role yang dibutuhkan tidak ikut tercatat.

---

### 2.6 Audit review: rekonstruksi skenario bisnis

Dikerjakan oleh: `<nama anggota>`

Skenario yang dipilih: **perjalanan satu pendaftaran** (`pendaftaran#47`, PV-2026-000047), yang dikerjakan lewat halaman web oleh peserta, Admin SILAU, dan Admin Keuangan. Rekonstruksi hanya memakai query 2.6, tanpa membuka source code.

**Cara melakukan (untuk screenshot)**
1. Di HeidiSQL sesi **pv_app**, ganti ketiga `<ID_PENDAFTARAN>` pada blok 2.6 dengan `47`. Gunakan *Search → Replace*.
2. Jalankan blok itu. **Screenshot 1:** seluruh tabel hasil. Kolom `who`, `what`, `when`, `where`, dan `result` harus terlihat; geser atau kecilkan lebar kolom bila perlu.
3. Tulis narasi rekonstruksi (lihat contoh di bawah tabel) **hanya** dari hasil query, tanpa membuka source code.
4. Untuk integritas, jalankan di terminal proyek:
   `php artisan audit:verifikasi-hash`. **Screenshot 2:** pesan "Rantai audit utuh".
5. *(Opsional, skenario baru dengan aktor sendiri)* Supaya minimal tiga event dijalankan sendiri oleh tim:
   - Daftar akun peserta baru di `/register`, pilih peminatan, isi formulir, unggah 3 berkas, lalu **Ajukan**.
   - Login sebagai Admin SILAU dan verifikasi berkasnya di `/admin/verifikasi-berkas/<id>`.
   - Cari id pendaftarannya: `SELECT id FROM pendaftarans ORDER BY id DESC LIMIT 1;`. Ulangi butir 1–2 dengan id tersebut.

**Hasil** (waktu WIB)

| id | when | who | what | objek | result | catatan |
|---|---|---|---|---|---|---|
| 94 | 26-11 00:28 | peserta#17 | buat_draf_pendaftaran | pendaftaran#47 | berhasil | nomor PV-2026-000047 |
| 95 | 26-11 00:57 | peserta#17 | ajukan_formulir | pendaftaran#47 | berhasil | status → diajukan |
| 122–123 | 26-11 02:01 | admin_silau#19 | verifikasi_dokumen | dokumen#7, #4 | berhasil | ijazah & KTP valid |
| 124 | 26-11 02:01 | admin_silau#19 | verifikasi_dokumen | dokumen#5 | berhasil | SKHU **ditolak**: "Tidak terpenuhi: Dokumen terbaca jelas…" |
| 125 | 26-11 02:01 | admin_silau#19 | selesaikan_verifikasi | pendaftaran#47 | berhasil | status → perlu_revisi |
| 126 | 26-11 02:03 | peserta#17 | unggah_ulang_dokumen | dokumen#5 | berhasil | SKHU versi baru |
| 127 | 26-11 02:03 | peserta#17 | ajukan_ulang_berkas | pendaftaran#47 | berhasil | status → diajukan |
| 128 | 26-11 02:04 | admin_silau#19 | verifikasi_dokumen | dokumen#5 | berhasil | SKHU valid |
| 129 | 26-11 02:04 | admin_silau#19 | selesaikan_verifikasi | pendaftaran#47 | berhasil | status → masuk_kuota |
| 186 | 26-11 06:15 | admin_keuangan#3 | terbitkan_tagihan | tagihan#8 | berhasil | tagihan formulir |

Semua baris ber-`kanal` web dari IP 127.0.0.1.

**Who-What-When-Where-Result dapat dijawab:**
- **Who:** `role#user_id`, yaitu peserta 17, Admin SILAU 19, dan Admin Keuangan 3.
- **What:** `aksi`, ditambah `nilai_sesudah` dan `alasan`.
- **When:** `created_at` (UTC, dikonversi ke WIB).
- **Where:** `kanal` + `ip_address` (+ `user_agent`).
- **Result:** `hasil`.

Narasi hasil rekonstruksi: peserta 17 membuat draf dan mengajukan formulir. Admin SILAU 19 menolak SKHU karena tidak terbaca, sehingga pendaftaran perlu revisi. Dua menit kemudian peserta mengunggah ulang SKHU dan mengajukan lagi. Admin SILAU memvalidasinya, dan pendaftaran Masuk Kuota. Admin Keuangan 3 lalu menerbitkan tagihan formulir.

**Temuan 2.6 — event tanpa aktor saat Action dipanggil di luar sesi login.** Sebagai pembanding, `pendaftaran#51` dibuat dengan skrip CLI (data uji refund). Event `ajukan_formulir`, `terbitkan_tagihan`, dan `unggah_bukti` di sana tercatat dengan `user_id` NULL (tampil sebagai "sistem"), padahal pelakunya peserta. Penyebabnya: Action itu mengambil aktor dari sesi login (`Auth::user()`), dan sesi tersebut kosong saat dipanggil dari CLI. Lewat web, aktor selalu terisi (lihat tabel di atas). Untuk proses terjadwal atau impor, aktor sebaiknya dikirim eksplisit supaya "Who" tidak ambigu.

**Integritas.** `php artisan audit:verifikasi-hash` → "Rantai audit utuh: 335 entri diperiksa." Tidak ada baris audit yang diubah setelah ditulis.

---

## BAB 3: KESIMPULAN

### 3.1 Individu (kb_p5)

Tabel `audit_logs` berhasil dibuat, dan setiap record dapat menjawab Who-What-When-Where-Result.

- **Login:** login sukses dan gagal tercatat dengan hasil berbeda (SUCCESS/200 dan FAILURE/401). Password tidak tersimpan, dan identifier pada login gagal disamarkan.
- **DML:** INSERT, UPDATE, dan DELETE pada `Tbl_Latihan_4342501012` menghasilkan tiga event pada `object_id` yang sama, sehingga riwayat data tetap dapat direkonstruksi walaupun barisnya sudah dihapus.
- **Role:** perubahan role `fahad_user` dari `fahad_role_viewer` ke `fahad_role_editor` tercatat dengan actor admin dan target yang terpisah.
- **Akses tanpa izin:** percobaan DELETE oleh user biasa ditolak MySQL (ERROR 1142) tanpa mengubah data dan dicatat sebagai DENIED/403. User biasa juga tidak dapat menulis ke `audit_logs`.

Temuan penting:
1. Di dalam trigger, `CURRENT_USER()` mencatat definer `root@localhost`, bukan pelaku. `USER()` menunjukkan akun sesi yang benar, tetapi trigger tetap tidak memiliki `request_id`.
2. `general_log` OFF, sehingga percobaan yang ditolak tidak meninggalkan jejak di server. Binlog tidak dapat menggantikan audit trail.
3. Nama tabel tersimpan huruf kecil karena `lower_case_table_names=1`, dan waktu tersimpan dalam UTC.
4. Simulasi login dengan password di dalam SQL berisiko bocor bila general log aktif.

Kesimpulannya, audit di sisi database berguna sebagai bukti tambahan, tetapi accountability pengguna harus berasal dari audit di application layer.

### 3.2 Tim (polibatam_verify)

1. Proyek sudah punya audit trail terpusat (`AuditLogger`). Field slide terpetakan ke `audit_logs` proyek, dan ada tambahan hash chain SHA-256. Hanya Super Admin yang dapat membaca lewat aplikasi; `pv_app` hanya SELECT/INSERT, dan `pv_report` tidak punya akses.
2. Login berhasil dan gagal tercatat sebagai event `login` dengan `hasil` berbeda dan alasan baku. Tidak ada password atau token di audit.
3. CREATE, UPDATE, DELETE pada data master track menghasilkan tiga event pada objek yang sama (`track#5`), lengkap dengan nilai sebelum dan sesudah, sehingga riwayat tetap ada setelah baris dihapus.
4. Perubahan role hanya dapat dilakukan Super Admin. Role lama dan baru tercatat, dan aktor berbeda dari target.
5. Akses peserta ke endpoint admin ditolak 403 (web dan JSON) tanpa perubahan data, dan tercatat `akses_ditolak`/`ditolak` beserta path dan IP.
6. Satu pendaftaran dapat direkonstruksi dari audit log saja: draf → ajukan → SKHU ditolak → unggah ulang → valid → Masuk Kuota → tagihan. Who-What-When-Where-Result terjawab. Rantai hash utuh.
7. Temuan tim:
   - Trigger tidak terlihat oleh `pv_app` (2.1).
   - Email tersimpan polos di `buat_akun_admin` (2.4).
   - Pesan `alasan` bahasa Inggris pada 403 (2.5).
   - Aktor kosong bila Action dipanggil di luar sesi login (2.6).

   Tidak ada yang diperbaiki; semuanya dicatat sebagai evidence.

## LAMPIRAN

### A. Script SQL Praktikum Individu

Berkas per langkah ada di [`minggu-09/individu/`](minggu-09/individu/), dan keluaran asli tiap langkah (password sudah disamarkan) ada di [`minggu-09/individu/hasil/`](minggu-09/individu/hasil/). Panduan pengambilan screenshot ada di [`minggu-09/individu/LANGKAH-EVIDENCE.md`](minggu-09/individu/LANGKAH-EVIDENCE.md).

```sql
-- Praktikum Minggu 9 - Database Auditing (Individu)
-- Muhammad Fahad Arifin - 4342501012 | Database: kb_p5 | MySQL 9.7
-- Password ditulis sebagai placeholder <...>; ganti saat dijalankan, samarkan di screenshot.

-- 00. RESET (jalankan sebagai root) -- hapus sisa latihan sebelumnya supaya audit_id mulai dari 1
-- Login: mysql -uroot -p --protocol=MEMORY
DROP TABLE IF EXISTS polibatam_verify.tbl_latihan_4342501012;   -- versi lama (trigger ikut terhapus)
USE kb_p5;
DROP TRIGGER IF EXISTS trg_latihan_4342501012_after_update;
DROP TABLE IF EXISTS tbl_latihan_4342501012, audit_logs, p9_users;
DROP USER IF EXISTS 'p9_app'@'127.0.0.1', 'fahad_user'@'127.0.0.1';
DROP ROLE IF EXISTS 'fahad_role_viewer', 'fahad_role_editor';

-- 1. TABEL AUDIT TERSTRUKTUR (sesi root)
USE kb_p5;
-- Gambar 1
CREATE TABLE audit_logs (
  audit_id    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id    VARCHAR(100) NULL,
  actor_type  VARCHAR(50)  NULL,
  event_type  VARCHAR(60)  NOT NULL,
  action      VARCHAR(60)  NULL,
  object_type VARCHAR(100) NULL,
  object_id   VARCHAR(100) NULL,
  route       VARCHAR(255) NULL,
  method      VARCHAR(10)  NULL,
  result      VARCHAR(30)  NOT NULL,
  status_code INT NULL,
  request_id  VARCHAR(100) NULL,
  ip_address  VARCHAR(45)  NULL,
  details     JSON NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- Gambar 2
DESCRIBE audit_logs;
-- Gambar 3
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address, details)
VALUES ('fahad_admin', 'admin', 'TEST_AUDIT', 'TEST_INSERT_MANUAL', 'audit_logs', 'TEST-4342501012',
  'mysql-cli/kb_p5', 'INSERT', 'SUCCESS', 200, 'req-mfa-0001', '127.0.0.1',
  JSON_OBJECT('catatan', 'uji pencatatan audit manual', 'sumber', 'mysql_cli'));
-- Gambar 4
SELECT audit_id, actor_id AS who, event_type AS what, created_at AS `when`,
       CONCAT(object_type, '#', object_id) AS `where`, result, status_code
FROM audit_logs WHERE event_type = 'TEST_AUDIT';
-- Gambar 5
SELECT audit_id, JSON_KEYS(details) AS kunci_details, details,
       LOWER(CAST(details AS CHAR)) REGEXP 'pass|token|secret|key' AS ada_secret
FROM audit_logs WHERE event_type = 'TEST_AUDIT';

-- 2. LOGIN BERHASIL & GAGAL (sesi root, simulasi application layer)
USE kb_p5;
-- Gambar 6: ganti <password demo Ayu> dengan password demo Ayu dari modul P5 (SAMARKAN di screenshot)
SELECT customer_id, name, email FROM customers
WHERE email = 'ayu@example.test'
  AND password_salted_hash_demo = SHA2(CONCAT(password_salt_demo, '<password demo Ayu>'), 256);
-- Gambar 7
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address)
VALUES ('1', 'customer', 'LOGIN_SUCCESS', 'LOGIN', 'customers', '1', 'simulasi/login', 'POST',
  'SUCCESS', 200, 'req-mfa-0002', '127.0.0.1');
SELECT audit_id, actor_id, actor_type, event_type, result, status_code, request_id, details
FROM audit_logs WHERE event_type = 'LOGIN_SUCCESS';
-- Gambar 8: password dummy yang sengaja salah
SELECT customer_id, name, email FROM customers
WHERE email = 'bima@example.test'
  AND password_salted_hash_demo = SHA2(CONCAT(password_salt_demo, 'salahDummy123'), 256);
-- Gambar 9
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, route, method,
  result, status_code, request_id, ip_address, details)
VALUES (NULL, 'unknown_or_unverified', 'LOGIN_FAILED', 'LOGIN', 'simulasi/login', 'POST',
  'FAILURE', 401, 'req-mfa-0003', '127.0.0.1',
  JSON_OBJECT('identifier_samaran', 'bi***@example.test', 'alasan', 'kredensial_tidak_valid'));
SELECT audit_id, actor_id, actor_type, event_type, result, status_code, details
FROM audit_logs WHERE event_type = 'LOGIN_FAILED';
-- Gambar 10
SELECT audit_id, actor_id, actor_type, event_type, result, status_code, created_at
FROM audit_logs WHERE event_type IN ('LOGIN_SUCCESS', 'LOGIN_FAILED') ORDER BY audit_id;
-- Gambar 11
SELECT audit_id, event_type,
       LOWER(CONCAT_WS('|', actor_id, route, request_id, CAST(details AS CHAR)))
         REGEXP 'password|pass|token|secret|salah' AS ada_secret
FROM audit_logs WHERE event_type IN ('LOGIN_SUCCESS', 'LOGIN_FAILED');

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

-- 4. PERUBAHAN ROLE (sesi root). Host 127.0.0.1 karena server memakai skip_name_resolve=ON.
USE kb_p5;
-- Gambar 17: ganti <password fahad_user> (SAMARKAN di screenshot)
CREATE ROLE 'fahad_role_viewer', 'fahad_role_editor';
GRANT SELECT ON kb_p5.tbl_latihan_4342501012 TO 'fahad_role_viewer';
GRANT SELECT, INSERT, UPDATE ON kb_p5.tbl_latihan_4342501012 TO 'fahad_role_editor';
CREATE USER 'fahad_user'@'127.0.0.1' IDENTIFIED BY '<password fahad_user>';
GRANT 'fahad_role_viewer' TO 'fahad_user'@'127.0.0.1';
SET DEFAULT ROLE ALL TO 'fahad_user'@'127.0.0.1';
-- Gambar 18
SHOW GRANTS FOR 'fahad_user'@'127.0.0.1';
-- Gambar 19
REVOKE 'fahad_role_viewer' FROM 'fahad_user'@'127.0.0.1';
GRANT 'fahad_role_editor' TO 'fahad_user'@'127.0.0.1';
SET DEFAULT ROLE ALL TO 'fahad_user'@'127.0.0.1';
SHOW GRANTS FOR 'fahad_user'@'127.0.0.1';
SELECT FROM_USER AS role_name, TO_USER, TO_HOST FROM mysql.role_edges WHERE TO_USER = 'fahad_user';
-- Gambar 20
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address, details)
VALUES ('fahad_admin', 'admin', 'ROLE_CHANGED', 'ASSIGN_ROLE', 'mysql_account', 'fahad_user@127.0.0.1',
  'mysql-cli/kb_p5', 'GRANT', 'SUCCESS', 200, 'req-mfa-0007', '127.0.0.1',
  JSON_OBJECT('old_role', 'fahad_role_viewer', 'new_role', 'fahad_role_editor'));
SELECT audit_id, actor_id AS admin_actor, object_id AS target_user,
       details->>'$.old_role' AS old_role, details->>'$.new_role' AS new_role, result, created_at
FROM audit_logs WHERE event_type = 'ROLE_CHANGED';

-- 5.1 (sesi root) Gambar 21
USE kb_p5;
INSERT INTO Tbl_Latihan_4342501012 (nama_item, kategori, jumlah) VALUES ('Pulpen Dummy', 'ATK', 8);
SET @obj_id = LAST_INSERT_ID();
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address)
VALUES ('fahad_admin', 'admin', 'DATA_INSERT', 'CREATE_LATIHAN', 'tbl_latihan_4342501012', @obj_id,
  'kb_p5/tbl_latihan_4342501012', 'INSERT', 'SUCCESS', 201, 'req-mfa-0008', '127.0.0.1');
SELECT * FROM Tbl_Latihan_4342501012;

-- 5.2-5.3 SESI BARU sebagai user biasa:  mysql -ufahad_user -p -h127.0.0.1
USE kb_p5;
-- Gambar 22
SELECT USER(), CURRENT_USER(), CURRENT_ROLE();
SELECT id, nama_item, kategori, jumlah FROM tbl_latihan_4342501012;
-- Gambar 23 (dua ERROR 1142 = evidence)
DELETE FROM tbl_latihan_4342501012 WHERE id = 2;
SELECT COUNT(*) AS jumlah_baris FROM tbl_latihan_4342501012 WHERE id = 2;
INSERT INTO audit_logs (event_type, result) VALUES ('FAKE_EVENT', 'SUCCESS');

-- 5.4 (kembali ke sesi root) Gambar 24
USE kb_p5;
INSERT INTO audit_logs (actor_id, actor_type, event_type, action, object_type, object_id,
  route, method, result, status_code, request_id, ip_address, details)
VALUES ('fahad_user', 'user', 'UNAUTHORIZED_ACTION', 'DELETE_LATIHAN', 'tbl_latihan_4342501012', '2',
  'kb_p5/tbl_latihan_4342501012', 'DELETE', 'DENIED', 403, 'req-mfa-0009', '127.0.0.1',
  JSON_OBJECT('mysql_error', 1142, 'alasan', 'fahad_role_editor tidak punya privilege DELETE'));
SELECT audit_id, actor_id, event_type, action, object_id, result, status_code, details
FROM audit_logs WHERE event_type = 'UNAUTHORIZED_ACTION';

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

-- 6. SESI fahad_user. Gambar 26
USE kb_p5;
SELECT USER(), CURRENT_USER();
UPDATE tbl_latihan_4342501012 SET jumlah = 12 WHERE id = 2;
SELECT id, nama_item, jumlah FROM tbl_latihan_4342501012;

-- 6. (sesi root) Gambar 27
USE kb_p5;
SELECT audit_id, actor_id, actor_type, event_type, object_id,
       details->>'$.session_user' AS session_user, request_id, created_at
FROM audit_logs WHERE actor_type = 'database_account';

-- 7. LOGGING DBMS (sesi root). Gambar 28
SHOW VARIABLES WHERE Variable_name IN ('general_log', 'general_log_file', 'log_bin', 'log_error', 'log_output', 'time_zone');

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
```

### B. Dokumentasi Tim Pengerjaan

`<tempel foto/screenshot dokumentasi tim>`

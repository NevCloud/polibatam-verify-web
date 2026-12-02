# Laporan Praktikum Minggu 08 — Security Assessment Sistem Basis Data

RPL318 Keamanan Basis Data · Ganjil 2026/2027 · TP3.1

| | |
|---|---|
| Nama / NIM | `<isi>` |
| Tim PBL | `<isi>` — Polibatam Verify |
| Anggota tim | `<Nama 1>`, `<Nama 2>`, `<Nama 3>`, `<Nama 4>` |

**Aturan evidence (berlaku untuk semua screenshot):** samarkan password, token, `APP_KEY`, `NIK_HMAC_KEY`, isi `.env`, dan secret lain sebelum screenshot. Kolom "Langkah evidence" di bawah adalah langkah yang dijalankan; tempel screenshot query + hasilnya tepat di bawah setiap langkah, beri keterangan gambar. Jika muncul error yang **bukan** kesalahan ketik (human error), jangan diperbaiki: jadikan temuan dan terjemahkan maksud error-nya.

Level risiko yang dipakai: **Tinggi** (dapat langsung membocorkan/mengubah data), **Sedang** (melemahkan kontrol, butuh kondisi lain), **Rendah** (praktik kurang baik, dampak kecil), **Info** (kontrol sudah sesuai).

---

## Bab 1. Latihan Individu (database latihan `kb_p5`)

Database latihan dibuat dari `kb_p5.sql` (Praktikum Minggu 05): tabel `customers`, `accounts`, view `v_customer_public`, `v_customer_contact`, `v_account_summary`, dan akun `p5_viewer@localhost`.

**Persiapan:** jalankan `kb_p5.sql` sebagai root (`mysql -u root -p < kb_p5.sql`).

> **Catatan lingkungan (laptop ini):** MySQL memakai `skip_name_resolve=ON`. Akun yang dibuat untuk host `localhost` (root dan `p5_viewer`) **ditolak** saat login lewat TCP 127.0.0.1 dengan `ERROR 1045 (28000): Access denied for user '...'@'127.0.0.1'`, walaupun password benar. Ini bukan human error: screenshot error ini dan masukkan sebagai temuan di nomor 1 dan 3. Untuk melanjutkan praktikum, nonaktifkan sementara `skip_name_resolve` di `my.ini` (beri `;` di depannya), restart MySQL, lalu aktifkan lagi setelah selesai.

### 1.1 Pemeriksaan DB account

| | |
|---|---|
| Akun yang dipilih | `p5_viewer`@`localhost` (non-admin) |
| Fungsi | Akun baca-saja untuk melihat data pelanggan **tanpa kolom sensitif**, hanya lewat view `v_customer_public`, `v_customer_contact`, `v_account_summary` |
| Penilaian host | **Sesuai** — `localhost` hanya menerima koneksi dari mesin yang sama, tidak dari jaringan |

**Langkah evidence**
1. Login root, jalankan:
   ```sql
   SELECT User, Host, account_locked, password_expired
   FROM mysql.user ORDER BY User, Host;
   ```
2. Tandai baris `p5_viewer | localhost | N | N` pada screenshot.
3. Coba login `mysql -u p5_viewer -p` (dengan `skip_name_resolve=ON`) → screenshot `ERROR 1045 ... '@'127.0.0.1'`.

**Temuan**
- **Info:** host `p5_viewer` sudah sempit (`localhost`), akun tidak terkunci dan password tidak kedaluwarsa.
- **Sedang:** akun tidak punya kebijakan `FAILED_LOGIN_ATTEMPTS`/`PASSWORD_LOCK_TIME` dan `PASSWORD EXPIRE` → rawan tebak password berulang. Mitigasi: `ALTER USER 'p5_viewer'@'localhost' FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;`
- **Rendah (evidence error):** `ERROR 1045` untuk `@'127.0.0.1'` berarti server tidak menerjemahkan 127.0.0.1 menjadi `localhost` (efek `skip_name_resolve`), jadi akun `@localhost` tidak cocok dengan koneksi TCP. Akun ada tetapi tidak dapat dipakai dari klien TCP.

### 1.2 Pemeriksaan Privilege

**Langkah evidence**
1. Sebagai root: `SHOW GRANTS FOR 'p5_viewer'@'localhost';`
2. Hasil yang diharapkan:
   ```
   GRANT USAGE ON *.* TO `p5_viewer`@`localhost`
   GRANT SELECT ON `kb_p5`.`v_account_summary` TO `p5_viewer`@`localhost`
   GRANT SELECT ON `kb_p5`.`v_customer_contact` TO `p5_viewer`@`localhost`
   GRANT SELECT ON `kb_p5`.`v_customer_public` TO `p5_viewer`@`localhost`
   ```

| Privilege | Dibutuhkan? | Alasan |
|---|---|---|
| `SELECT` pada `v_customer_public` | Ya | menampilkan nama + email |
| `SELECT` pada `v_customer_contact` | Ya | menampilkan nama + telepon |
| `SELECT` pada `v_account_summary` | Ya | menampilkan pemilik akun tanpa saldo |
| `INSERT/UPDATE/DELETE`, `DROP`, `GRANT OPTION` pada `customers` | **Tidak** | akun hanya untuk membaca |

**Temuan**
- **Info:** privilege sudah proporsional (least privilege): hanya `SELECT` di tingkat view, tidak ada akses tabel sumber.
- **Rendah:** `FLUSH PRIVILEGES` di script tidak diperlukan setelah `GRANT` (hanya perlu bila tabel `mysql.*` diubah langsung). Tidak berbahaya, tetapi menunjukkan script belum rapi.
- Skenario kerentanan bila berlebih: jika `p5_viewer` diberi `SELECT ON kb_p5.*`, ia dapat membaca `identity_no` dan `password_demo` (plaintext) langsung dari `customers`.

### 1.3 Pemeriksaan Authentication

**Langkah evidence**
1. **Success:** `mysql -h localhost -u p5_viewer -p` dengan password benar (`skip_name_resolve` sementara OFF), lalu `SELECT CURRENT_USER();` → `p5_viewer@localhost`.
2. **Failure:** `mysql -h localhost -u p5_viewer -p` dengan password salah → `ERROR 1045 (28000): Access denied for user 'p5_viewer'@'localhost' (using password: YES)`.
3. Samarkan password yang terketik (jangan pakai `-p<password>` di baris perintah, karena tersimpan di riwayat terminal).

**Temuan**
- **Info:** MySQL menolak password salah dengan pesan umum (tidak memberi tahu apakah user atau password yang salah).
- **Sedang:** password akun latihan tertulis jelas di `kb_p5.sql` (`IDENTIFIED BY '...'`) dan di komentar "Password: ...". Siapa pun yang memegang file dapat login.

### 1.4 Pemeriksaan Authorization

| Skenario | User | Object | Operation | Expected |
|---|---|---|---|---|
| Allowed | `p5_viewer` | view `kb_p5.v_customer_contact` | `SELECT * FROM v_customer_contact;` | Berhasil, 2 baris (customer_id, name, phone) |
| Forbidden | `p5_viewer` | tabel `kb_p5.customers` | `SELECT identity_no FROM customers;` | `ERROR 1142 (42000): SELECT command denied to user 'p5_viewer'@'localhost' for table 'customers'` |

**Langkah evidence:** login sebagai `p5_viewer`, `USE kb_p5;`, jalankan kedua query, screenshot keduanya.

**Temuan**
- **Info:** view berhasil menyembunyikan kolom sensitif; akses tabel sumber ditolak (`1142` = perintah tidak diizinkan untuk akun ini pada objek tersebut).

### 1.5 Pemeriksaan Sensitive Data

| Table.Field | Sensitivitas | CIA | Kontrol yang ada (evidence) | Kontrol yang diharapkan |
|---|---|---|---|---|
| `customers.password_demo` | Sangat tinggi | C / I | **Tidak ada** — tersimpan plaintext (`SELECT password_demo FROM customers;`) | hash adaptif (bcrypt/argon2), kolom plaintext dihapus |
| `customers.identity_no` | Tinggi | C / I | Disembunyikan dari `p5_viewer` lewat view; salinan terenkripsi `identity_cipher` | plaintext dihapus setelah enkripsi; akses dibatasi |
| `accounts.balance` | Tinggi | I / A | Perubahan dalam `START TRANSACTION … COMMIT/ROLLBACK`; disembunyikan dari view `v_account_summary` | transaksi + otorisasi perubahan |

**Langkah evidence:** `DESCRIBE customers; DESCRIBE accounts;` lalu screenshot (tanpa menampilkan isi kolom sensitif).

**Temuan**
- **Tinggi:** `password_demo` plaintext.
- **Sedang:** `identity_no` plaintext tetap ada di samping `identity_cipher`, jadi enkripsi tidak menambah perlindungan.

### 1.6 Pemeriksaan Database Credentials

**Contoh konfigurasi tersanitasi**
```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kb_p5
DB_USERNAME=p5_viewer
DB_PASSWORD=<disamarkan>
```

**Mengapa akun aplikasi dan root dipisah:** root punya semua privilege (DROP, CREATE USER, GRANT). Bila credential aplikasi bocor dan itu root, penyerang menguasai seluruh server. Dengan akun terpisah, kebocoran hanya berdampak sebatas privilege akun tersebut (di sini: baca 3 view).

**Evidence yang cukup tanpa membuka secret:** `SELECT CURRENT_USER();`, `SHOW GRANTS`, dan potongan konfigurasi dengan `DB_PASSWORD=<disamarkan>`.

**Temuan**
- **Sedang:** password `p5_viewer` dan key AES `'P5-Lab-Key-Only'` hard-coded di `kb_p5.sql`.
- **Sedang:** perintah backup/restore di Bagian 6 memakai `root`.

### 1.7 Pemeriksaan Backup

**Langkah evidence**
1. `mysqldump -u root -p --databases kb_p5 --result-file=kb_p5_YYYYMMDD.sql` (di PowerShell pakai `--result-file`, bukan `>`, agar file tidak jadi UTF-16).
2. Catat metadata: `Get-Item kb_p5_YYYYMMDD.sql | Select Name, Length, LastWriteTime` dan `Get-FileHash kb_p5_YYYYMMDD.sql`.
3. Restore ke database lain (bukan menimpa): `CREATE DATABASE kb_p5_restore;` lalu `mysql -u root -p kb_p5_restore < kb_p5_YYYYMMDD.sql` (hapus baris `CREATE DATABASE/USE kb_p5` di dump, atau dump tanpa `--databases`).
4. Bandingkan: `SELECT COUNT(*) FROM kb_p5.customers;` vs `kb_p5_restore.customers`.

| | |
|---|---|
| Nama file | `kb_p5_YYYYMMDD.sql` |
| Waktu | `<timestamp dari LastWriteTime>` |
| Scope | database `kb_p5` (tabel, view; **tidak** termasuk akun `p5_viewer` dan grant-nya) |
| Restore | tested / not tested `<isi>` |

**Temuan**
- **Sedang:** backup memakai root dan file dump disimpan di folder kerja tanpa pembatasan akses.
- **Sedang:** scope dump tidak mencakup akun & grant; setelah restore di server baru `p5_viewer` harus dibuat ulang.
- Jika restore belum dicoba: **"restore belum diverifikasi"** (jangan ditulis "backup tidak ada").

### 1.8 Pemeriksaan Encryption

| Tipe data | Perlu dipulihkan? | Teknik tepat | Kondisi di `kb_p5` |
|---|---|---|---|
| Password | Tidak (cukup dicocokkan) | Hash adaptif + salt (bcrypt/argon2) | `password_hash_demo` = SHA2 tanpa salt; `password_salted_hash_demo` = SHA2 + salt statis |
| Nomor identitas / kartu | Ya (perlu dibaca petugas) | Enkripsi (AES) dengan key di luar DB | `AES_ENCRYPT(..., 'P5-Lab-Key-Only')` |

**Langkah evidence:** jalankan query Bagian 3 (`SHA2` input sama → hash sama) dan Bagian 4 (`HEX(identity_cipher)` lalu `AES_DECRYPT`).

**Temuan**
- **Tinggi:** SHA2 tanpa salt → input sama menghasilkan hash sama (terlihat pada `hash_input_1` = `hash_input_2_sama`), rentan rainbow table. SHA2 juga terlalu cepat untuk password.
- **Sedang:** salt `salt-<id>-P5` dapat ditebak.
- **Sedang:** key AES ditulis di query; siapa pun yang melihat query log/riwayat dapat mendekripsi. `AES_ENCRYPT` bawaan memakai mode ECB (`block_encryption_mode=aes-128-ecb`), sehingga plaintext sama menghasilkan ciphertext sama.

### 1.9 Pemeriksaan Access Restriction

| | |
|---|---|
| Object | view `kb_p5.v_account_summary` (account_id, owner_name) |
| Principal | `p5_viewer`@`localhost` |
| Allowed | `SELECT * FROM v_account_summary;` |
| Forbidden | `SELECT balance FROM accounts;` → `ERROR 1142` ; `UPDATE accounts SET balance=0;` → `ERROR 1142` |

**Langkah evidence:** login `p5_viewer`, jalankan ketiga query, screenshot. **Jangan** menguji dengan `DROP`/`DELETE` pada data asli.

**Temuan:** **Info** — pembatasan kolom lewat view + host `localhost` + privilege per-objek sudah berjalan.

### 1.10 Pemeriksaan Error Handling

**Langkah evidence (input invalid yang aman)**
1. Catat kondisi awal: `SELECT * FROM accounts ORDER BY account_id;`
2. Transaksi dengan satu langkah gagal:
   ```sql
   START TRANSACTION;
   UPDATE accounts SET balance = balance - 100000 WHERE account_id = 1;
   INSERT INTO accounts(account_id, owner_name, balance) VALUES (2, 'Duplikat', 0); -- ERROR 1062 Duplicate entry '2' for key 'accounts.PRIMARY'
   SELECT * FROM accounts ORDER BY account_id;   -- langkah 1 MASIH tercatat dalam sesi ini
   ROLLBACK;
   SELECT * FROM accounts ORDER BY account_id;   -- kembali ke kondisi awal
   ```

**Temuan**
- **Sedang:** MySQL **tidak** otomatis membatalkan seluruh transaksi saat satu statement gagal; langkah sebelumnya tetap ada sampai `ROLLBACK`. Bila aplikasi lupa rollback dan langsung `COMMIT`, terjadi partial update.
- **Info:** pesan `ERROR 1062` hanya menyebut key duplikat, tidak membocorkan isi tabel lain. Pesan ini tidak boleh diteruskan mentah ke pengguna aplikasi.

### 1.11 Pemeriksaan Logging

**Log latihan:** error log MySQL `C:\laragon\data\mysql-9\mysqld.log` (`log_error_verbosity=3` mencatat login gagal).

**Langkah evidence**
1. Lakukan login gagal `p5_viewer` (langkah 1.3).
2. `Select-String -Path C:\laragon\data\mysql-9\mysqld.log -Pattern "Access denied" | Select -Last 3`
3. Tandai pada screenshot:

| Actor | Action | Object | Timestamp | Result |
|---|---|---|---|---|
| `p5_viewer` dari `localhost` | login | server MySQL | timestamp awal baris (UTC) | denied |

**Temuan**
- **Data yang tidak boleh tercatat:** password. MySQL hanya mencatat `using password: YES`, bukan isinya. Namun bila `general_log=ON`, query `CREATE USER ... IDENTIFIED BY` dan `AES_ENCRYPT(..., 'key')` dapat ikut tercatat (MySQL menyamarkan password pada `CREATE USER`, tetapi **tidak** menyamarkan key AES di query) → general log tetap OFF.
- **Sedang:** tidak ada audit log akses data (siapa membaca view apa); error log hanya mencatat kegagalan login.

---

## Bab 2. Latihan Tim (database proyek `polibatam_verify`)

**Scope arsitektur:** Mobile App (Flutter, belum dibuat) → REST API `/api/v1` (Laravel Sanctum) → Laravel 13 → credential `.env` → akun MySQL `pv_app` → database `polibatam_verify` (tabel + VIEW).

| Aset | Nilai |
|---|---|
| Nama database | `polibatam_verify` (tes otomatis: `polibatam_verify_test`) |
| Akun MySQL Laravel | `pv_app`@`127.0.0.1` (koneksi `mysql`, runtime web/API/queue) |
| Host | MySQL 9.7 di laptop pusat, `bind-address=127.0.0.1`; Laravel terhubung ke `127.0.0.1:3306` |
| Tabel data sensitif | `users`, `pendaftarans`, `refunds`, `tagihans`, `bukti_pembayarans`, `dokumens`/`dokumen_versis`, `audit_logs`, `personal_access_tokens`, `sessions` |
| Authentication | Web: Fortify session + TOTP wajib admin. API: login → `challenge_token` → TOTP → token Sanctum 12 jam |
| Authorization | `spatie/laravel-permission` (role: peserta, peserta_didik, admin_silau, admin_keuangan, admin_track, super_admin) + Policy |
| Backup | Script `database/paket-db/ops/backup-db.ps1` dengan akun `pv_backup` → `C:\backup\polibatam-verify\` |
| Log | `audit_logs` (hash chain), `storage/logs/laravel.log` (tersamarkan), error log MySQL |

> Kolom **Dikerjakan oleh** wajib diisi nama anggota pada setiap langkah.

### 2.1 Database account — account inventory
**Dikerjakan oleh:** `<nama>`

**Langkah evidence**
1. Login sebagai admin DB (root atau `pv_dba`; root hanya bisa bila `skip_name_resolve` OFF, lihat catatan Bab 1):
   ```sql
   SELECT User, Host, account_locked, password_expired
   FROM mysql.user WHERE User LIKE 'pv\_%' OR User = 'root' ORDER BY User, Host;
   ```
2. Tunjukkan `.env` **tersanitasi** (hanya baris `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD=<disamarkan>`).
3. Buktikan akun runtime: `php artisan db:show` → baris `Username ... pv_app`.

| Akun | Host | Jenis | Fungsi |
|---|---|---|---|
| `root` | `localhost` | Admin | Instalasi awal saja, berpassword |
| `pv_dba` | `127.0.0.1` | Admin DB proyek | Kelola skema/akun `polibatam_verify`, `FAILED_LOGIN_ATTEMPTS 5` |
| `pv_migrator` | `127.0.0.1` | Deploy | Migration; **ACCOUNT LOCK** di luar deploy |
| `pv_app` | `127.0.0.1` | Aplikasi | Runtime Laravel (web, API, queue, scheduler) |
| `pv_report` | `127.0.0.1` | Aplikasi (laporan) | SELECT pada 4 VIEW |
| `pv_backup` | `127.0.0.1` | Operasional | `mysqldump` hanya-baca |
| `pv_test` | `127.0.0.1` | Tes lokal | Pest pada `polibatam_verify_test` |

**Temuan**
- **Info:** runtime tidak memakai root; setiap akun punya fungsi tunggal dan host sempit `127.0.0.1`.
- **Rendah:** `pv_test` mendapat ALL pada DB tes; tidak boleh ada di server produksi.
- **Rendah (evidence error):** root `@localhost` tidak bisa login lewat TCP karena `skip_name_resolve=ON` (`ERROR 1045 ... '@'127.0.0.1'`). Ini efek samping kontrol keamanan, bukan kebocoran; tetapi prosedur admin darurat perlu ditulis.

### 2.2 Privilege — privilege assessment
**Dikerjakan oleh:** `<nama>`

**Langkah evidence**
1. Sebagai root/`pv_dba`: `SHOW GRANTS FOR 'pv_app'@'127.0.0.1';` dan `SHOW GRANTS FOR 'pv_report'@'127.0.0.1';` (`pv_dba` lokal tidak diberi hak membaca `mysql.user`; bila ditolak, catat errornya dan jalankan sebagai root).
2. Bandingkan dengan fitur (sumber: `database/paket-db/sql/05_grants_dan_kunci.sql`):

| Fitur / endpoint | Tabel | Privilege `pv_app` | Sesuai? |
|---|---|---|---|
| Lihat antrean & detail verifikasi (`GET /api/v1/verifikasi-berkas`) | `pendaftarans`, `dokumens` | SELECT, INSERT, UPDATE (tanpa DELETE) | Ya — data domain tidak pernah dihapus, hanya ganti status |
| Keputusan dokumen (`PUT …/dokumen/{id}`) | `verifikasi_dokumens` | SELECT, INSERT | Ya — riwayat keputusan append-only |
| Lunas/tolak pembayaran (`POST …/lunas`) | `tagihans` | SELECT, INSERT, UPDATE | Ya |
| Tarif berversi | `tarifs` | SELECT, INSERT | Ya — versi lama tidak diubah |
| Audit | `audit_logs` | SELECT, INSERT | Ya — tidak bisa UPDATE/DELETE |
| Hapus track/peminatan belum dipakai (P07) | `tracks`, `peminatans`, `peminatan_periodes` | + DELETE | Ya, dijaga Action + FK RESTRICT |
| Logout / cabut token | `sessions`, `personal_access_tokens` | + DELETE | Ya |
| DDL (CREATE/ALTER/DROP), GRANT OPTION, akses `mysql.*` | — | **Tidak ada** | Sesuai |

**Temuan**
- **Info:** privilege diberikan per tabel, bukan `polibatam_verify.*`; tidak ada DDL/admin privilege.
- **Rendah:** `pv_app` punya SELECT penuh pada `users` dan `pendaftarans` (termasuk kolom terenkripsi/hash). Perlu karena ORM membaca seluruh kolom; perlindungan bergantung pada enkripsi + `$hidden` di model.

### 2.3 Authentication — authentication test
**Dikerjakan oleh:** `<nama>`

**Langkah evidence (Postman, token disamarkan)**
1. Tanpa token: `GET http://polibatam-verify.test/api/v1/verifikasi-berkas` (header `Accept: application/json`) → **401** `{"success":false,"message":"...","code":"UNAUTHENTICATED"}`.
2. Login gagal: `POST /api/v1/auth/login` dengan password salah → **422** pesan umum "Email atau password salah".
3. Login sukses: `POST /api/v1/auth/login` (email admin SILAU yang sudah memasang TOTP) → **200** `challenge_token`; lalu `POST /api/v1/auth/two-factor` dengan kode TOTP → **200** token (samarkan).
4. Rate limit: kirim login salah 11× dalam 1 menit → **429**.
5. Laravel ke MySQL: `php artisan db:show` (Username `pv_app`) dan, sebagai `pv_app`, `SELECT CURRENT_USER();` → `pv_app@127.0.0.1`.

**Temuan**
- **Info:** semua endpoint selain login/two-factor berada di `auth:sanctum` (`routes/api.php`); token hanya terbit setelah TOTP; kunci akun per email setelah gagal berturut-turut (`app/Services/KunciLogin.php`).
- **Tinggi (riwayat repo):** token Sanctum asli pernah ter-commit di `postman/uji-p06.postman_environment.example.json` (commit `2b3302a`, sudah dikosongkan di `5538b36`). Token di riwayat git harus dicabut.

### 2.4 Authorization — allowed/forbidden test
**Dikerjakan oleh:** `<nama>`

| Role | Operasi | Expected |
|---|---|---|
| Admin SILAU (token) | `GET /api/v1/verifikasi-berkas` | **200** |
| Admin SILAU (token) | `GET /api/v1/verifikasi-pembayaran` | **403** `FORBIDDEN` |
| Admin Keuangan (token) | `GET /api/v1/verifikasi-pembayaran` | **200** |
| Admin Keuangan (token) | `GET /api/v1/verifikasi-berkas` | **403** |
| Peserta (web) | buka `/admin/verifikasi-berkas` | **403** |
| Peserta (web) | buka `/pendaftaran/<nomor milik peserta lain>` | **403/404** (Policy `PendaftaranPolicy`) |

**Hubungan dengan privilege DB (uji aman, non-destruktif):**
```sql
-- sebagai pv_app
SELECT COUNT(*) FROM tagihans;                 -- allowed
SELECT user FROM mysql.user;                   -- ERROR 1142 (forbidden)
-- sebagai pv_report
SELECT COUNT(*) FROM v_rekap_pembayaran;       -- allowed
SELECT COUNT(*) FROM tagihans;                 -- ERROR 1142 (forbidden: hanya VIEW)
```
Jangan menguji dengan `DROP`/`DELETE` pada data proyek.

**Temuan**
- **Info:** otorisasi dua lapis. Aplikasi membedakan role (middleware `role:admin_silau` / `role:admin_keuangan`); DB membatasi apa yang bisa dilakukan akun Laravel.
- **Sedang:** semua role aplikasi memakai **satu** akun DB `pv_app`. Bila ada bug otorisasi di aplikasi, DB tidak bisa membedakan admin SILAU dari Keuangan. Mitigasi: audit log mencatat role pelaku; pemisahan akun DB per role tidak praktis untuk Laravel.

### 2.5 Sensitive data — sensitive data inventory
**Dikerjakan oleh:** `<nama>`

**Langkah evidence:** `DESCRIBE users; DESCRIBE pendaftarans; DESCRIBE refunds;` (tanpa SELECT isi) + potongan model yang menunjukkan cast/`$hidden`.

| Table.Field | Sensitivitas | CIA | Kontrol saat ini (evidence) | Tidak boleh muncul di |
|---|---|---|---|---|
| `users.password` | Sangat tinggi | C / I | bcrypt cost 12 (cast `hashed`, `User.php:64`), `$hidden` | semua response & log |
| `users.two_factor_secret`, `two_factor_recovery_codes` | Sangat tinggi | C | dienkripsi Fortify, `$hidden` | semua response & log |
| `pendaftarans.nik_terenkripsi` | Tinggi | C / I | cast `encrypted` AES-256 (`Pendaftaran.php:72`), `$hidden` | response API, ekspor; tampil hanya tersamar `2171 •••• •••• 0427` |
| `pendaftarans.nik_hash` | Tinggi | C | HMAC-SHA256 kunci `NIK_HMAC_KEY` terpisah | semua response |
| `refunds.no_rekening_terenkripsi` | Tinggi | C | cast `encrypted` (`Refund.php:28`) | response, log |
| `tagihans.nominal*`, `status` | Tinggi | I / A | integer Rupiah, state machine, optimistic lock 409 | — |
| `bukti_pembayarans.path`, `dokumen_versis.path` | Tinggi | C | disk `private` + nama acak, `$hidden`, URL bertanda tangan 15 menit | response langsung |
| `personal_access_tokens.token` | Sangat tinggi | C | disimpan sebagai SHA-256 oleh Sanctum | semua |
| `audit_logs.*` | Tinggi | I / A | INSERT-only untuk `pv_app` + trigger tolak UPDATE/DELETE + hash chain | — |

**Temuan**
- **Rendah:** `rekening_institusis.nomor_rekening` tidak dienkripsi (keputusan A-62: rekening institusi bersifat publik untuk transfer). Didokumentasikan sebagai keputusan, bukan kelalaian.
- **Info:** tidak ada password plaintext di DB proyek.

### 2.6 Database credentials — credential handling assessment
**Dikerjakan oleh:** `<nama>`

**Langkah evidence**
1. Verifikasi DB_USERNAME: `.env` tersanitasi → `DB_USERNAME=pv_app`.
2. `.env` tidak ikut repo: `git check-ignore -v .env` → `.gitignore:3:.env`.
3. Berkas rahasia lain diabaikan git: `git check-ignore -v database/paket-db/Password.txt "database/paket-db/recovery code.txt" database/paket-db/sql/00_terisi.sql database/paket-db/sql/07_terisi.sql`.
4. Cari secret di riwayat: `git log -p -- postman/uji-p06.postman_environment.example.json doc/uji/P06.md` (screenshot dengan nilai disamarkan).
5. Template tanpa secret: `.env.example` → `DB_PASSWORD=""`, `NIK_HMAC_KEY=`.

**Temuan**
- **Info:** runtime memakai `pv_app`, credential dipisah per fungsi (app/report/migrator/backup/dba), `.env` tidak di-commit, `config/database.php` hanya membaca `env()`.
- **Tinggi:** token Sanctum asli pernah ter-commit di file contoh Postman (lihat 2.3).
- **Sedang:** `doc/uji/P06.md` memuat password akun uji dalam teks (ter-commit). Ganti dengan placeholder dan ubah password akun tersebut.
- **Sedang:** `Password.txt` dan `recovery code.txt` disimpan di folder proyek (walau di-ignore). Lebih aman dipindah ke password manager.

### 2.7 Backup — backup/recovery assessment
**Dikerjakan oleh:** `<nama>`

**Langkah evidence**
1. Tunjukkan kontrol yang ada: `database/paket-db/ops/backup-db.ps1` (akun `pv_backup` hanya-baca, `--single-transaction --triggers`, nama `polibatam_verify_<UTC>.sql`, checksum `.sha256`), `restore-db.ps1`, `uji/06_verifikasi_restore.sql`.
2. Privilege akun backup: `SHOW GRANTS FOR 'pv_backup'@'127.0.0.1';` → `SELECT, SHOW VIEW, TRIGGER, EVENT ON polibatam_verify.*`.
3. Cek file backup: `Get-ChildItem C:\backup\polibatam-verify` → metadata (nama, ukuran, waktu). **Jangan** unggah isi dump.
4. Bila restore dilakukan: restore ke `polibatam_verify_restore` (bukan DB utama), jalankan `uji/06_verifikasi_restore.sql`, bandingkan jumlah baris.

| | |
|---|---|
| Nama file | `polibatam_verify_YYYYMMDDTHHMMSSZ.sql` |
| Waktu | `<isi>` |
| Scope | database `polibatam_verify` (tabel, view, trigger); tidak termasuk akun MySQL, `.env`, dan berkas unggahan `storage/app/private` |
| Restore | tested / not tested `<isi>` |

**Temuan**
- **Sedang:** saat diperiksa di laptop pusat, folder `C:\backup\polibatam-verify` **belum ada**, artinya script backup tersedia tetapi belum ada bukti backup terjadwal dijalankan. Tulis sebagai *existing control: script + akun backup; gap: belum ada jadwal dan bukti restore*.
- **Sedang:** scope dump tidak mencakup berkas unggahan peserta (`storage/app/private`), padahal dokumen & bukti bayar adalah data utama.

### 2.8 Encryption — protection assessment
**Dikerjakan oleh:** `<nama>`

**Field dipilih:** NIK peserta.

| Opsi | Dipakai? | Alasan |
|---|---|---|
| Encryption | **Ya** — `nik_terenkripsi` (AES-256-CBC + MAC, Laravel `encrypted`, kunci `APP_KEY`) | Admin perlu membaca NIK asli saat verifikasi |
| Hashing | **Ya** — `nik_hash` HMAC-SHA256 (`app/Services/NikHasher.php`) | Cek duplikat NIK tanpa dekripsi |
| Masking | **Ya** — `NikHasher::samarkan()` | Tampilan umum |
| Restriction | **Ya** — `$hidden`, Policy, VIEW tidak memuat NIK | |
| Tidak disimpan | Tidak | NIK wajib menurut pedoman program |

**Langkah evidence (data dummy):**
```sql
SELECT id, LEFT(nik_terenkripsi, 30) AS cipher_awal, LEFT(nik_hash, 16) AS hash_awal FROM pendaftarans LIMIT 2;
```
→ terlihat ciphertext base64 (`eyJpdiI6...`), bukan 16 digit angka. Kode: `app/Models/Pendaftaran.php:72`.

**Temuan**
- **Info:** plaintext NIK tidak tersimpan di DB; kunci enkripsi (`APP_KEY`) dan kunci hash (`NIK_HMAC_KEY`) terpisah dan di luar DB.
- **Sedang:** rotasi `APP_KEY` belum punya prosedur re-enkripsi; bila `APP_KEY` diganti tanpa migrasi, NIK lama tidak bisa dibaca.

### 2.9 Access restriction — scope restriction assessment
**Dikerjakan oleh:** `<nama>`

**Langkah evidence**
1. Host: `SELECT User, Host FROM mysql.user WHERE User LIKE 'pv\_%';` → semua `127.0.0.1`.
2. Server: `SELECT @@bind_address, @@skip_name_resolve, @@local_infile;` → `127.0.0.1`, `1`, `0`.
3. View untuk laporan: `SHOW FULL TABLES WHERE Table_type='VIEW';` → `v_data_pendaftaran`, `v_antrean_verifikasi_berkas`, `v_rekap_pembayaran`, `v_status_refund`.
4. `pv_report` hanya VIEW (uji 2.4).

**Temuan**
- **Info:** pembatasan berlapis: host `127.0.0.1`, privilege per tabel, `pv_report` hanya VIEW, VIEW `v_data_pendaftaran` membuang Draf (Draf tidak terlihat admin).
- **Sedang (praktikum):** modul menyarankan DB dipusatkan dan diakses anggota lain lewat jaringan, tetapi `bind-address=127.0.0.1` + akun `@127.0.0.1` menolak koneksi dari laptop lain. Jangan membuka ke `%`; bila perlu akses tim, buat akun baca-saja per anggota dengan host IP spesifik (`'pv_tim1'@'192.168.x.y'`) dan hapus setelah praktikum.

### 2.10 Error handling — failure-path assessment
**Dikerjakan oleh:** `<nama>`

**Proses multi-step dipilih:** verifikasi pembayaran formulir → Lunas → terbit NPD (`VerifikasiPembayaran` + `TerbitkanNpd`, dalam `DB::transaction`).

**Failure path aman:** tandai Lunas sebuah tagihan formulir yang pendaftarannya **belum** Masuk Kuota (gerbang ganda BR-39).

**Langkah evidence**
1. Sebelum: `SELECT kode_referensi, status, updated_at FROM tagihans WHERE kode_referensi='<kode>';` dan `SELECT COUNT(*) FROM peserta_didiks;`
2. `POST /api/v1/verifikasi-pembayaran/<kode>/lunas` (token Keuangan, body `versi` sesuai) → **409** `TRANSISI_TIDAK_SAH` "Menunggu verifikasi berkas".
3. Sesudah: ulangi query langkah 1 → status, `updated_at`, jumlah `peserta_didiks` **tidak berubah**.
4. Kirim `versi` lama (data sudah diubah pihak lain) → **409** `SUDAH_DIVERIFIKASI`.
5. Input invalid: `POST …/tolak` tanpa `alasan` → **422** `VALIDATION_ERROR` dengan daftar `errors`, tanpa stack trace.
6. `audit_logs` terakhir: `SELECT aksi, hasil, role, kanal, created_at FROM audit_logs ORDER BY id DESC LIMIT 3;` → tercatat `ditolak`.

**Temuan**
- **Info:** respons API berformat baku `{success,message,code,errors}` tanpa stack trace (`app/Support/Http/PenanganGalat.php`); 401 (belum login) dan 403 (tidak berhak) dibedakan.
- **Sedang:** `.env` lokal `APP_DEBUG=true`; halaman **web** yang error akan menampilkan stack trace. Wajib `false` di staging/produksi.

### 2.11 Logging — accountability assessment
**Dikerjakan oleh:** `<nama>`

**Langkah evidence**
```sql
SELECT id, user_id, role, kanal, aksi, entitas_type, entitas_id, hasil, alasan, ip_address, created_at, LEFT(prev_hash,12) prev, LEFT(hash,12) h
FROM audit_logs ORDER BY id DESC LIMIT 5;
```
Lalu `php artisan audit:verifikasi-hash` → rantai hash valid. Tunjukkan juga satu baris `storage/logs/laravel.log` yang berisi `[disamarkan]`.

| Pertanyaan | Kolom | Ada? |
|---|---|---|
| Siapa | `user_id`, `role` | Ya |
| Melakukan apa | `aksi` | Ya |
| Terhadap objek apa | `entitas_type`, `entitas_id` | Ya |
| Kapan | `created_at` (UTC) | Ya |
| Hasil | `hasil` = berhasil/gagal/ditolak | Ya |
| Konteks | `kanal` (web/mobile/sistem), `nilai_sebelum`/`nilai_sesudah`, `alasan`, `ip_address`, `user_agent` | Ya |
| Correlation/request id | — | **Tidak ada** (hanya IP + user agent) |

**Temuan**
- **Info:** audit log append-only (GRANT INSERT-only + trigger + hash chain), login gagal & 403/409 tercatat sebagai `gagal`/`ditolak`, password/token/NIK disamarkan (`app/Support/Log/Samarkan.php`).
- **Rendah:** IP dan user agent tercatat, tetapi tidak ada request id untuk menghubungkan baris audit dengan baris `laravel.log` dari permintaan yang sama; tambahkan `request_id`.
- **Rendah:** `storage/logs/laravel.log` hanya dilindungi izin file OS; perlu rotasi dan retensi.

---

## Security Assessment Checklist (Individual)

| No | Area | Yang dinilai | Hasil screenshot | Temuan |
|---|---|---|---|---|
| 1 | Account | `p5_viewer@localhost`, fungsi, host | 1.1 langkah 1–3 | Host sesuai; tanpa kebijakan lock; ERROR 1045 akibat `skip_name_resolve` |
| 2 | Privilege | `SHOW GRANTS p5_viewer` | 1.2 | Proporsional (SELECT view saja) |
| 3 | Authentication | login sukses & gagal | 1.3 | Pesan umum; password ada di script |
| 4 | Authorization | view allowed / tabel forbidden | 1.4 | ERROR 1142 sesuai harapan |
| 5 | Sensitive data | password_demo, identity_no, balance | 1.5 | **Tinggi:** password plaintext |
| 6 | Database credentials | config tersanitasi | 1.6 | Password & key AES hard-coded; backup pakai root |
| 7 | Backup | dump kb_p5 + restore | 1.7 | Scope tanpa akun/grant; restore `<tested/not tested>` |
| 8 | Encryption | hash vs AES | 1.8 | **Tinggi:** SHA2 tanpa salt; key di query; ECB |
| 9 | Access restriction | v_account_summary | 1.9 | Sesuai |
| 10 | Error handling | transaksi dengan ERROR 1062 | 1.10 | Partial update bila tanpa ROLLBACK |
| 11 | Logging | error log login gagal | 1.11 | Tidak ada audit akses data |

## Security Assessment Checklist (Team)

| No | Area | Output tim | Evidence | Hasil screenshot | Temuan |
|---|---|---|---|---|---|
| 1 | Database account | account inventory | User/Host; `.env` tersanitasi | 2.1 | Runtime `pv_app`, bukan root |
| 2 | Privilege | privilege assessment | SHOW GRANTS | 2.2 | Per tabel, tanpa DDL/DELETE domain |
| 3 | Authentication | authentication test | 401/422/200/429 | 2.3 | **Tinggi:** token pernah ter-commit |
| 4 | Authorization | allowed/forbidden test | 403 + ERROR 1142 | 2.4 | Satu akun DB untuk semua role |
| 5 | Sensitive data | sensitive data inventory | schema + CIA | 2.5 | Rekening institusi tidak dienkripsi (keputusan) |
| 6 | Database credentials | credential handling | config tersanitasi + git | 2.6 | Password uji di `doc/uji/P06.md` |
| 7 | Backup | backup/recovery | metadata + restore | 2.7 | Belum ada file backup & bukti restore; dokumen unggahan di luar scope |
| 8 | Encryption | protection assessment | ciphertext NIK dummy | 2.8 | Belum ada prosedur rotasi `APP_KEY` |
| 9 | Access restriction | scope restriction | host/privilege/view | 2.9 | Sesuai; akses tim via jaringan belum diatur |
| 10 | Error handling | failure-path | response + DB sebelum/sesudah | 2.10 | `APP_DEBUG=true` lokal |
| 11 | Logging | accountability | audit_logs tersanitasi | 2.11 | Tanpa request id |

---

## Bab 3. Kesimpulan

**Individu (`kb_p5`).** Pembatasan akses sudah baik: `p5_viewer` hanya punya `SELECT` pada tiga view dan ditolak (`ERROR 1142`) saat membaca tabel sumber. Kelemahan utama ada pada penyimpanan data: password tersimpan plaintext dan di-hash dengan SHA2 tanpa salt acak, key AES ditulis di query, serta script memuat password akun. Transaksi melindungi saldo hanya bila `ROLLBACK` benar-benar dijalankan saat ada langkah gagal.

**Tim (`polibatam_verify`).** Kontrol basis data proyek sudah berlapis: akun dipisah per fungsi dengan host `127.0.0.1`, akun runtime `pv_app` tanpa DDL dan tanpa DELETE data domain, `pv_report` hanya membaca VIEW, NIK dan rekening refund dienkripsi, audit log append-only dengan hash chain, dan respons galat API tidak membocorkan detail internal. Temuan prioritas:
1. **Tinggi** — token Sanctum pernah ter-commit di riwayat git: cabut token, bersihkan file contoh (sudah), pertimbangkan menulis ulang riwayat sebelum repo dipublikasikan.
2. **Sedang** — password akun uji di `doc/uji/P06.md`: ganti placeholder dan ubah password.
3. **Sedang** — backup: belum ada bukti backup terjadwal dan uji restore; scope belum mencakup berkas unggahan.
4. **Sedang** — `APP_DEBUG=true` wajib `false` di luar lokal; prosedur rotasi `APP_KEY` belum ada.
5. **Rendah** — audit log belum punya request id; `pv_test` tidak boleh ada di produksi.

## Lampiran

- Dokumentasi kerja tim: `<foto/screenshot rapat dan pembagian tugas>`
- Script pendukung proyek: `database/paket-db/sql/05_grants_dan_kunci.sql`, `database/paket-db/ops/backup-db.ps1`, `database/paket-db/uji/01_cek_akun_dan_grants.sql`, `database/paket-db/uji/03_uji_pv_report_view.sql`

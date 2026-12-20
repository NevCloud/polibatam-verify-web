# Panduan Mandiri Bab 1 (Individu) — Praktikum Minggu 10

Muhammad Fahad Arifin · 4342501012 · database `kb_p5` + aplikasi latihan Minggu 9

Panduan ini untuk mengambil screenshot **Gambar 1–20** di `laporan-minggu-10-vulnerability-assessment.docx` secara mandiri. Setiap gambar dijelaskan dengan pola yang sama:
- **Tujuan**: apa yang dibuktikan gambar ini.
- **Langkah**: apa yang diketik atau diklik.
- **Yang harus terlihat**: hasil yang benar.
- **Samarkan**: bagian yang wajib ditutup sebelum ditempel.

Lama pengerjaan sekitar 45–60 menit.

---

## 0. Persiapan

### 0.1 Yang dibutuhkan

| Kebutuhan | Keterangan |
|---|---|
| Laragon | MySQL harus menyala (Laragon → **Start All**) |
| Password | Ambil dari `database\paket-db\Password.txt`: `ROOT`, `P9_APP`, `P9_SEED` |
| Browser | Chrome atau Edge (untuk DevTools) |
| 3 jendela | **Terminal A** (MySQL root), **Terminal B** (server aplikasi latihan), **Terminal C** (PowerShell biasa) |

Akun dan tabel aplikasi latihan (`p9_app`, `p9_users`, `admin_4342501012`, `user_4342501012`) **sudah dibuat** pada 10 Desember. Jangan jalankan lagi `00_siapkan_aplikasi_latihan.sql` atau `php index.php seed`. Perintah seed akan gagal karena username sudah ada.

> **Jangan reset `kb_p5`.** Jangan jalankan `minggu-09/individu/00_reset.sql`, karena reset akan menghapus `audit_logs`, termasuk record `FAKE_EVENT` yang menjadi bukti finding I-07.

### 0.2 Buka Terminal A (MySQL root)

1. Buka PowerShell atau Windows Terminal.
2. Ketik:
   ```
   mysql -uroot -p --protocol=MEMORY
   ```
3. Saat muncul `Enter password:`, ketik password **ROOT** lalu Enter. Password tidak tampil di layar, dan memang begitu seharusnya.
4. Prompt berubah menjadi `mysql>`. Ketik:
   ```sql
   USE kb_p5;
   ```

Tips supaya screenshot rapi:
- Maksimalkan jendela terminal agar tabel lebar tidak terpotong.
- Perbesar font dengan Ctrl + scroll.
- Sebelum setiap gambar, gulir sampai query yang akan dijalankan berada di bagian atas jendela. Klien `mysql` di Windows tidak punya perintah untuk membersihkan layar.

### 0.3 Jalankan aplikasi latihan di Terminal B

1. Buka PowerShell baru, lalu ketik:
   ```powershell
   cd C:\laragon\www\polibatam-verify\doc\praktikum\minggu-09\aplikasi-latihan
   $env:P9_DB_PASS = "<isi password P9_APP>"
   php -S 127.0.0.1:8090 index.php
   ```
2. Hasilnya `Development Server (http://127.0.0.1:8090) started`. Biarkan jendela ini tetap terbuka. Setiap request yang masuk akan muncul di sini.
3. Bila muncul error `SQLSTATE[HY000] [1045] Access denied`, berarti password `P9_DB_PASS` salah. Tutup jendela, lalu ulangi dengan password yang benar.

> Jendela Terminal B berisi password di baris `$env:P9_DB_PASS`. **Jangan** di-screenshot, atau bersihkan dulu dengan `cls` sebelum menjalankan `php -S`.

### 0.4 Siapkan browser

1. Buka `http://127.0.0.1:8090`. Yang muncul adalah form **username** dan **password**.
2. Tekan **F12** untuk membuka DevTools, lalu pilih tab **Network**.
3. Centang **Preserve log**, supaya riwayat request tidak hilang saat halaman berpindah.
4. Kolom yang penting adalah **Name** (misalnya `login`, `role`) dan **Status** (200/401/403).

### 0.5 Cara mengambil dan menyamarkan screenshot

1. Tekan **Win + Shift + S**, lalu pilih area.
2. Screenshot terbuka di Snipping Tool. Gunakan **pen/highlighter** atau buat kotak abu-abu untuk menutup password, cookie, atau token.
3. Simpan dengan nama `gambar-01.png`, `gambar-02.png`, dan seterusnya.
4. Di laporan, klik kotak **Gambar N**, hapus teks "Langkah evidence…", lalu tempel gambarnya.

### 0.6 Catatan tentang angka di laporan

Laporan memuat angka dari percobaan tanggal 10 Desember, misalnya `audit_id` 11–22 dan jam 11:37 UTC. Bila Anda mengulang, record baru akan mendapat `audit_id` lebih besar (23, 24, …) dan jam yang berbeda. **Itu normal.** Setelah screenshot diambil, ganti angka id dan jam di paragraf *Keterangan* sesuai screenshot Anda.

Waktu MySQL dalam UTC. Untuk mendapat WIB, tambahkan 7 jam.

---

## Assessment 1 — Authentication

### Gambar 1. Login berhasil sebagai admin (HTTP 200)

**Tujuan:** membuktikan credential dummy yang benar diterima.

**Langkah:**
1. Di browser (DevTools → Network terbuka), isi username `admin_4342501012` dan password **P9_SEED**.
2. Klik **Login**.

**Yang harus terlihat:**
- Halaman menampilkan "Login berhasil." dan "Masuk sebagai **admin_4342501012** (role: **admin**)".
- Di Network ada baris `login` dengan Status **200**.

**Samarkan:** tidak ada, karena kolom password sudah hilang setelah halaman berganti. Bila Anda mengambil gambar sebelum klik Login, tutup kolom password.

### Gambar 2. Login gagal (HTTP 401)

**Tujuan:** membuktikan credential salah ditolak dan tidak membuat sesi.

**Langkah:**
1. Kembali ke `http://127.0.0.1:8090`, lalu klik **Logout** di bagian bawah dasbor.
2. Isi username `user_4342501012` dan password `salahDummy123`, lalu klik Login.
3. Klik tautan **Coba lagi** atau buka `http://127.0.0.1:8090/`.

**Yang harus terlihat:**
- Pesan "Login gagal: username atau password salah."
- Baris `login` di Network berstatus **401**.
- Setelah langkah 3, yang tampil kembali **form login**, bukan dasbor. Ini bukti tidak ada sesi yang terbentuk.

**Samarkan:** tidak perlu, karena `salahDummy123` adalah password palsu.

### Gambar 3. Akun MySQL aplikasi teridentifikasi

**Tujuan:** membuktikan aplikasi memakai akun yang jelas dan berpassword, bukan anonymous.

**Langkah (Terminal A):**
```sql
SELECT user, host, plugin, authentication_string = '' AS tanpa_password, account_locked
FROM mysql.user WHERE user IN ('p9_app', 'fahad_user', 'p5_viewer', '') ORDER BY user;
```

**Yang harus terlihat:**
- 3 baris (`fahad_user`, `p5_viewer`, `p9_app`), semuanya `tanpa_password = 0` dan `account_locked = N`.
- Tidak ada baris dengan `user` kosong, artinya tidak ada akun anonymous.

### Gambar 4. Audit login dari aplikasi

**Tujuan:** membuktikan login sukses dan gagal tercatat, tanpa password.

**Langkah (Terminal A):**
```sql
SELECT audit_id, actor_id, actor_type, event_type, result, status_code, details->>'$.identifier' AS identifier, created_at
FROM audit_logs WHERE event_type IN ('LOGIN_SUCCESS', 'LOGIN_FAILED') AND route = '/login' ORDER BY audit_id;
```

**Yang harus terlihat:**
- Baris LOGIN_SUCCESS 200 dan LOGIN_FAILED 401.
- Pada LOGIN_FAILED, `actor_id = NULL`, `actor_type = unknown_or_unverified`, dan identifier tersamar (`us*****`).
- Baris dari percobaan Anda hari ini berada di bagian bawah.

### Gambar 5. Lima login gagal beruntun tanpa penguncian

**Tujuan:** membuktikan finding **I-01**: aplikasi tidak membatasi percobaan login.

**Langkah:**
1. Logout bila masih login.
2. Login sebagai `admin_4342501012` dengan password `tebakan1` (hasil 401). Ulangi dengan `tebakan2`, `tebakan3`, `tebakan4`, `tebakan5`.
3. **Langsung** login lagi sebagai `admin_4342501012` dengan password **P9_SEED** yang benar.
4. Screenshot tab Network: lima baris `login` berstatus **401**, lalu satu baris **200**.
5. Terminal A: jalankan lagi query Gambar 4. Screenshot dan tandai 5 baris LOGIN_FAILED (`ad*****`) diikuti LOGIN_SUCCESS dengan jam yang berdekatan.

**Yang ditulis di keterangan:** tidak ada penundaan atau penguncian, karena login keenam langsung diterima beberapa detik setelah percobaan pertama.

---

## Assessment 2 — Authorization

### Gambar 6. User biasa membuka dasbor (allowed)

**Langkah:**
1. Logout, lalu login sebagai `user_4342501012` dengan password **P9_SEED**.
2. Buka `http://127.0.0.1:8090/`.

**Yang harus terlihat:**
- "Masuk sebagai **user_4342501012** (role: **role_…_4342501012**)".
- Status **200** di Network.

> Role user saat ini adalah `role_b_4342501012`, karena admin sudah mengubahnya pada uji 10 Desember. Tombol yang tampil karena itu "Ubah role → role_a_4342501012". Ini tidak masalah, dan Anda cukup menyesuaikan nama role di keterangan.

### Gambar 7. User biasa mencoba fungsi admin (forbidden 403)

**Langkah:**
1. **Terminal A, sebelum uji:**
   ```sql
   SELECT id, username, role FROM p9_users ORDER BY id;
   ```
   Screenshot dan catat role user 2.
2. **Browser** (masih sebagai user): klik tombol **Ubah role → …**. Hasilnya halaman **403 Forbidden**. Klik **Kembali**, lalu klik **Hapus user (dummy)**, yang juga menghasilkan **403**.
3. Screenshot halaman 403 dan dua baris berstatus **403** di Network (`role` dan `hapus-user`).
4. **Terminal A, sesudah uji:** jalankan lagi query langkah 1. Role user 2 harus **sama persis** dengan sebelumnya. Screenshot.

### Gambar 8. Audit percobaan yang ditolak

**Langkah (Terminal A):**
```sql
SELECT audit_id, actor_id, event_type, action, object_id, result, status_code, route, created_at
FROM audit_logs WHERE result = 'DENIED' AND route IS NOT NULL AND route LIKE '/%' ORDER BY audit_id;
```

**Yang harus terlihat:**
- Baris UNAUTHORIZED_ACTION `/role` (ASSIGN_ROLE) dan `/hapus-user` (DELETE_USER).
- Kedua baris `DENIED`, `403`, `actor_id = 2`.
- Baris paling bawah adalah hasil percobaan Anda hari ini.

**Pembanding (opsional):** login sebagai admin, lalu klik "Ubah role" untuk user 2. Hasilnya 200, dan role berubah. Ini membuktikan fungsi tersebut berjalan untuk role yang benar.

---

## Assessment 3 — MySQL Privileges

### Gambar 9. SHOW GRANTS akun latihan

**Langkah (Terminal A):**
```sql
SHOW GRANTS FOR 'p9_app'@'127.0.0.1';
SHOW GRANTS FOR 'fahad_user'@'127.0.0.1' USING 'fahad_role_editor';
SHOW GRANTS FOR 'p5_viewer'@'localhost';
```

**Yang harus terlihat:**
- `p9_app`:
  - `SELECT, INSERT ON kb_p5.audit_logs`
  - `SELECT, INSERT, UPDATE (role) ON kb_p5.p9_users`
- `fahad_user`: `SELECT, INSERT, UPDATE ON kb_p5.tbl_latihan_4342501012`, tanpa DELETE.
- `p5_viewer`: SELECT pada 3 view.

**Yang ditandai (kotak merah, opsional):**
- `INSERT` pada `p9_users`: hanya dipakai perintah `seed`.
- `SELECT` pada `audit_logs`: aplikasi tidak pernah membaca audit.

Keduanya menjadi finding **I-03**. Untuk membuktikan aplikasi tidak memakainya, buka `index.php` di VS Code dan tekan Ctrl+F:
- `INSERT INTO p9_users` hanya ada di blok `PHP_SAPI === 'cli'` (baris 82–95);
- `SELECT … audit_logs` tidak ditemukan.

---

## Assessment 4 — Database Credential

### Gambar 10. Konfigurasi koneksi aplikasi (tanpa password di kode)

**Langkah:**
1. VS Code: buka `doc\praktikum\minggu-09\aplikasi-latihan\index.php`.
2. Gulir ke baris **13–22** (fungsi `db()`).
3. Screenshot bagian `getenv('P9_DB_USER') ?: 'p9_app'` dan `(string) getenv('P9_DB_PASS')`.

**Yang ditulis di keterangan:** konfigurasi tersanitasi (sudah ada di laporan):
```
P9_DB_HOST=127.0.0.1
P9_DB_NAME=kb_p5
P9_DB_USER=p9_app
P9_DB_PASS=<REDACTED>
```

### Gambar 11. Akun yang dipakai untuk aktivitas rutin

**Langkah (Terminal A):**
```sql
SELECT CURRENT_USER(), USER();
```
Hasilnya `root@localhost`.

**Pelengkap:** buka `doc\praktikum\minggu-09\individu\hasil\01_tabel_audit.txt` di VS Code dan screenshot bagian `INSERT INTO audit_logs ... 'fahad_admin'`. Ini bukti bahwa insert audit M9 dijalankan di sesi root.

**Yang ditulis di keterangan:** finding **I-04**: aktivitas rutin praktikum memakai root.

---

## Assessment 5 — Sensitive Data

### Gambar 12. Struktur `customers` dan kolom sensitif (tanpa isi)

**Langkah (Terminal A):**
```sql
SELECT column_name, data_type, character_maximum_length
FROM information_schema.columns WHERE table_schema = 'kb_p5' AND table_name = 'customers' ORDER BY ordinal_position;

SELECT COUNT(*) AS baris, SUM(password_demo IS NOT NULL) AS password_plaintext_terisi,
       SUM(identity_no IS NOT NULL) AS identity_plaintext_terisi, SUM(identity_cipher IS NOT NULL) AS identity_cipher_terisi
FROM customers;

SELECT grantee, table_name, privilege_type FROM information_schema.table_privileges
WHERE table_schema = 'kb_p5' AND table_name IN ('customers', 'audit_logs') ORDER BY table_name;
```

**Yang harus terlihat:**
- 11 kolom, termasuk `password_demo`, `identity_no`, dan `identity_cipher`.
- `password_plaintext_terisi = 2` dan `identity_plaintext_terisi = 2`.
- Tidak ada grant langsung pada `customers` (hanya `p9_app` pada `audit_logs`).

> **Dilarang** `SELECT password_demo` atau `SELECT identity_no`. Cukup jumlahnya. Isi kolom itu adalah data sensitif.

### Gambar 13. Hash tanpa salt identik

**Langkah (Terminal A):**
```sql
SELECT customer_id, password_salt_demo, LEFT(password_hash_demo, 12) AS hash_tanpa_salt_awal FROM customers;
```

**Yang harus terlihat:** dua customer memiliki awal hash **sama** (`f48f33e418e5`). Artinya password keduanya sama, dan hash tanpa salt membocorkan fakta itu. Ini bagian dari finding **I-05**. Kolom `identity_no` menjadi finding **I-06**.

---

## Assessment 6 — Audit Trail

### Gambar 14. Tiga event audit dan pemeriksaan integritas

**Langkah (Terminal A):**
```sql
SELECT audit_id, actor_id AS who, event_type AS what, created_at AS `when`,
       CONCAT_WS('#', object_type, object_id) AS `where`, result, status_code, request_id
FROM audit_logs WHERE audit_id IN (9, 12, 14, 22);

SELECT TRIGGER_SCHEMA, TRIGGER_NAME FROM information_schema.TRIGGERS
WHERE EVENT_OBJECT_TABLE = 'audit_logs' ORDER BY TRIGGER_SCHEMA;

SELECT details FROM audit_logs WHERE audit_id = 22;
```

**Yang harus terlihat:**
- `audit_id` 12 (LOGIN_FAILED 401), 14 (UNAUTHORIZED_ACTION 403), dan 22 (ROLE_CHANGED 200). Ketiganya lengkap Who-What-When-Where-Result dan punya `request_id`.
- `audit_id` **9** = `FAKE_EVENT`, tanpa actor, route, maupun request_id. Inilah record palsu yang tersimpan.
- Daftar trigger hanya berisi skema `polibatam_verify`, `polibatam_verify_restore`, dan `polibatam_verify_test`. **Tidak ada `kb_p5`**, artinya `kb_p5.audit_logs` tidak dilindungi trigger.
- `details` id 22 berisi `old_role` dan `new_role`.

**Opsional, memakai event baru hari ini:** ganti `IN (9, 12, 14, 22)` dengan id dari Gambar 4 dan 8 Anda, tetapi tetap sertakan id **9**.

**Yang ditulis di keterangan:** finding **I-07**. Record palsu kemungkinan besar berasal dari langkah 5.3 M9 yang terjalankan di sesi root. Tuliskan hal ini dengan jujur.

---

## Assessment 7 — Database Exposure

### Gambar 15. Account-host mapping

**Langkah (Terminal A):**
```sql
SELECT user, host, account_locked FROM mysql.user
WHERE user IN ('p9_app', 'fahad_user', 'p5_viewer', 'fahad_role_editor', 'fahad_role_viewer') ORDER BY user;

SELECT @@bind_address, @@port, @@skip_networking, @@skip_name_resolve, @@require_secure_transport;
```

**Yang harus terlihat:**
- `p9_app` dan `fahad_user` = `127.0.0.1`, `p5_viewer` = `localhost`.
- `fahad_role_*` = `%` tetapi `account_locked = Y`. Keduanya adalah ROLE dan tidak bisa dipakai login.
- `@@bind_address = 127.0.0.1`.

**Yang ditulis di keterangan:** mapping `p9_app@127.0.0.1` sesuai arsitektur, karena aplikasi dan DB berada di laptop yang sama. **Tidak ada finding.**

---

## Assessment 8 — Backup

### Gambar 16. Tidak ada backup `kb_p5`

**Langkah (Terminal C, PowerShell biasa):**
```powershell
Get-ChildItem C:\Users\Axioo, C:\laragon\www, C:\backup -Recurse -Depth 5 -Filter *kb_p5*.sql -ErrorAction SilentlyContinue
```
Hasilnya **kosong**, karena tidak ada berkas yang ditemukan. Perintah ini perlu sekitar 30–60 detik.

```powershell
$s = New-Object -ComObject WScript.Shell
$t = $s.CreateShortcut("$env:APPDATA\Microsoft\Windows\Recent\kb_p5.sql.lnk").TargetPath
$t
Test-Path $t
```
Hasilnya `C:\Users\Axioo\Downloads\kb_p5.sql` dan `False`. Artinya skrip sumber `kb_p5` pernah dibuka, tetapi sekarang sudah hilang.

**Terminal A:**
```sql
SHOW VARIABLES LIKE 'log_bin';
```
Hasilnya `ON`. Inilah satu-satunya existing control.

**Screenshot ketiganya.**

> Jangan membuat backup sekarang. Modul meminta baseline dicatat **sebelum** mitigasi. Membuat backup termasuk mitigasi yang dilakukan setelah laporan ini.

---

## Assessment 9 — API Access

### Gambar 17. Endpoint terproteksi tanpa login

**Langkah:**
1. Buka **jendela Incognito** (Ctrl+Shift+N) ke `http://127.0.0.1:8090/`. Yang muncul hanya form login, tanpa dasbor.
2. **Terminal C:**
   ```powershell
   curl.exe -s -o NUL -w "%{http_code}`n" -X POST -d "target=2&role=role_a_4342501012" http://127.0.0.1:8090/role
   ```
   Hasilnya `200`. Kode 200 ini **bukan** tanda berhasil mengubah role: yang dikembalikan hanyalah halaman form login.
3. **Terminal A:** `SELECT id, username, role FROM p9_users;`. Role user 2 **tidak berubah**.
4. Screenshot ketiganya.

### Gambar 18. Forbidden operation dan atribut cookie

**Langkah:**
1. Forbidden 403 sudah dibuktikan di Gambar 7. Cukup tulis "lihat Gambar 7" di keterangan.
2. Browser biasa (bukan Incognito), DevTools terbuka: logout, lalu login sebagai **admin**.
3. Di Network klik baris **login** → tab **Headers** → bagian **Response Headers**. Screenshot baris `Set-Cookie: PHPSESSID=…; path=/`. **Samarkan nilai PHPSESSID.**
4. Pindah ke tab **Application** → **Storage → Cookies → http://127.0.0.1:8090**. Screenshot baris `PHPSESSID`: kolom **HttpOnly**, **Secure**, dan **SameSite** kosong. **Samarkan kolom Value.**
5. **Terminal C:**
   ```powershell
   php -i | Select-String "session.cookie_"
   ```
   Hasilnya `session.cookie_httponly => Off`, `session.cookie_samesite => no value`, dan `session.cookie_secure => Off`. Screenshot.
6. Opsional: buka `index.php` baris 71–79 (fungsi `tombol()`) untuk menunjukkan form hanya berisi `target`/`role`, tanpa token CSRF.

**Yang ditulis di keterangan:** finding **I-02** (cookie tanpa atribut + tanpa CSRF).

---

## Assessment 10 — Security Configuration

### Gambar 19. Kebijakan akun dan password

**Langkah (Terminal A):**
```sql
SELECT user, host, password_lifetime, User_attributes FROM mysql.user
WHERE user IN ('p9_app', 'fahad_user', 'p5_viewer') ORDER BY user;

SHOW VARIABLES WHERE Variable_name IN ('validate_password.policy', 'validate_password.length', 'default_password_lifetime');
```

**Yang harus terlihat:**
- `User_attributes = NULL` untuk ketiga akun, artinya tanpa `FAILED_LOGIN_ATTEMPTS`.
- `password_lifetime = NULL` dan `default_password_lifetime = 0`, artinya password tidak pernah kedaluwarsa.
- `validate_password.policy = MEDIUM` dan `length = 12`. Ini existing control yang sudah ada.

Hasil ini menjadi finding **I-09**.

### Gambar 20. Mode enkripsi kolom `*_cipher`

**Langkah (Terminal A):**
```sql
SELECT @@block_encryption_mode;
SELECT customer_id, LENGTH(identity_cipher) AS panjang_cipher, LENGTH(credit_card_cipher) AS panjang_cc FROM customers;
```

**Yang harus terlihat:**
- `aes-128-ecb`.
- Panjang cipher `16` dan `32` byte, yang merupakan kelipatan blok 16 tanpa tambahan IV.

Hasil ini menjadi finding **I-10**.

---

## Setelah selesai

1. **Terminal B:** tekan **Ctrl+C** untuk menghentikan aplikasi latihan.
2. **Terminal A:** ketik `exit`.
3. Bersihkan riwayat PowerShell yang memuat password. Di Terminal B jalankan `Clear-History`, lalu hapus riwayat permanen:
   ```powershell
   Remove-Item (Get-PSReadLineOption).HistorySavePath
   ```
   Perintah kedua menghapus **seluruh** riwayat PowerShell. Bila tidak ingin, cukup buka berkas tersebut dan hapus baris `$env:P9_DB_PASS = ...` saja.
4. Periksa ulang semua gambar. Password, isi `PHPSESSID`, dan isi kolom sensitif tidak boleh terlihat.
5. Perbarui angka `audit_id` dan jam di paragraf *Keterangan* laporan sesuai screenshot Anda (lihat 0.6).

## Bila ada masalah

| Gejala | Penyebab | Solusi |
|---|---|---|
| `ERROR 1045` saat `mysql -uroot` | Lupa `--protocol=MEMORY` atau password salah | Gunakan `mysql -uroot -p --protocol=MEMORY` |
| Halaman `127.0.0.1:8090` tidak terbuka | Terminal B tertutup | Jalankan lagi langkah 0.3 |
| Login benar tetapi selalu 401 | Password P9_SEED salah ketik | Salin ulang dari `Password.txt` |
| Error `Access denied for user 'p9_app'` di halaman | `P9_DB_PASS` salah | Ulangi 0.3 dengan password P9_APP |
| Tidak ada request di tab Network | DevTools dibuka setelah klik | Buka DevTools dulu, centang **Preserve log**, lalu ulangi |
| Tabel MySQL terpotong/berantakan | Jendela terlalu sempit | Maksimalkan jendela atau kecilkan font sedikit |

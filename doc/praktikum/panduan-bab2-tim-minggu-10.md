# Panduan Evidence Bab 2 (Latihan Tim) — Praktikum Minggu 10

Panduan ini untuk anggota tim PBL TRPL-305 yang mengisi **BAB 2** di `laporan-minggu-10-vulnerability-assessment.docx`. Nomor gambar sama dengan kotak **Gambar 21–37** di laporan.

Setiap langkah menjelaskan:
- perintah yang dijalankan;
- isi yang harus terlihat di screenshot;
- bagian yang harus disamarkan.

Setelah screenshot diambil, tempel ke kotak gambar yang sesuai, hapus teks langkah di dalam kotak, dan biarkan paragraf *Keterangan* di laporan. Bila hasil Anda berbeda dari yang tertulis (misalnya id, jam, atau jumlah), ubah angka di keterangan sesuai screenshot Anda.

| Anggota | Bagian | Gambar |
|---|---|---|
| Charoline Feby Riyani | 2.1 Authentication | 21, 22, 23 |
| Citra Paulia | 2.2 Authorization, 2.9 API Access | 24, 25, 36 |
| Muhammad Fahad Arifin | 2.3 MySQL Privileges, 2.4 Database Credential | 26, 27, 28 |
| Glachia Lindri | 2.5 Sensitive Data | 29, 30 |
| Carlos Bungaran Simatupang | 2.6 Audit Trail, 2.8 Backup | 31, 32, 34, 35 |
| Naufal Ruanda Razha | 2.7 Database Exposure, 2.10 Security Configuration | 33, 37 |

---

## 0. Persiapan bersama

**Di mana dikerjakan.** Database proyek berada di laptop pusat (laptop Fahad). Server MySQL hanya menerima koneksi dari laptop itu sendiri (`bind_address=127.0.0.1`), dan kondisi ini termasuk evidence 2.7. Karena itu, setiap anggota mengambil evidence **di laptop pusat secara bergantian**. Jangan mengubah `bind_address` atau membuat akun `%` hanya agar bisa terhubung dari laptop lain, karena perubahan itu merusak baseline.

**Sebelum mulai (dilakukan oleh Fahad, sekali):**
1. Laragon → **Start All**.
2. Buka terminal di `C:\laragon\www\polibatam-verify`, jalankan `php artisan serve`, dan biarkan terminal tetap terbuka. Alamat API: `http://127.0.0.1:8000/api/v1`.
3. Buka **Terminal MySQL admin** lewat salah satu cara berikut, lalu ketik password saat diminta (tidak akan tampil di layar):
   - `mysql -uroot -p --protocol=MEMORY`, atau
   - `mysql -upv_dba -p -h127.0.0.1`.
4. Siapkan folder skrip: semua query evidence tim ada di `doc\praktikum\minggu-10\tim\tim_bukti_db.sql`. Salin blok yang diminta (misalnya `-- T3`) ke terminal MySQL.

**Postman.** Buat collection **M10 Tim** dan environment dengan variabel berikut. Nilai token harus tetap tertutup di setiap screenshot.

| Variabel | Nilai |
|---|---|
| `base_url` | `http://127.0.0.1:8000` |
| `token_silau` | diisi setelah login Admin SILAU |
| `token_keuangan` | diisi setelah login Admin Keuangan |

Pasang header berikut di setiap request: `Accept: application/json`.

**Cara mendapatkan token** (dipakai di 2.1, 2.2, 2.9):
1. Kirim `POST {{base_url}}/api/v1/auth/login` dengan body *x-www-form-urlencoded*:
   - `email`
   - `password`
   - `nama_perangkat = postman-m10`

   Hasilnya **200** dengan `challenge_token`.
2. Kirim `POST {{base_url}}/api/v1/auth/two-factor` dengan body `challenge_token` (salin dari langkah 1) dan `code` (6 digit dari aplikasi authenticator pemegang akun). Hasilnya **200** dengan `token`.
3. Salin `token` ke variabel environment. Di setiap request, pakai header `Authorization: Bearer {{token_silau}}` atau `{{token_keuangan}}`.

**Akun dummy:**

| Akun | Email | Catatan |
|---|---|---|
| Admin SILAU | `silau@polibatam-verify.test` | password dan TOTP dipegang pemilik authenticator |
| Admin Keuangan | `keuangan@polibatam-verify.test` | password dan TOTP |
| Peserta | akun peserta dummy yang Anda ketahui passwordnya | tidak boleh masuk API mobile |
| Tagihan uji | `TG-UJI-0003` (status `belum_bayar`) | target uji forbidden; **jangan** ditandai lunas oleh Keuangan |

> **Sanitasi untuk semua screenshot.** Tutup dengan kotak abu-abu: password, kode TOTP, `challenge_token`, token Bearer, isi `DB_PASSWORD`, dan nama/email/NIK pendaftar asli bila terlihat. Jangan pernah membuka isi `Password.txt`, isi dump `.sql`, atau kolom `content` Telescope.

> **Jangan ubah data.** Semua query evidence hanya `SELECT`/`SHOW`. Jangan menjalankan `UPDATE`, `DELETE`, atau `DROP` pada database proyek.

---

## 2.1 Authentication — Charoline Feby Riyani

**Gambar 21. Endpoint sensitif tanpa token dan dengan token palsu (401)**
1. Postman: `GET {{base_url}}/api/v1/verifikasi-berkas`, header `Accept` saja tanpa Authorization, lalu Send.
2. Pastikan status **401** dan body `"code":"UNAUTHENTICATED"`.
3. Duplikat request tersebut, tambahkan header `Authorization: Bearer 1|tokenpalsu`, lalu Send. Hasilnya juga **401**.
4. Screenshot kedua hasil. Status, URL, dan body harus terlihat.

**Gambar 22. Login gagal dan login berhasil**
1. `POST {{base_url}}/api/v1/auth/login` dengan `email = silau@polibatam-verify.test`, `password = salahDummy123`, `nama_perangkat = postman-m10`. Hasilnya **422** "Email atau password salah".
2. Ulangi dengan password benar. Hasilnya **200** dan ada `challenge_token`. **Samarkan** password dan `challenge_token`.
3. Kirim `POST /api/v1/auth/two-factor` dengan kode TOTP. Hasilnya **200** dan ada `token`. **Samarkan** seluruh nilai token.
4. Satu screenshot per request, atau gabungkan ketiganya.

> Cukup **satu** percobaan password salah. Bila gagal beruntun, akun akan terkunci sementara (`akun_terkunci`).

**Gambar 23. Audit login dan akun DB Laravel**
1. Terminal MySQL admin: jalankan blok `-- T1` (dua query pertama).
2. Tandai `pv_app | 127.0.0.1 | tanpa_password = 0` dan baris `mobile | gagal | kredensial_salah` beserta jumlahnya.
3. Terminal proyek: `php artisan db:show`. Tandai baris **Username → pv_app**.
4. Screenshot keduanya.

**Yang ditulis di keterangan:** status 401/422/200, jumlah login gagal di rekap, dan akun runtime `pv_app`. Bagian ini **tidak ada finding**.

---

## 2.2 Authorization — Citra Paulia

**Gambar 24. Allowed vs forbidden dua role admin**
1. Login Admin SILAU, lalu simpan token ke `token_silau`.
2. `GET {{base_url}}/api/v1/verifikasi-berkas` dengan `Bearer {{token_silau}}`. Hasilnya **200**.
3. `GET {{base_url}}/api/v1/verifikasi-pembayaran` dengan `Bearer {{token_silau}}`. Hasilnya **403** `"code":"FORBIDDEN"`.
4. Login Admin Keuangan, lalu simpan token ke `token_keuangan`. `GET {{base_url}}/api/v1/verifikasi-pembayaran` dengan `Bearer {{token_keuangan}}`. Hasilnya **200**.
5. Screenshot status ketiga request. Bila nama atau email pendaftar terlihat di body 200, samarkan.

**Gambar 25. Forbidden request tidak mengubah data dan tercatat di audit**
1. Terminal MySQL admin, sebelum uji:
   ```sql
   SELECT kode_referensi, status, updated_at FROM polibatam_verify.tagihans WHERE kode_referensi = 'TG-UJI-0003';
   ```
   Screenshot hasilnya (`belum_bayar` + `updated_at`).
2. Postman: `POST {{base_url}}/api/v1/verifikasi-pembayaran/TG-UJI-0003/lunas` dengan `Bearer {{token_silau}}`. Hasilnya **403**. Screenshot.
3. Jalankan lagi query langkah 1. `status` dan `updated_at` harus **sama persis**. Screenshot.
4. Jalankan query kedua blok `-- T2` (3 record `akses_ditolak` terakhir). Tandai record dengan `role = admin_silau`, `hasil = ditolak`, dan jam yang sama dengan uji Anda.

**Pelengkap (opsional): peserta tidak boleh masuk API admin.** `POST /api/v1/auth/login` dengan akun peserta dummy dan password benar akan ditolak. Di audit, hasilnya tercatat `login | ditolak | role_tidak_diizinkan_mobile`:
```sql
SELECT id, user_id, role, aksi, hasil, alasan, created_at FROM polibatam_verify.audit_logs ORDER BY id DESC LIMIT 1;
```

**Yang ditulis di keterangan:** finding **T-01** (satu akun DB untuk semua role) tetap berlaku.

---

## 2.3 MySQL Privileges — Muhammad Fahad Arifin

**Gambar 26. SHOW GRANTS akun aplikasi dan ringkasan privilege**
1. Terminal MySQL admin: jalankan seluruh blok `-- T3`.
2. Ambil screenshot berurutan:
   - `SHOW GRANTS FOR 'pv_app'@'127.0.0.1'` (40 baris; boleh 2 screenshot);
   - ringkasan `privilege_type | jumlah_tabel`;
   - daftar tabel yang punya DELETE;
   - grant `pv_report` (4 VIEW) dan `pv_test` (`ALL PRIVILEGES ON polibatam_verify_test.*`).
3. Tandai di gambar: tidak ada `CREATE`, `DROP`, `ALTER`, `GRANT OPTION`, atau `*.*` selain `USAGE`.
4. Tambahkan screenshot berkas `database\paket-db\sql\08_grants_telescope_lokal.sql` baris 1–12. Ini menjadi bukti bahwa grant Telescope memang khusus lokal.

## 2.4 Database Credential — Muhammad Fahad Arifin

**Gambar 27. .env tersanitasi dan status git** (PowerShell di root proyek)
```powershell
Select-String -Path .env -Pattern '^(APP_ENV|DB_CONNECTION|DB_HOST|DB_PORT|DB_DATABASE|DB_USERNAME)='
git check-ignore -v .env database/paket-db/Password.txt
git ls-files | Select-String '\.env'
```
- Hasil yang diharapkan: `DB_USERNAME=pv_app`, `.gitignore:4:.env*`, dan hanya `.env.example` yang ikut repo.
- **Jangan** menjalankan `type .env` atau membuka `.env` di editor. Tulis `DB_PASSWORD=<REDACTED>` di keterangan.

**Gambar 28. Berkas penyimpanan credential**
```powershell
Get-Item database\paket-db\Password.txt | Select-Object Name, Length, LastWriteTime
(Get-Content database\paket-db\Password.txt) | ForEach-Object { ($_ -split ' ')[0] }
icacls database\paket-db\Password.txt
```
- Perintah kedua **hanya** menampilkan kata pertama tiap baris (ROOT, DBA, APP, …). Periksa ulang screenshot: tidak boleh ada password yang terlihat.

---

## 2.5 Sensitive Data — Glachia Lindri

**Gambar 29. NIK di tabel utama terenkripsi dan ter-hash**
1. Terminal MySQL admin: jalankan query **terakhir** blok `-- T5`:
   ```sql
   SELECT id, LEFT(nik_terenkripsi, 20) AS cipher_awal, LEFT(nik_hash, 12) AS hash_awal
   FROM polibatam_verify.pendaftarans WHERE nik_terenkripsi IS NOT NULL LIMIT 2;
   ```
   Hasilnya `cipher_awal` berawalan `eyJpdiI6…` (bukan 16 digit angka).
2. VS Code: buka `app/Models/Pendaftaran.php` dan cari `'encrypted'` (cast NIK). Buka juga `app/Services/NikHasher.php` bagian `hash()`. Screenshot keduanya.

**Gambar 30. NIK utuh di tabel debug Telescope (hanya hitungan)**
1. Terminal MySQL admin: jalankan **dua query pertama** blok `-- T5`.
   - Query 1: jumlah entri per tipe.
   - Query 2: `entri_dengan_nik_utuh = 60`, `di_response = 57`, `di_session = 3`, `di_payload = 0`.
2. VS Code: `app/Providers/AppServiceProvider.php` baris 29–41 (`hideRequestParameters`). Screenshot.
3. **Dilarang** menjalankan `SELECT content FROM telescope_entries`. Cukup hitungannya.

**Yang ditulis di keterangan:** payload sudah disamarkan (`di_payload = 0`), tetapi response dan session terekam utuh, sehingga muncul finding **T-04**.

---

## 2.6 Audit Trail — Carlos Bungaran Simatupang

**Gambar 31. Event denied/modification dan integritas audit**
1. Terminal MySQL admin: jalankan blok `-- T6`. Tandai:
   - 5 event terakhir, minimal satu `akses_ditolak` dan satu `verifikasi_pembayaran` atau `login`;
   - dua trigger `trg_audit_logs_tolak_update` dan `trg_audit_logs_tolak_delete`;
   - `kolom_request_id = 0`.
2. Terminal proyek: `php artisan audit:verifikasi-hash`. Hasilnya "Rantai audit utuh: … entri diperiksa."
3. Screenshot keduanya.

**Gambar 32. Percobaan tanpa token tidak tercatat**
1. Terminal MySQL admin: `SELECT MAX(id) FROM polibatam_verify.audit_logs;`. Catat angkanya dan screenshot.
2. Postman: kirim dua request 401 (tanpa token, lalu `Bearer 1|tokenpalsu`) ke `/api/v1/verifikasi-berkas`. Screenshot status 401.
3. Jalankan lagi `SELECT MAX(id) …`. Angkanya **tidak bertambah**. Screenshot.

> Lakukan langkah 1–3 berurutan tanpa jeda dan tanpa ada anggota lain yang memakai aplikasi. Bila ada aktivitas lain, angka dapat bertambah karena event lain, bukan karena request 401.

## 2.8 Backup — Carlos Bungaran Simatupang

**Gambar 34. Metadata backup, checksum, dan izin folder** (PowerShell)
```powershell
Get-ChildItem C:\backup\polibatam-verify | Select-Object Name, Length, LastWriteTime
Get-Content C:\backup\polibatam-verify\backup.log
icacls C:\backup\polibatam-verify
```
- Tandai tanggal berkas (`20261126T155958Z`) dan baris `Authenticated Users:(I)(M)` serta `Users:(I)(OI)(CI)(RX)`.
- **Jangan** membuka isi berkas `.sql`.

**Gambar 35. Bukti restore dan privilege akun backup**
1. Terminal MySQL admin: jalankan blok `-- T8`. Hasilnya:
   - `SHOW GRANTS pv_backup` → `SELECT, SHOW VIEW, EVENT, TRIGGER`;
   - `restore_dibuat = 2026-11-26 16:02:19`, 44 objek;
   - `audit_di_restore` dibandingkan dengan `audit_sekarang`.
2. Screenshot.

**Yang ditulis di keterangan:** isi tabel empat pertanyaan (ada, scope, restore, akses), finding **T-06** (tidak terjadwal, tanpa berkas unggahan), dan **T-07** (izin folder).

---

## 2.7 Database Exposure — Naufal Ruanda Razha

**Gambar 33. Host akun MySQL dan konfigurasi jaringan**
1. Terminal MySQL admin: jalankan blok `-- T7`.
2. Tandai:
   - semua akun `pv_*` = `127.0.0.1`;
   - `root` = `localhost`;
   - host `%` hanya pada `fahad_role_*`, yang merupakan ROLE terkunci;
   - `@@bind_address = 127.0.0.1` dan `@@local_infile = 0`.
3. **Tidak boleh** port scanning (nmap dan sejenisnya). Evidence cukup dari konfigurasi.

**Yang ditulis di keterangan:** mobile app hanya terhubung ke API, bukan ke MySQL, sehingga host `127.0.0.1` sesuai arsitektur. **Tidak ada finding.**

## 2.10 Security Configuration — Naufal Ruanda Razha

**Gambar 37. Konfigurasi aplikasi dan kebijakan akun DB**
1. PowerShell di root proyek:
   ```powershell
   Select-String -Path .env -Pattern '^(APP_ENV|APP_DEBUG)='
   ```
   Hasilnya `APP_ENV=local`, `APP_DEBUG=true`.
2. Terminal MySQL admin: jalankan query **pertama** blok `-- T1`. Tandai kolom `User_attributes`:
   - `pv_dba` dan `pv_migrator` → `failed_login_attempts: 5`;
   - `pv_app`, `pv_report`, `pv_backup`, `pv_test` → `NULL`.
3. Screenshot keduanya.

**Yang ditulis di keterangan:** finding **T-08** (`APP_DEBUG`) dan **T-09** (tanpa lockout). Jangan mengulang finding credential atau backup, karena keduanya sudah ada di T-03 dan T-06.

---

## 2.9 API Access — Citra Paulia

**Gambar 36. Endpoint data pembayaran: success dan denied**
1. `GET {{base_url}}/api/v1/verifikasi-pembayaran` tanpa token. Hasilnya **401**.
2. Request yang sama dengan `Bearer {{token_silau}}`. Hasilnya **403**.
3. Request yang sama dengan `Bearer {{token_keuangan}}`. Hasilnya **200**. Samarkan nama/email pendaftar di body.
4. Screenshot ketiganya. Di keterangan, rujuk Gambar 25 (data tidak berubah, tercatat `akses_ditolak`).

**Yang ditulis di keterangan:** tidak ada finding baru, karena gap audit 401 sudah tercatat di T-05.

---

## Setelah semua selesai

1. **Logout token** di Postman: `POST {{base_url}}/api/v1/auth/logout` dengan setiap token yang dipakai, agar token uji tidak tertinggal.
2. Periksa sekali lagi semua screenshot: tidak boleh ada password, TOTP, token, `challenge_token`, isi `.env`, atau data pribadi asli.
3. Kirim screenshot ke Fahad dengan nama berkas `gambar-<nomor>.png` supaya mudah ditempel di laporan.
4. Ambil foto atau screenshot sesi kerja tim untuk **Lampiran B**.

# Panduan Bab 2 (Latihan Tim) — Laporan P-M9-305

Panduan langkah demi langkah untuk mengisi **BAB 2: LATIHAN TIM** pada `P-M9-305-4342501022-CITRAPAULIA.docx`. Urutan dan pembagian anggota sama dengan dokumen. Setiap langkah berisi:
- apa yang diklik atau dijalankan,
- kapan mengambil screenshot,
- judul gambar dan keterangan yang tinggal disalin ke dokumen.

Nomor gambar melanjutkan Bab 1, yang berakhir di Gambar 33. Ganti angka `<…>` di keterangan dengan id atau nilai dari hasil percobaan sendiri.

---

## 0. Persiapan (sekali, oleh siapa saja yang memegang laptop proyek)

1. Laragon → **Start All** (MySQL dan Nginx menyala).
2. Terminal di folder `C:\laragon\www\polibatam-verify`:
   ```powershell
   php artisan serve
   ```
   Biarkan terminal terbuka. Web: `http://127.0.0.1:8000`, API: `http://127.0.0.1:8000/api/v1`.
3. HeidiSQL (Laragon → **Database**) → sesi baru:
   - Host `127.0.0.1`, user `pv_app`, password dari `DB_PASSWORD` di `.env`, database `polibatam_verify`.
   - Password dan `.env` **tidak boleh** terlihat di screenshot.
4. Postman (untuk 2.2 dan 2.5). Buat collection **P9 Tim** dengan header berikut di semua request:

| Header | Nilai |
|---|---|
| `Accept` | `application/json` |
| `Content-Type` | `application/json` |

5. Akun yang dipakai:

| Akun | Email | Dipakai di |
|---|---|---|
| Super Admin | `superadmin@polibatam-verify.test` | 2.1, 2.3, 2.4 (password + kode 2FA dari authenticator pemegangnya) |
| Admin Keuangan | `keuangan@polibatam-verify.test` | 2.2, 2.6 (password + kode 2FA) |
| Admin SILAU | `silau@polibatam-verify.test` | 2.5 (password + kode 2FA) |
| Akun target ubah role | `uji.role9@contoh.test` ("Admin Uji Role P9") | 2.4 |
| Pendaftar skenario | PV-2026-000057, tagihan `TG-2026-000012` (Menunggu Verifikasi) | 2.6 |

> **Sanitasi (berlaku di semua screenshot):** tutup password, kode 2FA, `challenge_token`, dan token Bearer dengan kotak abu-abu. Kolom email di audit `buat_akun_admin` juga ditutup.

---

## 2.1 Desain Tabel Audit Proyek — Muhammad Fahad Arifin

Tabel pemetaan dan daftar event di dokumen sudah terisi. Dua screenshot yang sudah ada sebaiknya memuat butir 1 dan 2 di bawah. Kalau belum, ulangi.

1. HeidiSQL (`pv_app`):
   ```sql
   SHOW CREATE TABLE audit_logs;
   ```
   Perbesar sel hasil atau tempel ke tab baru supaya seluruh definisi terlihat. **[Screenshot]**
   - **Gambar 34.** Struktur tabel `audit_logs` proyek Polibatam Verify
   - *Keterangan:* Tabel audit proyek memakai `user_id`/`role` (who), `aksi` (what), `entitas_type`/`entitas_id` (objek), `hasil` dengan CHECK `berhasil/gagal/ditolak` (result), `ip_address`/`kanal` (where), `created_at` UTC (when), serta `prev_hash`/`hash` sebagai hash chain SHA-256.
2. ```sql
   SHOW GRANTS;
   ```
   **[Screenshot]**
   - **Gambar 35.** Hak akun aplikasi `pv_app` pada `audit_logs`
   - *Keterangan:* `pv_app` hanya punya `SELECT, INSERT` pada `audit_logs`. Aplikasi bisa menambah jejak audit tetapi tidak bisa mengubah atau menghapusnya.
3. *(Opsional, memperkuat "siapa yang boleh membaca")* Login web sebagai Super Admin, lalu buka `http://127.0.0.1:8000/admin/audit-log`. **[Screenshot]**
   - **Gambar 36.** Halaman Audit Log (hanya Super Admin)

---

## 2.2 Login Berhasil dan Login Gagal — Charoline Feby Riyani

Lewat API mobile, sesuai dokumen. API hanya menerima Admin SILAU dan Admin Keuangan; di sini dipakai Admin Keuangan.

1. **Login gagal.** Postman → `POST http://127.0.0.1:8000/api/v1/auth/login`, Body → raw JSON:
   ```json
   { "email": "keuangan@polibatam-verify.test", "password": "passwordSalah123", "nama_perangkat": "Postman P9" }
   ```
   Hasil yang diharapkan: **422** dengan `"code": "VALIDATION_ERROR"`. **[Screenshot]** (password ditutup)
   - **Gambar <n>.** Login API dengan password dummy salah ditolak (422)
2. **Login berhasil, tahap 1.** Request yang sama dengan password benar → **200**, `data.challenge_token`. **[Screenshot]** (password dan `challenge_token` ditutup)
3. **Login berhasil, tahap 2.** `POST http://127.0.0.1:8000/api/v1/auth/two-factor`:
   ```json
   { "challenge_token": "<salin dari langkah 2>", "code": "<6 digit dari authenticator>" }
   ```
   → **200**, `data.token`. **[Screenshot]** (token ditutup). Simpan token untuk logout di akhir.
   - **Gambar <n>.** Login API berhasil (password + TOTP) dan token Sanctum diterbitkan
4. HeidiSQL:
   ```sql
   SELECT id, CONCAT(role,'#',user_id) AS aktor, aksi, hasil, alasan, kanal, ip_address,
          CONVERT_TZ(created_at,'+00:00','+07:00') AS waktu_wib
   FROM audit_logs WHERE aksi = 'login' ORDER BY id DESC LIMIT 2;
   ```
   **[Screenshot]**
   - **Gambar <n>.** Event login berhasil dan login gagal pada `audit_logs`
   - *Keterangan:* Dua event tercatat dengan hasil berbeda. `login/gagal` beralasan `kredensial_salah`, dan `login/berhasil` tercatat setelah kode 2FA benar. Keduanya ber-`kanal` mobile dari IP 127.0.0.1, dan aktor ditampilkan sebagai `admin_keuangan#3`, bukan email.
5. Bukti password dan token tidak tersimpan:
   ```sql
   SELECT COUNT(*) AS jumlah FROM audit_logs
   WHERE CAST(nilai_sesudah AS CHAR) LIKE '%passwordSalah123%'
      OR CAST(nilai_sebelum AS CHAR) LIKE '%passwordSalah123%'
      OR alasan LIKE '%passwordSalah123%'
      OR CAST(nilai_sesudah AS CHAR) REGEXP 'token|password';
   ```
   → `0`. **[Screenshot]**
   - **Gambar <n>.** Pemeriksaan password/token pada audit log (0 baris)

---

## 2.3 DML Data Penting — Glachia Lindri

Data penting: **data master track** (sesuai dokumen).

1. Login web sebagai Super Admin, lalu buka `http://127.0.0.1:8000/admin/track`.
2. **CREATE:** klik **Tambah Track**, isi Kode `UJG` dan Nama `Track Uji Audit Glachia`, lalu klik **Simpan**. **[Screenshot]** track baru di daftar.
3. **UPDATE:** klik ikon **pensil** di baris itu, ubah nama menjadi `Track Uji Audit Glachia (diubah)`, lalu klik **Simpan**. **[Screenshot]**
4. **DELETE:** klik ikon **tempat sampah** di baris itu, lalu konfirmasi. **[Screenshot]** track hilang dari daftar.
   - **Gambar <n>.** Tambah, ubah, dan hapus track uji lewat halaman Track
5. HeidiSQL, cari id objek:
   ```sql
   SELECT entitas_id FROM audit_logs WHERE aksi = 'tambah_track' ORDER BY id DESC LIMIT 1;
   ```
6. Isi `<ID>` dengan hasil langkah 5 (query ini yang diminta di kotak dokumen):
   ```sql
   SELECT aksi, user_id, hasil, nilai_sebelum, nilai_sesudah, created_at
   FROM audit_logs WHERE entitas_type = 'track' AND entitas_id = <ID> ORDER BY created_at, id;
   ```
   **[Screenshot]**
   - **Gambar <n>.** Audit trail CREATE/UPDATE/DELETE pada objek `track#<ID>`
   - *Keterangan:* Tiga event berbeda (`tambah_track`, `ubah_track`, `hapus_track`) tercatat pada objek yang sama oleh Super Admin. `ubah_track` menyimpan nama sebelum dan sesudah. `hapus_track` menyimpan nilai terakhir sebelum dihapus, jadi riwayat tetap ada walaupun barisnya sudah hilang.
7. ```sql
   SELECT * FROM tracks WHERE id = <ID>;
   ```
   → Empty set. **[Screenshot]**
   - **Gambar <n>.** Baris track sudah terhapus, jejak hanya tersisa di audit log

---

## 2.4 Perubahan Role — Citra Paulia

Role **dapat** diubah dari aplikasi, tetapi hanya oleh Super Admin. Jadi yang dikerjakan adalah butir 1 dari modul (audit satu perubahan role yang aman).

1. Login web sebagai Super Admin, lalu buka `http://127.0.0.1:8000/admin/akun`.
2. Cari **Admin Uji Role P9** (`uji.role9@contoh.test`); saat ini perannya Admin Keuangan. **[Screenshot]** baris akun sebelum diubah.
3. Di menu aksi baris itu, pilih **Ubah peran**. Di dialog, pilih **Peran = Admin SILAU**, lalu simpan. **[Screenshot]** dialog dan pesan berhasil.
   - Ubah **akun uji ini saja**.
   - **Gambar <n>.** Super Admin mengubah peran akun uji dari Admin Keuangan ke Admin SILAU
4. HeidiSQL:
   ```sql
   SELECT id, CONCAT(role,'#',user_id) AS aktor, aksi, hasil,
          CONCAT(entitas_type,'#',entitas_id) AS target, nilai_sebelum, nilai_sesudah,
          CONVERT_TZ(created_at,'+00:00','+07:00') AS waktu_wib
   FROM audit_logs WHERE aksi = 'ubah_role' ORDER BY id DESC LIMIT 1;
   ```
   **[Screenshot]**
   - **Gambar <n>.** Record perubahan role dengan nilai sebelum dan sesudah
   - *Keterangan:* Event `ubah_role` mencatat aktor `super_admin#1` dan target `user#24` secara terpisah, dengan `nilai_sebelum` `{"role":"admin_keuangan"}` dan `nilai_sesudah` `{"role":"admin_silau"}`. Mekanisme yang berlaku:
     - role dikelola `spatie/laravel-permission`, dan hanya Super Admin yang dapat mengubah;
     - Super Admin terakhir tidak bisa diturunkan (percobaannya tercatat `ubah_role/ditolak`);
     - token mobile akun itu dicabut saat role berubah.

---

## 2.5 Unauthorized Action — Naufal Ruanda Razha

Endpoint restricted: `GET /api/v1/verifikasi-pembayaran` (khusus Admin Keuangan), diakses dengan token **Admin SILAU**.

1. Ambil token Admin SILAU dengan dua request seperti 2.2 langkah 2–3, tetapi memakai `silau@polibatam-verify.test`. **[Screenshot]** respons `two-factor` 200 (token ditutup).
2. HeidiSQL, kondisi sebelum:
   ```sql
   SELECT COUNT(*) AS tagihan_lunas FROM tagihans WHERE status = 'lunas';
   ```
   Catat angkanya. **[Screenshot]**
3. Postman → `GET http://127.0.0.1:8000/api/v1/verifikasi-pembayaran`, tab **Authorization** → Bearer Token = token SILAU.
   - Hasil yang diharapkan: **403** `{"success":false,"message":"Anda tidak berhak melakukan tindakan ini.","code":"FORBIDDEN"}`. **[Screenshot]** (token ditutup)
   - **Gambar <n>.** Admin SILAU mengakses endpoint verifikasi pembayaran dan ditolak 403
4. *(Opsional, aksi tulis)* `POST http://127.0.0.1:8000/api/v1/verifikasi-pembayaran/TG-2026-000012/lunas` dengan token SILAU → **403**. **[Screenshot]**
5. HeidiSQL:
   ```sql
   SELECT id, CONCAT(role,'#',user_id) AS aktor, aksi, hasil, nilai_sesudah AS permintaan, alasan, kanal, ip_address,
          CONVERT_TZ(created_at,'+00:00','+07:00') AS waktu_wib
   FROM audit_logs WHERE aksi = 'akses_ditolak' ORDER BY id DESC LIMIT 2;
   ```
   **[Screenshot]**
   - **Gambar <n>.** Record audit `akses_ditolak` dengan hasil ditolak
   - *Keterangan:* Penolakan tercatat sebagai `akses_ditolak/ditolak` oleh `admin_silau#2`, dengan path `/api/v1/verifikasi-pembayaran`, metode, `kanal` mobile, dan IP. Kolom `alasan` berisi pesan bawaan paket "User does not have the right roles." (temuan: bahasa Inggris dan tidak menyebut role yang dibutuhkan).
6. Ulangi query langkah 2 → angkanya sama. **[Screenshot]**
   - **Gambar <n>.** Jumlah tagihan lunas tidak berubah setelah percobaan ditolak

---

## 2.6 Audit Review Skenario Bisnis — Carlos Bungaran Simatupang

Skenario: **verifikasi pembayaran formulir** (login Admin Keuangan → tandai Lunas → NPD terbit). Data sudah disiapkan: pendaftaran **PV-2026-000057** (Masuk Kuota), tagihan formulir **TG-2026-000012** berstatus Menunggu Verifikasi.

1. **Event 1, login:** login web sebagai Admin Keuangan (password + 2FA). **[Screenshot]** dasbor.
2. Buka `http://127.0.0.1:8000/admin/verifikasi-pembayaran` dan cari `TG-2026-000012`. **[Screenshot]** antrean.
3. Buka tagihan itu. Periksa bukti dan info "Pendaftaran PV-2026-000057 sudah Masuk Kuota…".
4. **Event 2 dan 3, putusan:** klik **Tandai Lunas**, lalu konfirmasi. **[Screenshot]** pesan berhasil. Sistem otomatis:
   - mencatat `verifikasi_pembayaran`,
   - menerbitkan NPD (`terbitkan_npd`),
   - menerbitkan tagihan semester 1 (`terbitkan_tagihan`).
   - **Gambar <n>.** Admin Keuangan menandai Lunas tagihan TG-2026-000012
5. **Rekonstruksi tanpa source code.** HeidiSQL:
   ```sql
   SET @p := (SELECT id FROM pendaftarans WHERE nomor_pendaftaran = 'PV-2026-000057');
   SELECT a.id,
          CONVERT_TZ(a.created_at,'+00:00','+07:00')                          AS `when`,
          CONCAT(COALESCE(a.role,'sistem'),'#',COALESCE(a.user_id,'-'))        AS who,
          a.aksi                                                              AS what,
          CONCAT(a.entitas_type,'#',a.entitas_id)                             AS objek,
          CONCAT(a.kanal,' ',COALESCE(a.ip_address,'-'))                      AS `where`,
          a.hasil                                                             AS result,
          a.nilai_sesudah, a.alasan
   FROM audit_logs a
   WHERE (a.entitas_type='pendaftaran' AND a.entitas_id=@p)
      OR (a.entitas_type='dokumen' AND a.entitas_id IN (SELECT id FROM dokumens WHERE pendaftaran_id=@p))
      OR (a.entitas_type='tagihan' AND a.entitas_id IN (SELECT id FROM tagihans WHERE pendaftaran_id=@p))
      OR (a.aksi='login' AND a.user_id=3 AND a.created_at >= UTC_TIMESTAMP() - INTERVAL 1 HOUR)
   ORDER BY a.id;
   ```
   **[Screenshot]** seluruh hasil.
   - **Gambar <n>.** Rekonstruksi aktivitas pendaftaran PV-2026-000057 dari audit log
   - *Keterangan:* Urutan yang terbaca:
     1. Peserta membuat draf, mengunggah berkas, dan mengajukan formulir.
     2. Admin SILAU memvalidasi tiga dokumen, lalu pendaftaran Masuk Kuota.
     3. Peserta mengunggah bukti bayar.
     4. Admin Keuangan login, menandai Lunas (`verifikasi_pembayaran`), lalu sistem menerbitkan NPD dan tagihan semester 1.

     Semua dapat dibaca dari kolom who/what/when/where/result tanpa membuka kode.
6. Integritas, di terminal proyek (terminal kedua, karena yang pertama menjalankan `serve`):
   ```powershell
   php artisan audit:verifikasi-hash
   ```
   → "Rantai audit utuh: … entri diperiksa." **[Screenshot]**
   - **Gambar <n>.** Verifikasi hash chain audit log
7. Isi tabel di dokumen:

| Pertanyaan | Dapat dijawab? | Kolom |
|---|---|---|
| Who | **Ya** | user_id, role |
| What | **Ya** | aksi |
| When | **Ya** | created_at |
| Where | **Ya** | entitas_type, entitas_id, kanal |
| Result | **Ya** | hasil, alasan |

> Catatan: data skenario dibuat dengan skrip, sehingga event peserta dan Admin SILAU (sebelum bukti bayar) bertanggal sama dan ber-`kanal` sistem tanpa IP. Event Admin Keuangan yang dijalankan Carlos sendiri ber-`kanal` web dengan IP. Bila ditanya, jelaskan bahwa yang dianalisis adalah tiga event terakhir.

---

## 3.2 Tim (polibatam_verify) — teks untuk menggantikan placeholder di Bab 3

Proyek Polibatam Verify sudah memiliki audit trail terpusat (`AuditLogger`) pada tabel `audit_logs` yang dipetakan ke model Who-What-When-Where-Result, ditambah hash chain SHA-256. Akun aplikasi `pv_app` hanya dapat SELECT/INSERT, dan audit log hanya dibaca Super Admin.

Hasil uji tim:
- Login API gagal dan berhasil (password + TOTP) tercatat sebagai `login` dengan hasil berbeda, tanpa password atau token.
- CREATE/UPDATE/DELETE pada data master track menghasilkan tiga event pada objek yang sama, termasuk nilai sebelum dan sesudah.
- Perubahan role oleh Super Admin tercatat dengan aktor dan target terpisah, serta role lama dan baru.
- Akses Admin SILAU ke endpoint khusus Admin Keuangan ditolak 403 tanpa mengubah data dan tercatat `akses_ditolak/ditolak`.
- Skenario verifikasi pembayaran dapat direkonstruksi sepenuhnya dari audit log, dan rantai hash terverifikasi utuh.

Temuan:
1. Belum ada `request_id`, dan `route`/`method` hanya tercatat pada event `akses_ditolak`.
2. Kolom `alasan` untuk 403 berisi pesan bawaan berbahasa Inggris.
3. Email pada event `buat_akun_admin` tersimpan tanpa disamarkan.
4. Aktor kosong bila Action dijalankan di luar sesi login (proses CLI/skrip).

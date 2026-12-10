> **Usang (arsip).** Ini README sebelum uji instalasi ulang 2 Desember 2026. Panduan yang berlaku: [`README.md`](README.md); daftar perbaikannya ada di [`LAPORAN-INSTALASI.md`](LAPORAN-INSTALASI.md).

# Polibatam Verify

Sistem informasi pendaftaran dan administrasi akademik program **Microcredential Politeknik Negeri Batam**: formulir pendaftaran berbayar, verifikasi berkas (Admin SILAU), verifikasi pembayaran (Admin Keuangan), tagihan semester, refund, rollover semester, ekspor dan arsip periode.

Panduan ini menjelaskan cara memasang aplikasi di komputer lokal (Windows + Laragon), dari clone sampai login pertama.

---

## Daftar isi

1. [Prasyarat](#1-prasyarat)
2. [Ambil kode dan pasang dependensi](#2-ambil-kode-dan-pasang-dependensi)
3. [Siapkan MySQL](#3-siapkan-mysql)
4. [Buat basis data dan akun MySQL](#4-buat-basis-data-dan-akun-mysql)
5. [Isi file .env](#5-isi-file-env)
6. [Buat skema dan data awal](#6-buat-skema-dan-data-awal)
7. [Jalankan aplikasi](#7-jalankan-aplikasi)
8. [Login pertama](#8-login-pertama)
9. [Tes otomatis (opsional)](#9-tes-otomatis-opsional)
10. [Masalah umum](#10-masalah-umum)
11. [Dokumen lanjutan](#11-dokumen-lanjutan)

---

## 1. Prasyarat

| Perangkat | Versi | Keterangan |
|---|---|---|
| [Laragon](https://laragon.org) | Full | Menyediakan Nginx, PHP, MySQL, dan Terminal |
| PHP | 8.4 | Ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `intl`, `gd`, `zip`, `fileinfo`, `sodium` |
| MySQL | 9.7 | Tambahkan lewat menu Laragon → MySQL → Version |
| Composer | 2.x | Sudah ada di Laragon |
| Node.js | 20 atau lebih baru | Untuk Vite + Tailwind |
| Git | terbaru | |
| [Mailpit](https://mailpit.axllent.org) | terbaru | Penampung email lokal: `winget install axllent.mailpit` |
| Aplikasi authenticator | — | Google Authenticator, Microsoft Authenticator, dll. (2FA admin wajib) |

Pastikan `php -v` di terminal menunjukkan **8.4**. Bila muncul versi lain, ubah PATH atau pilih versi PHP lewat menu Laragon.

---

## 2. Ambil kode dan pasang dependensi

Taruh proyek di folder `www` Laragon agar domain `http://polibatam-verify.test` dibuat otomatis.

```bash
cd C:\laragon\www
git clone <url-repo> polibatam-verify
cd polibatam-verify

composer install
npm install
```

> **Composer gagal mengekstrak paket (`unzip` error)?** Jalankan `composer install` dari PowerShell biasa (bukan Git Bash), setelah folder `Git\usr\bin` dan `laragon\usr\bin` dikeluarkan dari PATH sementara, lalu hapus folder sisa `vendor/composer/<hash>` dan ulangi.

---

## 3. Siapkan MySQL

Aplikasi memakai beberapa akun MySQL terpisah dan pengaturan keamanan tertentu, jadi `my.ini` perlu disesuaikan dulu.

1. Buka menu Laragon → MySQL → `my.ini`.
2. Salin isi [`database/paket-db/ops/my.ini.baseline`](database/paket-db/ops/my.ini.baseline) ke bagian `[mysqld]`, **tetapi beri tanda komentar pada baris `skip_name_resolve`** untuk sementara (diaktifkan di langkah 6.5).
3. Buat folder `C:/laragon/data/mysql-secure`.
4. Restart MySQL dari Laragon.

> **MySQL tidak mau start?** Laragon kadang menambahkan baris `default_authentication_plugin` ke `my.ini`, padahal MySQL 9.7 menolaknya. Cek dengan `mysqld --validate-config`, lalu hapus atau beri komentar baris itu.

---

## 4. Buat basis data dan akun MySQL

Semua perintah `mysql ... < file.sql` dijalankan dari **Terminal Laragon** (cmd), karena PowerShell tidak mendukung `<`. Jalankan dari folder `database/paket-db`.

1. **Salin skrip provisioning** dan isi passwordnya:

   ```bash
   cd database\paket-db
   copy sql\00_provisioning_akun.sql sql\00_terisi.sql
   ```

   Ganti setiap `<RAHASIA_...>` di `sql/00_terisi.sql` dengan password acak minimal 24 karakter (huruf besar, kecil, angka, simbol). File `00_terisi.sql` sudah diabaikan Git. **Jangan** isi password di `00_provisioning_akun.sql`.

2. **Jalankan sebagai root:**

   ```bash
   mysql -u root -p < sql\00_terisi.sql
   ```

   Skrip ini membuat basis data `polibatam_verify` dan `polibatam_verify_restore`, serta akun:

   | Akun | Dipakai untuk |
   |---|---|
   | `pv_app` | Aplikasi (web, API, queue, scheduler) |
   | `pv_report` | Dasbor, ekspor, arsip (hanya baca VIEW) |
   | `pv_migrator` | Migration; dikunci di luar waktu deploy |
   | `pv_dba` | Administrasi: GRANT, restore |
   | `pv_backup` | Backup harian |

3. Simpan semua password di password manager. Password hanya boleh ada di `.env` dan file `.cnf` lokal.

Penjelasan lengkap akun dan hak aksesnya ada di [`database/paket-db/README.md`](database/paket-db/README.md).

---

## 5. Isi file .env

```bash
copy .env.example .env
php artisan key:generate
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

Tempel hasil perintah terakhir ke `NIK_HMAC_KEY=`. Kunci ini harus **berbeda** dari `APP_KEY`.

Lalu sesuaikan bagian basis data. Password **wajib** diberi tanda kutip:

```dotenv
APP_URL=http://polibatam-verify.test
PV_PREVIEW=true               # opsional: halaman pratinjau desain di /_preview

DB_DATABASE=polibatam_verify
DB_USERNAME=pv_app
DB_PASSWORD="<password pv_app>"

DB_REPORT_USERNAME=pv_report
DB_REPORT_PASSWORD="<password pv_report>"

DB_MIGRATOR_USERNAME=pv_migrator
DB_MIGRATOR_PASSWORD="<password pv_migrator>"
```

> Periksa `DB_DATABASE` dan `DB_USERNAME`: harus `polibatam_verify` dan `pv_app`, jangan dibiarkan berisi nilai lain dari `.env.example`.

Bagian email sudah mengarah ke Mailpit (`127.0.0.1:1025`), dan queue/sesi/cache memakai driver `database`, jadi tidak perlu diubah.

Jangan pernah meng-commit `.env` atau salinannya. `.gitignore` mengabaikan semua file `.env*` kecuali `.env.example`.

---

## 6. Buat skema dan data awal

Jalankan dari folder root proyek kecuali disebut lain.

### 6.1 Skema tabel, VIEW, trigger

```bash
php artisan migrate --database=mysql_migrator
```

Migration menjalankan paket SQL di `database/paket-db/sql` (01, 01b–01d, 02, 03), ditambah tabel Telescope (khusus lokal) dan pengaturan pengingat tagihan.

### 6.2 Data awal (role, permission, pengaturan, kriteria, contoh track)

Dari folder `database/paket-db`, di Terminal Laragon:

```bash
mysql -h 127.0.0.1 -u pv_migrator -p polibatam_verify < sql\04_seed_data_awal.sql
```

### 6.3 GRANT dan kunci akun migrator

```bash
mysql -h 127.0.0.1 -u pv_dba -p < sql\05_grants_dan_kunci.sql
mysql -h 127.0.0.1 -u pv_dba -p < sql\08_grants_telescope_lokal.sql
```

Setelah 05, akun `pv_migrator` terkunci. Untuk menjalankan migration baru di kemudian hari: buka kunci → `migrate` → jalankan ulang 05 (lihat [README paket DB §3.2](database/paket-db/README.md)).

### 6.4 Data dummy untuk mencoba aplikasi (lokal saja)

```bash
mysql -h 127.0.0.1 -u pv_dba -p < sql\06_seed_dummy_lokal.sql
```

### 6.5 Aktifkan `skip_name_resolve`

Hapus tanda komentar pada `skip_name_resolve` di `my.ini`, lalu restart MySQL. Setelah ini, `root` tidak lagi bisa login lewat TCP `127.0.0.1`. Untuk administrasi pakai `pv_dba`. Bila tetap perlu root, gunakan `mysql -u root -p --protocol=MEMORY` (aktifkan `shared_memory=ON` di `[mysqld]` dan `protocol=TCP` di `[client]`).

---

## 7. Jalankan aplikasi

1. Di Laragon klik **Start All** (Nginx + MySQL).
2. Jalankan Mailpit di jendela terpisah: `mailpit`. Kotak masuk ada di http://localhost:8025.
3. Buka tiga terminal di folder proyek:

   ```bash
   npm run dev              # Vite (CSS/JS); atau sekali saja: npm run build
   php artisan queue:work   # email, ekspor, arsip, rollover
   php artisan schedule:work # tugas terjadwal (buka/tutup periode, pengingat, dll.)
   ```

4. Buka **http://polibatam-verify.test**.

Tanpa Nginx Laragon, bisa juga pakai `php artisan serve` lalu buka http://127.0.0.1:8000 (ubah `APP_URL` sesuai).

---

## 8. Login pertama

Data dummy (langkah 6.4) menyediakan akun berikut, semuanya berpassword `Uji12345!`:

| Email | Peran |
|---|---|
| `superadmin@polibatam-verify.test` | Super Admin |
| `silau@polibatam-verify.test` | Admin SILAU |
| `keuangan@polibatam-verify.test` | Admin Keuangan |
| `track@polibatam-verify.test` | Admin Track |
| `peserta1@contoh.test` s.d. `peserta4@contoh.test` | Calon peserta / peserta didik dengan data contoh |

- **Admin:** saat login pertama diminta mengaktifkan 2FA. Pindai kode QR dengan aplikasi authenticator, masukkan kode 6 digit, lalu simpan *recovery code*.
- **Peserta baru:** daftar lewat halaman Registrasi. Email verifikasi masuk ke Mailpit (http://localhost:8025).
- NIK dan nomor rekening akun dummy sengaja kosong, karena keduanya harus dienkripsi oleh aplikasi dengan `APP_KEY` milik Anda.

---

## 9. Tes otomatis (opsional)

Tes memakai basis data MySQL terpisah `polibatam_verify_test` dengan akun `pv_test`.

1. Salin `database/paket-db/sql/07_akun_tes_lokal.sql` ke `07_terisi.sql` (sudah diabaikan Git), lalu ganti `<RAHASIA_TEST>` dengan password pilihan Anda.
2. Jalankan sebagai root: `mysql -u root -p < sql\07_terisi.sql`.
3. Tambahkan ke `.env`:

   ```dotenv
   DB_TEST_DATABASE=polibatam_verify_test
   DB_TEST_USERNAME=pv_test
   DB_TEST_PASSWORD="<password pv_test>"
   ```

4. Jalankan:

   ```bash
   composer test    # Pest
   composer lint    # Pint + Larastan
   ```

Tes kinerja rollover 5.000 peserta dilewati secara bawaan. Aktifkan dengan `PV_UJI_KINERJA=1` (butuh ±4 menit).

---

## 10. Masalah umum

| Gejala | Penyebab & solusi |
|---|---|
| `Access denied for user 'pv_app'` | Password di `.env` tidak diberi tanda kutip, atau tidak sama dengan yang di `00_terisi.sql` |
| Akun `pv_dba`/`pv_migrator` terkunci | Lima kali salah password. Buka sebagai root: `ALTER USER 'pv_dba'@'127.0.0.1' ACCOUNT UNLOCK;` |
| Root tidak bisa login setelah langkah 6.5 | Efek `skip_name_resolve`. Pakai `pv_dba`, atau `mysql -u root -p --protocol=MEMORY` |
| `ERROR 1419` saat trigger dibuat | `log_bin_trust_function_creators` belum `ON`; cek baseline `my.ini` |
| `migrate` ditolak untuk `pv_migrator` | Akun terkunci oleh 05. Buka kunci dengan `pv_dba`, migrate, lalu jalankan ulang 05 |
| Halaman tanpa gaya (CSS hilang) | `npm run dev` belum berjalan, atau jalankan `npm run build` |
| Email tidak muncul | Mailpit belum dijalankan, atau `queue:work` belum berjalan |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan config:clear`, lalu restart `php artisan serve`/`queue:work` |
| `/_preview` menampilkan 404 | `PV_PREVIEW=true` dan `APP_ENV=local` belum diset |

---

## 11. Dokumen lanjutan

| Dokumen | Isi |
|---|---|
| [`CLAUDE.md`](CLAUDE.md) | Ringkasan arsitektur, stack, business rule kritis, jadwal scheduler |
| [`database/paket-db/README.md`](database/paket-db/README.md) | Detail paket basis data: akun, ketentuan, backup & restore, peringatan teknis |
| [`doc/PRD-CLAUDE-CODE.md`](doc/PRD-CLAUDE-CODE.md) | Aturan kerja, struktur folder, pembagian paket P00–P12 |
| [`doc/uji/`](doc/uji/) | Panduan uji manual per paket |
| [`doc/srs-fr-br.md`](doc/srs-fr-br.md), [`doc/srs-nfr.md`](doc/srs-nfr.md) | Kebutuhan fungsional, business rule, dan non-fungsional |
| `postman/` | Dokumentasi REST API v1 (Scribe) dan koleksi Postman untuk aplikasi mobile admin |

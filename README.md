# Polibatam Verify

Sistem informasi pendaftaran dan administrasi akademik program **Microcredential Politeknik Negeri Batam**: formulir pendaftaran berbayar, verifikasi berkas (Admin SILAU), verifikasi pembayaran (Admin Keuangan), tagihan semester, refund, rollover semester, ekspor dan arsip periode.

Panduan ini menjelaskan cara memasang aplikasi di komputer lokal (Windows + Laragon), dari clone sampai login pertama. Diuji ulang pada 2 Desember 2026 (PHP 8.4.28, MySQL 9.7.4, Node 22).

> **Urutan itu penting.** Langkah 6.5 mematikan login root lewat TCP. Semua pekerjaan yang butuh root (termasuk akun tes) dijalankan **sebelum** langkah itu.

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
9. [Tes otomatis](#9-tes-otomatis)
10. [Masalah umum](#10-masalah-umum)
11. [Dokumen lanjutan](#11-dokumen-lanjutan)
12. [Aplikasi mobile](#12-aplikasi-mobile)
13. [Menjalankan online](#13-menjalankan-online)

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
| [Mailpit](https://mailpit.axllent.org) | terbaru | Penampung email lokal |
| Aplikasi authenticator | — | Google Authenticator, Microsoft Authenticator, dll. (2FA admin wajib) |

### Cek cepat

```bash
php -v                 # harus 8.4
php -m                 # pastikan kedelapan ekstensi di atas muncul
composer --version
node -v
mysql --version        # harus 9.7
```

- **Ekstensi `zip` tidak muncul?** Bawaan Laragon masih mengomentarinya. Buka menu Laragon → PHP → `php.ini`, ubah `;extension=zip` menjadi `extension=zip`, simpan. Tanpa ini `composer install` gagal mengekstrak paket.
- **Mailpit belum ada?** `winget install axllent.mailpit`, lalu **tutup dan buka lagi terminal** supaya perintah `mailpit` dikenali.

---

## 2. Ambil kode dan pasang dependensi

Laragon membuat domain dari **nama folder**. Clone dengan nama `polibatam-verify` agar domainnya `http://polibatam-verify.test`. Bila folder Anda bernama lain (mis. `polibatam-verify-web`), domainnya menjadi `http://polibatam-verify-web.test` dan `APP_URL` di langkah 5 harus disesuaikan.

```bash
cd C:\laragon\www
git clone <url-repo> polibatam-verify
cd polibatam-verify

composer install
npm install
```

> **Composer gagal mengekstrak paket (`unzip` error)?** Pastikan ekstensi `zip` aktif (langkah 1). Bila masih gagal, jalankan `composer install` dari PowerShell biasa (bukan Git Bash) setelah folder `Git\usr\bin` dan `laragon\usr\bin` dikeluarkan dari PATH sementara, hapus folder sisa `vendor/composer/<hash>`, lalu ulangi.

---

## 3. Siapkan MySQL

Aplikasi memakai beberapa akun MySQL terpisah dan pengaturan keamanan tertentu, jadi `my.ini` perlu disesuaikan dulu.

1. Buka menu Laragon → MySQL → `my.ini`.
2. Salin isi [`database/paket-db/ops/my.ini.baseline`](database/paket-db/ops/my.ini.baseline) ke bagian `[mysqld]`, **tetapi beri tanda komentar pada baris `skip_name_resolve`** untuk sementara (diaktifkan di langkah 6.5).
3. Tambahkan juga dua baris ini sekarang, agar root tetap bisa dipakai setelah langkah 6.5:

   ```ini
   [client]
   protocol=TCP          ; alat biasa tetap memakai TCP

   [mysqld]
   shared_memory=ON      ; jalur cadangan root: mysql -u root -p --protocol=MEMORY
   ```

4. Buat folder `C:/laragon/data/mysql-secure`.
5. Periksa konfigurasi, lalu restart MySQL dari Laragon:

   ```bash
   mysqld --defaults-file="C:\laragon\bin\mysql\<versi>\my.ini" --validate-config
   ```

> **MySQL tidak mau start?** Laragon kadang menambahkan baris `default_authentication_plugin` ke `my.ini`, padahal MySQL 9.7 menolaknya. Hapus atau beri komentar baris itu. Untuk mencegahnya terulang, `my.ini` boleh diberi atribut **Read-only** (klik kanan → Properties) — tapi ingat untuk melepasnya setiap kali Anda mengedit `my.ini`, termasuk di langkah 6.5.

---

## 4. Buat basis data dan akun MySQL

Semua perintah `mysql ... < file.sql` dijalankan dari **Terminal Laragon** (cmd), karena PowerShell tidak mendukung `<`. Jalankan dari folder `database/paket-db`.

1. **Salin skrip provisioning** (akun utama dan akun tes) lalu isi passwordnya:

   ```bash
   cd database\paket-db
   copy sql\00_provisioning_akun.sql sql\00_terisi.sql
   copy sql\07_akun_tes_lokal.sql   sql\07_terisi.sql
   ```

   Ganti setiap `<RAHASIA_...>` di kedua file `*_terisi.sql` dengan password acak minimal 24 karakter (huruf besar, kecil, angka, simbol). Kedua file sudah diabaikan Git. **Jangan** isi password di file aslinya.

   > Hindari karakter `'` `"` `\` `$` `#` dan backtick di password: karakter itu merusak string SQL atau dibaca sebagai variabel/komentar di `.env`. Simbol yang aman: `! @ % ^ * - _ = +`.

2. **Jalankan sebagai root** (sekarang root masih bisa login lewat TCP):

   ```bash
   mysql -u root -p < sql\00_terisi.sql
   mysql -u root -p < sql\07_terisi.sql
   ```

   Laragon bawaan: root belum berpassword, tekan Enter saat diminta. Skrip `00` **memasang password root** dari file Anda. Proyek lain di Laragon yang memakai root tanpa password perlu disesuaikan.

   Skrip ini membuat basis data `polibatam_verify`, `polibatam_verify_restore`, `polibatam_verify_test`, serta akun:

   | Akun | Dipakai untuk |
   |---|---|
   | `pv_app` | Aplikasi (web, API, queue, scheduler) |
   | `pv_report` | Dasbor, ekspor, arsip (hanya baca VIEW) |
   | `pv_migrator` | Migration; dikunci di luar waktu deploy |
   | `pv_dba` | Administrasi: GRANT, restore |
   | `pv_backup` | Backup harian |
   | `pv_test` | Tes otomatis Pest (lokal saja) |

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

Lalu isi password basis data. Password **wajib** diberi tanda kutip:

```dotenv
APP_URL=http://polibatam-verify.test   # sesuaikan dengan nama folder (langkah 2)
PV_PREVIEW=true                        # opsional: halaman pratinjau desain di /_preview

DB_DATABASE=polibatam_verify
DB_USERNAME=pv_app
DB_PASSWORD="<password pv_app>"

DB_REPORT_USERNAME=pv_report
DB_REPORT_PASSWORD="<password pv_report>"

DB_MIGRATOR_USERNAME=pv_migrator
DB_MIGRATOR_PASSWORD="<password pv_migrator>"

DB_TEST_DATABASE=polibatam_verify_test
DB_TEST_USERNAME=pv_test
DB_TEST_PASSWORD="<password pv_test>"

ALERT_TEKNIS_EMAIL=                    # opsional: penerima email bila proses terjadwal gagal 3x berturut-turut
```

Bagian email sudah mengarah ke Mailpit (`127.0.0.1:1025`), dan queue/sesi/cache memakai driver `database`, jadi tidak perlu diubah.

Jangan pernah meng-commit `.env` atau salinannya. `.gitignore` mengabaikan semua file `.env*` kecuali `.env.example`.

> Satu-dua baris `local.ERROR ... Access denied for user 'pv_app'` di `storage/logs/laravel.log` selama langkah 5–6 itu normal: Telescope mencoba mencatat perintah sebelum password dan GRANT siap. Error ini tidak muncul lagi setelah langkah 6.3.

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

Hasil yang diharapkan: 5 role, 26 permission, 14 pengaturan, 10 kriteria, 4 track, 8 peminatan.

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

Hapus tanda komentar pada `skip_name_resolve` di `my.ini` (lepas dulu atribut Read-only bila dipasang), lalu restart MySQL.

Setelah ini, `root` tidak lagi bisa login lewat TCP `127.0.0.1`. Untuk administrasi pakai `pv_dba`. Bila tetap perlu root:

```bash
mysql -u root -p --protocol=MEMORY
```

(berfungsi karena `shared_memory=ON` sudah dipasang di langkah 3).

---

## 7. Jalankan aplikasi

1. Di Laragon klik **Start All** (Nginx + MySQL). Laragon akan meminta izin administrator untuk menambahkan domain `.test` ke file hosts — setujui.
2. Jalankan Mailpit di jendela terpisah: `mailpit`. Kotak masuk ada di http://localhost:8025.
3. Buka tiga terminal di folder proyek:

   ```bash
   npm run dev               # Vite (CSS/JS); atau sekali saja: npm run build
   php artisan queue:work    # email, ekspor, arsip, rollover
   php artisan schedule:work # tugas terjadwal (buka/tutup periode, pengingat, dll.)
   ```

4. Buka **http://polibatam-verify.test** (atau domain sesuai nama folder).

**Tanpa Nginx Laragon / tanpa hak admin:** jalankan `php artisan serve`, set `APP_URL=http://127.0.0.1:8000`, lalu `php artisan config:clear`, dan buka http://127.0.0.1:8000.

---

## 8. Login pertama

Data dummy (langkah 6.4) menyediakan akun berikut, semuanya berpassword `Uji12345!`:

| Email | Peran | Setelah login |
|---|---|---|
| `superadmin@polibatam-verify.test` | Super Admin | Halaman aktivasi 2FA |
| `silau@polibatam-verify.test` | Admin SILAU | Halaman aktivasi 2FA |
| `keuangan@polibatam-verify.test` | Admin Keuangan | Halaman aktivasi 2FA |
| `track@polibatam-verify.test` | Admin Track | Halaman aktivasi 2FA |
| `peserta1@contoh.test` s.d. `peserta4@contoh.test` | Calon peserta / peserta didik dengan data contoh | Dasbor |

- **Admin:** pindai kode QR dengan aplikasi authenticator, masukkan kode 6 digit, lalu simpan *recovery code*.
- **Peserta baru:** daftar lewat halaman Registrasi. Email verifikasi masuk ke Mailpit (http://localhost:8025) — pastikan `queue:work` berjalan.
- NIK dan nomor rekening akun dummy sengaja kosong, karena keduanya harus dienkripsi oleh aplikasi dengan `APP_KEY` milik Anda.

---

## 9. Tes otomatis

Akun `pv_test` dan basis data `polibatam_verify_test` sudah dibuat di langkah 4, dan kredensialnya sudah ada di `.env` (langkah 5). Jalankan:

```bash
php artisan config:clear
composer test    # Pest
composer lint    # Pint + Larastan
```

Hasil yang diharapkan: semua lulus, 1 dilewati. Yang dilewati adalah tes kinerja rollover 5.000 peserta; aktifkan dengan `PV_UJI_KINERJA=1` (butuh ±4 menit).

> Lupa membuat akun tes sebelum langkah 6.5? Jalankan `mysql -u root -p --protocol=MEMORY < sql\07_terisi.sql`.

---

## 10. Masalah umum

| Gejala | Penyebab & solusi |
|---|---|
| `composer install` gagal mengekstrak paket | Ekstensi `zip` belum aktif di `php.ini` (langkah 1) |
| `mailpit` tidak dikenali setelah dipasang | Terminal belum dibuka ulang sejak `winget install` |
| `Access denied for user 'pv_app'` | Password di `.env` tidak diberi tanda kutip, tidak sama dengan yang di `00_terisi.sql`, atau berisi `$`/`"`/`#` |
| `Access denied ... database 'kb_p5'` | `.env` disalin dari `.env.example` versi lama; set `DB_DATABASE=polibatam_verify`, `DB_USERNAME=pv_app` |
| Akun `pv_dba`/`pv_migrator` terkunci | Lima kali salah password. Buka sebagai root: `ALTER USER 'pv_dba'@'127.0.0.1' ACCOUNT UNLOCK;` |
| Root tidak bisa login setelah langkah 6.5 | Efek `skip_name_resolve`. Pakai `pv_dba`, atau `mysql -u root -p --protocol=MEMORY` |
| `my.ini` tidak bisa disimpan (Access denied) | Atribut Read-only. Lepas, edit, lalu pasang lagi |
| `ERROR 1419` saat trigger dibuat | `log_bin_trust_function_creators` belum `ON`; cek baseline `my.ini` |
| `migrate` ditolak untuk `pv_migrator` | Akun terkunci oleh 05. Buka kunci dengan `pv_dba`, migrate, lalu jalankan ulang 05 |
| Domain `.test` tidak terbuka | Nama folder berbeda dari domain, atau Laragon tidak diberi izin admin untuk file hosts. Pakai `php artisan serve` (langkah 7) |
| Halaman tanpa gaya (CSS hilang) | `npm run dev` belum berjalan, atau jalankan `npm run build` |
| Email tidak muncul | Mailpit belum dijalankan, atau `queue:work` belum berjalan |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan config:clear`, lalu restart `php artisan serve`/`queue:work` |
| `/_preview` menampilkan 404 | `PV_PREVIEW=true` dan `APP_ENV=local` belum diset |
| `composer test` berhenti: *process exceeded the timeout of 300 seconds* | `composer.json` versi lama. Skrip `test` kini mematikan batas waktu (`Composer\Config::disableProcessTimeout`); bisa juga `php vendor/bin/pest` langsung |

---

## 11. Dokumen lanjutan

| Dokumen | Isi |
|---|---|
| [`CLAUDE.md`](CLAUDE.md) | Ringkasan arsitektur, stack, business rule kritis, jadwal scheduler |
| [`LAPORAN-INSTALASI.md`](LAPORAN-INSTALASI.md) | Catatan error dan perbaikan dari uji instalasi 2 Desember 2026 |
| [`database/paket-db/README.md`](database/paket-db/README.md) | Detail paket basis data: akun, ketentuan, backup & restore, peringatan teknis |
| [`doc/PRD-CLAUDE-CODE.md`](doc/PRD-CLAUDE-CODE.md) | Aturan kerja, struktur folder, pembagian paket P00–P12 |
| [`doc/uji/`](doc/uji/) | Panduan uji manual per paket (`P00`–`P12`), mobile (`PM.md`), dan gerbang NFR (`PN.md`) |
| [`doc/srs-fr-br.md`](doc/srs-fr-br.md), [`doc/srs-nfr.md`](doc/srs-nfr.md) | Kebutuhan fungsional, business rule, dan non-fungsional |
| `postman/` | Dokumentasi REST API v1 (Scribe) dan koleksi Postman untuk aplikasi mobile admin |
| [`tests/k6/`](tests/k6/README.md) | Skrip uji beban k6 (baca & tulis konkuren) |
| [`deploy/`](deploy/README.md) | Contoh konfigurasi Nginx dan Supervisor untuk server Linux |
| `../polibatam_verify_mobile` | Repo terpisah aplikasi mobile Flutter (Admin SILAU & Admin Keuangan) |

---

## 12. Aplikasi mobile

Aplikasi mobile (Admin SILAU & Admin Keuangan) ada di repo terpisah `../polibatam_verify_mobile`. Cara pasang, menjalankan di emulator/HP (kabel USB, Wi-Fi, atau backend online), dan membuat APK ada di README repo itu.

Ringkasnya, backend web harus bisa dijangkau HP:

| HP terhubung lewat | Backend dijalankan | `API_BASE_URL` di aplikasi |
|---|---|---|
| Emulator Android | `php artisan serve` | bawaan (`http://10.0.2.2:8000/api/v1`) |
| Kabel USB | `php artisan serve` + `adb reverse tcp:8000 tcp:8000` | `http://127.0.0.1:8000/api/v1` |
| Wi-Fi yang sama | `php artisan serve --host=0.0.0.0` + izin firewall port 8000 | `http://<IP-laptop>:8000/api/v1` |
| Internet (jaringan apa saja) | Online, lihat §13 | `https://<domain>/api/v1` |

---

## 13. Menjalankan online

Ada dua cara, tergantung tujuannya.

### 13.1 Demo sementara dari laptop (tunnel)

Cocok untuk presentasi atau uji dari HP dengan data seluler. Aplikasi tetap berjalan di laptop; layanan tunnel memberi alamat `https://` publik sementara. Laptop harus tetap menyala, dan alamatnya berganti setiap kali tunnel dijalankan ulang. **Bukan untuk produksi.**

1. Pasang cloudflared (sekali saja, tanpa akun): `winget install Cloudflare.cloudflared`, lalu buka ulang terminal.
2. Ubah `.env` selama demo:

   ```dotenv
   APP_ENV=staging          # mematikan Telescope (/telescope) dan /_preview agar tidak terbuka ke publik
   APP_DEBUG=false          # pesan galat tidak menampilkan isi kode/konfigurasi
   TRUSTED_PROXIES=127.0.0.1  # agar alamat https dari tunnel terbaca, CSS/JS dan tautan tidak rusak
   ```

3. Hentikan `npm run dev` bila sedang berjalan (selama aktif, CSS diambil dari `localhost:5173` yang tidak terjangkau dari luar), lalu:

   ```bash
   npm run build
   php artisan config:clear
   php artisan serve                 # terminal 1
   php artisan queue:work            # terminal 2 (email, ekspor)
   cloudflared tunnel --url http://127.0.0.1:8000   # terminal 3
   ```

4. Terminal 3 menampilkan alamat seperti `https://kata-kata-acak.trycloudflare.com`. Buka di browser mana saja.
5. Agar tautan di email (verifikasi, reset password) memakai alamat itu, isi `APP_URL=https://kata-kata-acak.trycloudflare.com`, lalu `php artisan config:clear` dan restart `queue:work`.
6. Aplikasi mobile: `flutter run --dart-define=API_BASE_URL=https://kata-kata-acak.trycloudflare.com/api/v1`.

Selesai demo: matikan tunnel (Ctrl+C), kembalikan `.env` (`APP_ENV=local`, `APP_DEBUG=true`, `TRUSTED_PROXIES=` kosong, `APP_URL` semula), lalu `php artisan config:clear`.

> Alternatif: Laragon punya ngrok bawaan (menu Laragon → www → Share). ngrok butuh akun gratis dan authtoken; langkah 2–6 di atas tetap berlaku.

### 13.2 Server sungguhan (staging/produksi)

Untuk dipakai sebenarnya: server Linux (VPS atau server kampus) dengan domain dan HTTPS. Langkah lengkap ada di [`deploy/README.md`](deploy/README.md): persiapan server, basis data, `.env` produksi, Nginx + sertifikat, worker antrean, cron scheduler, backup, dan cara memperbarui aplikasi.


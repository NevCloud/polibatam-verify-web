# Panduan Uji PN — Gerbang NFR lintas modul

Status: **Menunggu Uji**. Tidak ada perubahan skema. Kode baru: `app/Services/PemantauJadwal.php`, `app/Jobs/JalankanUlangPerintah.php`, `app/Notifications/AlertJadwalGagal.php`, `app/Actions/Pendaftaran/AnonimkanRetensi.php`, `app/Console/Commands/AnonimkanDataRetensi.php`, `routes/console.php`, `tests/Feature/PN/`, `tests/k6/`, `deploy/`.

## Prasyarat

- MySQL lokal berjalan; `php artisan serve`, `php artisan queue:work`, Mailpit (untuk TC-PN-04).
- `.env`: isi `ALERT_TEKNIS_EMAIL=teknis@contoh.test` (baru, lihat `.env.example`).
- k6 (`winget install k6`) dan Node (`npx newman`).

## Kasus Uji

| ID | Terkait | Langkah | Hasil diharapkan | Hasil (diisi penguji) |
|---|---|---|---|---|
| TC-PN-01 | Semua | `composer test` | **590 tes = 589 lulus + 1 dilewati** (uji kinerja P10, `PV_UJI_KINERJA=1`); PN = 15 tes | |
| TC-PN-02 | — | `composer lint` | Pint `passed`; Larastan `[OK] No errors` | |
| TC-PN-03 | NFR-25 | `php artisan schedule:list` | 10 jadwal; semua kecuali `audit:verifikasi-hash` dipantau `PemantauJadwal`; tambahan `retensi:anonimkan` tgl 1 04.00 WIB | |
| TC-PN-04 | NFR-25, A-101 | Buat `ekspor:bersihkan` gagal tanpa mematikan MySQL (cache & antrean memakai MySQL): PowerShell di `storage\app`: `Rename-Item ekspor ekspor.bak; New-Item ekspor -ItemType File`. Jalankan `php artisan schedule:test --name=ekspor:bersihkan` 3×. Kembalikan: `Remove-Item ekspor; Rename-Item ekspor.bak ekspor`, lalu jalankan sekali lagi (cara lama "matikan MySQL" tidak dapat dipakai: penghitung gagal & job ulang tersimpan di MySQL) | Gagal ke-1 & ke-2: job `JalankanUlangPerintah` tertunda 5 menit di antrean. Gagal ke-3: `storage/logs/laravel.log` berisi `CRITICAL … gagal 3 kali` dan email "Proses terjadwal gagal" masuk Mailpit ke `ALERT_TEKNIS_EMAIL`. Jalankan sukses sekali → penghitung reset | |
| TC-PN-05 | NFR-13, A-100 | Di DB **lokal**: ubah `updated_at` satu pendaftaran Dibatalkan menjadi 6 tahun lalu (akun `pv_migrator`), lalu `php artisan retensi:anonimkan` | Keluaran "1 pendaftaran dianonimkan."; `nama_lengkap` = `[dianonimkan]`, NIK/HP/alamat NULL; folder berkas `storage/app/private/pendaftaran/{id}` terhapus; audit `anonimkan_retensi`. Jalankan ulang → "0 pendaftaran dianonimkan." | |
| TC-PN-06 | NFR-01 | `APP_ENV=production` sementara lalu `php artisan tinker --execute="echo url('/');"` | URL diawali `https://` (kembalikan `APP_ENV=local`) | |
| TC-PN-07 | NFR-01, NFR-02 | Pasang `deploy/nginx-polibatam-verify.conf` di staging, uji di SSL Labs | HTTP → 301 HTTPS; TLS 1.2/1.3 saja; header HSTS, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`; nilai **A** | |
| TC-PN-08 | TST-43–67 | `php artisan test tests/Feature/PN/KeamananUasTest.php` | 9 tes lulus: akses lintas role (403), Draf tersembunyi (404), token dicabut/kedaluwarsa (401), injeksi SQL/XSS ditolak, tidak ada SQL mentah dari `$request` | |
| TC-PN-09 | NFR-14/20/27, T-47 | Di **staging**: ikuti `tests/k6/README.md` (`baca.js`, lalu `siapkan-peserta.php` + `tulis-konkuren.js`) | `baca.js`: p95 < 2 s, galat < 1 %. `tulis-konkuren.js`: setiap VU mendapat nomor `PV-{TAHUN}-{6 digit}` unik, tidak ada 500, p95 < 3 s | |
| TC-PN-10 | P06, T-27 | `npx newman run postman/uji-p06.postman_collection.json -e postman/uji-p06.postman_environment.json` (isi token sesuai TC-P06-11) | **31/31 asersi lulus** (dijalankan Claude 09-12-2026 di DB lokal) | |
| TC-PN-11 | NFR-30–33 | Ikuti `deploy/README.md` bagian Cadangan: `mysqldump` dengan `pv_backup` lalu pulihkan ke DB kosong | Pemulihan berhasil; jumlah baris tabel utama sama; `php artisan audit:verifikasi-hash` lulus pada DB pulihan | |
| TC-PN-12 | NFR-44 | Ukur cakupan kode: `php -d extension=pcov vendor/bin/pest --coverage --min=80` (butuh ekstensi PCOV terpasang) | Modul kritis (`app/Actions`, `app/Services`) ≥ 80 % | |
| TC-PN-13 | Email | Staging: kirim email uji, periksa header | SPF, DKIM, DMARC `pass` (lihat `deploy/README.md`) | |

## Catatan

- TC-PN-09, 11, 12, 13 bersifat operasional dan tidak dijalankan Claude. Cakupan (TC-PN-12) tidak dijalankan karena memuat ekstensi PHP hasil unduhan butuh persetujuan pemilik mesin.
- Hasil k6 lokal (09-12-2026, `artisan serve` satu ulir): 5/5 nomor pendaftaran terbit unik, tanpa 500; latensi tidak representatif.
- Data uji lokal yang dibuat untuk PN/Newman/k6: akun `newman-draf@polibatam-verify.test` (Draf 54), akun `k6-001`–`k6-005@polibatam-verify.test` (draf dibuat lalu dibatalkan; sandi `UjiBeban!2026`), token Sanctum uji untuk `silau@`/`keuangan@polibatam-verify.test` di `postman/uji-p06.postman_environment.json` (diabaikan Git).

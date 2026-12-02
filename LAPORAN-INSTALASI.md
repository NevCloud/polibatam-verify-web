# Laporan Instalasi Lokal — 2 Desember 2026

Menjalankan semua langkah di `README.md` pada Windows 11 + Laragon (PHP 8.4.28, MySQL 9.7.4, Node 22, Composer 2.10).
Hasil akhir: aplikasi berjalan, login semua akun dummy berhasil, **574 tes lulus / 1 dilewati**, `composer lint` bersih.

## Hasil per langkah

| Langkah README | Hasil |
|---|---|
| 1. Prasyarat | Gagal sebagian → diperbaiki (Error 1, 2) |
| 2. `composer install`, `npm install` | OK (setelah Error 1 diperbaiki) |
| 3. Siapkan MySQL | `my.ini` sudah berisi baseline; MySQL belum berjalan → dijalankan, `--validate-config` OK |
| 4. Basis data & akun MySQL | OK — akun `pv_app`, `pv_report`, `pv_migrator`, `pv_dba`, `pv_backup` dibuat |
| 5. File `.env` | Error 3 → diperbaiki |
| 6.1 Migration | OK — 9 migration |
| 6.2 Seed awal | OK — 5 role, 26 permission, 14 pengaturan, 10 kriteria, 4 track, 8 peminatan |
| 6.3 GRANT & kunci migrator | OK |
| 6.4 Data dummy | OK — 10 user, 4 pendaftaran, 3 tagihan, 17 tarif |
| 6.5 `skip_name_resolve` | Error 4 → diperbaiki |
| 7. Jalankan aplikasi | Error 5 → pakai `php artisan serve`; `/`, `/login`, `/_preview`, Mailpit semua HTTP 200 |
| 8. Login pertama | OK — 4 akun admin → `/aktivasi/autentikator` (2FA), `peserta1` → `/dasbor` |
| 9. Tes otomatis | Error 7, 8 → diperbaiki; 574 lulus, 1 dilewati (tes kinerja, memang bawaan) |

## Daftar error dan perbaikannya

| # | Error | Penyebab | Perbaikan | Status |
|---|---|---|---|---|
| 1 | Ekstensi PHP `zip` tidak aktif | Baris `;extension=zip` masih dikomentari di `php.ini` Laragon | Hapus `;` di `C:\laragon\bin\php\php-8.4.28-Win32-vs17-x64\php.ini` (cadangan: `php.ini.bak-sebelum-zip`) | Selesai |
| 2 | `mailpit` tidak ditemukan | Belum terpasang | `winget install axllent.mailpit`. Terminal perlu dibuka ulang agar PATH terbaca | Selesai |
| 3 | `.env.example` berisi `DB_DATABASE=kb_p5`, `DB_USERNAME=p5_viewer`, `DB_PASSWORD=<disamarkan>` | Sisa praktikum lain | `.env.example` diganti ke `polibatam_verify` / `pv_app` / `""` (juga membuat tes `KonfigurasiTest` lulus) | Selesai (file repo diubah) |
| 4 | `Access to the path ...my.ini is denied` saat mengaktifkan `skip_name_resolve` | `my.ini` diberi atribut **ReadOnly** (agar Laragon tidak menyisipkan `default_authentication_plugin` lagi) | Lepas ReadOnly → edit → pasang ReadOnly lagi (cadangan: `my.ini.bak-sebelum-skip-name-resolve`) | Selesai |
| 5 | Domain `polibatam-verify.test` tidak ada | Folder proyek bernama `polibatam-verify-web`, README mengasumsikan `polibatam-verify`; Laragon membuat domain dari nama folder dan butuh hak admin untuk menulis file hosts | Dipakai alternatif README: `php artisan serve`, `APP_URL=http://127.0.0.1:8000` | Selesai (alternatif) |
| 6 | Dua `local.ERROR` di `storage/logs/laravel.log` (`Access denied for user 'pv_app'`) | Telescope mencoba mencatat perintah `key:generate` dan `migrate` sebelum password `.env` diisi / sebelum GRANT langkah 6.3 | Tidak perlu diperbaiki; tidak muncul lagi setelah instalasi selesai | Normal |
| 7 | Langkah 9 meminta `mysql -u root` padahal setelah 6.5 root tidak bisa login via TCP | Urutan README: akun tes dibuat setelah `skip_name_resolve` aktif | Tambah `shared_memory=ON` di `[mysqld]` dan `protocol=TCP` di `[client]`, lalu `mysql -u root -p --protocol=MEMORY < sql\07_terisi.sql` | Selesai |
| 8 | Tes `NFR-10/AE-16` gagal: `Failed asserting that an array contains '.env'` | Tes mencari baris persis `.env`, padahal `.gitignore` memakai `.env*` (lebih ketat) | `tests/Feature/P00/KonfigurasiTest.php` menerima `.env` atau `.env*` | Selesai (file repo diubah) |

## Perubahan di luar repo (mesin lokal)

- `php.ini`: `extension=zip` aktif.
- `my.ini` MySQL: `skip_name_resolve=ON`, `shared_memory=ON`, `[client] protocol=TCP`. Tetap ReadOnly.
- **Password root MySQL sekarang diset** (oleh skrip 00). Proyek lain yang memakai root tanpa password (`microcredential`, `db_latihan`, dll.) perlu diubah, dan root hanya bisa masuk dengan `--protocol=MEMORY`.
- Semua password MySQL tersimpan di `.env.rahasia-lokal` (diabaikan Git oleh pola `.env*`). Pindahkan ke password manager lalu hapus file itu.

## Perubahan di repo

- `.env.example` (Error 3)
- `tests/Feature/P00/KonfigurasiTest.php` (Error 8)
- `README.md.copy` — README yang dirancang ulang berdasarkan temuan di atas. **Sudah diterapkan** (commit `b521b68`): isinya kini menjadi `README.md`, sedangkan README sebelumnya disimpan sebagai `OLD_README.md`.
- `composer.json` (02-12-2026): skrip `test` kembali memakai `Composer\Config::disableProcessTimeout` agar suite penuh tidak terhenti di 300 detik (temuan T-39).
